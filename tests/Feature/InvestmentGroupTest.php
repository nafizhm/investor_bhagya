<?php

namespace Tests\Feature;

use App\Models\InvestmentGroup;
use App\Models\Investor;
use App\Models\Project;
use App\Models\Receipt;
use App\Models\User;
use App\Models\Withdrawal;
use App\Services\GroupedInterestSchedule;
use App\Services\InvestmentLedger;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class InvestmentGroupTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function prepareDeposits(): array
    {
        $this->travelTo(now()->setDate(2026, 12, 15));
        $project = Project::create(['nama_proyek' => 'Proyek Kelompok', 'lokasi' => 'Jakarta', 'status' => 'aktif']);
        $investor = Investor::create(['nama' => 'Investor Kelompok', 'jenis' => 'investor']);
        $this->actingAs(User::factory()->make(['id' => 1]))->withSession(['active_project_id' => $project->id]);
        $base = ['investor_id' => $investor->id, 'project_id' => $project->id,
            'jenis_transaksi' => 'investor', 'nominal_uang' => 36500000, 'bunga' => 10];
        $first = Receipt::create($base + ['kode' => '-001', 'tanggal_transaksi' => '2026-01-01']);
        $second = Receipt::create($base + ['kode' => '-002', 'tanggal_transaksi' => '2026-01-10']);

        return [$investor, $first, $second];
    }

    private function payload(Investor $investor, Receipt $first, Receipt $second): array
    {
        return ['investor_id' => $investor->id, 'receipt_ids' => [$first->id, $second->id],
            'tanggal_mulai' => '2026-01-15',
            'termin' => [1 => '2026-02-14', 2 => '2026-03-16', 3 => null, 4 => null]];
    }

    public function test_groups_deposits_without_changing_original_receipts_and_calculates_common_terms(): void
    {
        [$investor, $first, $second] = $this->prepareDeposits();

        $response = $this->postJson('/api/pengelompokan', $this->payload($investor, $first, $second));

        $response->assertCreated()->assertJsonCount(2, 'group.terms');
        $group = InvestmentGroup::with('terms')->findOrFail($response->json('group.id'));
        $this->assertDatabaseHas('receipts', ['id' => $first->id, 'kode' => '-001',
            'investment_group_id' => $group->id]);
        $this->assertDatabaseHas('receipts', ['id' => $second->id, 'kode' => '-002',
            'investment_group_id' => $group->id]);
        $this->assertSame('2026-01-01', $first->fresh()->tanggal_transaksi->format('Y-m-d'));
        $this->assertSame('2026-01-10', $second->fresh()->tanggal_transaksi->format('Y-m-d'));
        $rows = (new GroupedInterestSchedule)->calculate($group, 73000000);
        $this->assertSame([600000.0, 600000.0], array_column($rows, 'jumlah'));
        $this->assertSame([30.0, 30.0], array_column($rows, 'hari'));
        $this->getJson('/api/pengelompokan/'.$investor->id.'/setoran')->assertOk()
            ->assertJsonPath('0.alasan', 'Sudah masuk '.$group->kode);
        $this->deleteJson('/api/penerimaan/'.$first->id)->assertUnprocessable()->assertJsonValidationErrors('receipt');
    }

    public function test_rejects_start_date_before_latest_deposit(): void
    {
        [$investor, $first, $second] = $this->prepareDeposits();
        $payload = $this->payload($investor, $first, $second);
        $payload['tanggal_mulai'] = '2026-01-05';

        $this->postJson('/api/pengelompokan', $payload)->assertUnprocessable()->assertJsonValidationErrors('tanggal_mulai');

        $this->assertDatabaseCount('investment_groups', 0);
    }

    public function test_rejects_deposit_belonging_to_another_investor(): void
    {
        [$investor, $first, $second] = $this->prepareDeposits();
        $other = Investor::create(['nama' => 'Investor Lain', 'jenis' => 'investor']);
        $second->update(['investor_id' => $other->id]);

        $this->postJson('/api/pengelompokan', $this->payload($investor, $first, $second))
            ->assertUnprocessable()->assertJsonValidationErrors('receipt_ids');

        $this->assertDatabaseCount('investment_groups', 0);
    }

    public function test_rejects_deposit_from_another_project(): void
    {
        [$investor, $first, $second] = $this->prepareDeposits();
        $other = Project::create(['nama_proyek' => 'Proyek Lain', 'lokasi' => 'Jakarta', 'status' => 'aktif']);
        $second->update(['project_id' => $other->id]);

        $this->postJson('/api/pengelompokan', $this->payload($investor, $first, $second))
            ->assertUnprocessable()->assertJsonValidationErrors('receipt_ids');

        $this->getJson('/api/pengelompokan/'.$investor->id.'/setoran')->assertJsonCount(1);
        $this->assertDatabaseCount('investment_groups', 0);
    }

    public function test_rejects_deposits_with_existing_withdrawals(): void
    {
        [$investor, $first, $second] = $this->prepareDeposits();
        Withdrawal::create(['investor_id' => $investor->id, 'project_id' => $first->project_id,
            'kode' => '-001', 'jenis_transaksi' => 'investor', 'jenis_penarikan' => 'pokok',
            'tanggal_penarikan' => '2026-01-12', 'nominal_uang' => 100000]);

        $this->postJson('/api/pengelompokan', $this->payload($investor, $first, $second))
            ->assertUnprocessable()->assertJsonValidationErrors('receipt_ids');

        $this->assertDatabaseCount('investment_groups', 0);
    }

    public function test_rejects_mixed_interest_rates_and_out_of_order_terms(): void
    {
        [$investor, $first, $second] = $this->prepareDeposits();
        $second->update(['bunga' => 12]);

        $this->postJson('/api/pengelompokan', $this->payload($investor, $first, $second))
            ->assertUnprocessable()->assertJsonValidationErrors('receipt_ids');

        $second->update(['bunga' => 10]);
        $payload = $this->payload($investor, $first, $second);
        $payload['termin'][3] = '2026-03-01';
        $this->postJson('/api/pengelompokan', $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('termin.3');
        $this->assertDatabaseCount('investment_groups', 0);
    }

    public function test_guests_cannot_create_groups(): void
    {
        $this->postJson('/api/pengelompokan', [])->assertUnauthorized();
    }

    public function test_group_ledger_uses_common_start_and_matches_daily_history_after_principal_withdrawal(): void
    {
        [$investor, $first, $second] = $this->prepareDeposits();
        $response = $this->postJson('/api/pengelompokan', $this->payload($investor, $first, $second))->assertCreated();
        $code = $response->json('group.kode');
        $ledger = app(InvestmentLedger::class);

        $before = $ledger->calculate($investor->id, 'investor', '2026-01-14', null, $first->project_id, $code);
        $this->assertSame(73000000.0, $before['pokok']);
        $this->assertSame(0.0, $before['bunga_berjalan']);
        $balance = $ledger->calculate($investor->id, 'investor', '2026-01-25', null, $first->project_id, $code);
        $this->assertSame(200000.0, $balance['bunga_berjalan']);
        $this->postJson('/api/penarikan', [
            'investor_id' => $investor->id, 'jenis_transaksi' => 'investor', 'kode' => $code,
            'jenis_penarikan' => 'pokok', 'tanggal_penarikan' => '2026-01-25', 'nominal_uang' => '3650000',
        ])->assertCreated();
        $after = $ledger->calculate($investor->id, 'investor', '2026-02-14', null, $first->project_id, $code);
        $this->assertSame(69350000.0, $after['pokok']);
        $this->assertSame(580000.0, $after['bunga_berjalan']);
        $daily = $ledger->dailyInterestHistory($investor->id, '2026-02-14', $first->project_id);
        $this->assertSame(580000.0, end($daily)['saldo_bunga']);
        $this->assertDatabaseHas('withdrawals', ['kode' => $code, 'investment_group_id' => $response->json('group.id')]);
    }

    public function test_group_appears_as_one_deposit_in_portal_and_one_row_per_term_in_recap(): void
    {
        [$investor, $first, $second] = $this->prepareDeposits();
        $created = $this->postJson('/api/pengelompokan', $this->payload($investor, $first, $second))->assertCreated();

        $this->getJson('/api/rekap-bunga/2026-02')->assertOk()->assertJsonCount(1, 'details')
            ->assertJsonPath('details.0.kode', $created->json('group.kode'))->assertJsonPath('total', 600000);
        $this->actingAs($investor, 'investor')->get('/pemodal/termin')->assertOk()
            ->assertViewHas('deposits', fn ($deposits): bool => $deposits->count() === 1
                && $deposits->first()['members']->count() === 2)
            ->assertSee('73.000.000')->assertSee('600.000');
    }

    public function test_group_code_is_available_for_withdrawal_and_original_codes_are_rejected(): void
    {
        [$investor, $first, $second] = $this->prepareDeposits();
        $created = $this->postJson('/api/pengelompokan', $this->payload($investor, $first, $second))->assertCreated();

        $this->getJson('/api/penarikan-pemodal')->assertOk()
            ->assertJsonPath('0.codes.0.kode', $created->json('group.kode'))->assertJsonCount(1, '0.codes');
        $this->postJson('/api/penarikan', [
            'investor_id' => $investor->id, 'jenis_transaksi' => 'investor', 'kode' => '-001',
            'jenis_penarikan' => 'pokok', 'tanggal_penarikan' => '2026-02-14', 'nominal_uang' => '1000',
        ])->assertUnprocessable()->assertJsonValidationErrors('kode');
        $this->postJson('/api/pengelompokan', $this->payload($investor, $first, $second))
            ->assertUnprocessable()->assertJsonValidationErrors('receipt_ids');
        $this->assertDatabaseCount('investment_groups', 1);
    }

    public function test_ungrouped_deposits_keep_existing_interest_calculation(): void
    {
        [$investor, $first, $second] = $this->prepareDeposits();
        $ledger = app(InvestmentLedger::class);

        $balance = $ledger->calculate($investor->id, 'investor', '2026-01-31', null, $first->project_id, '-001');

        $this->assertSame(36500000.0, $balance['pokok_awal']);
        $this->assertSame(36500000.0, $balance['pokok']);
        $this->assertSame(300000.0, $balance['bunga_berjalan']);
        $daily = $ledger->dailyInterestHistory($investor->id, '2026-01-31', $first->project_id);
        $total = $ledger->calculate($investor->id, 'investor', '2026-01-31', null, $first->project_id);
        $this->assertSame($total['bunga_berjalan'], end($daily)['saldo_bunga']);
    }

    public function test_four_group_terms_are_stored_and_receipt_pdf_uses_common_start_date(): void
    {
        [$investor, $first, $second] = $this->prepareDeposits();
        $payload = $this->payload($investor, $first, $second);
        $payload['termin'][3] = '2026-04-15';
        $payload['termin'][4] = '2026-05-15';
        $created = $this->postJson('/api/pengelompokan', $payload)->assertCreated()->assertJsonCount(4, 'group.terms');

        $this->get('/penerimaan/'.$first->id.'/kwitansi')->assertOk()->assertHeader('content-type', 'application/pdf')
            ->assertSee('15 Januari 2026', false)->assertSee($created->json('group.kode'), false);
        $this->getJson('/api/rekap-bunga/2026-05')->assertOk()->assertJsonPath('details.0.termin', 4);
    }

    public function test_group_interest_payment_does_not_pay_another_principal_code(): void
    {
        [$investor, $first, $second] = $this->prepareDeposits();
        $first->update(['tanggal_jatuh_tempo' => '2026-01-31']);
        Receipt::create(['investor_id' => $investor->id, 'project_id' => $first->project_id,
            'kode' => '-003', 'jenis_transaksi' => 'investor', 'tanggal_transaksi' => '2026-01-01',
            'nominal_uang' => 36500000, 'bunga' => 10, 'tanggal_jatuh_tempo' => '2026-01-31']);
        $group = $this->postJson('/api/pengelompokan', $this->payload($investor, $first, $second))->assertCreated();
        $this->postJson('/api/penarikan', ['investor_id' => $investor->id, 'jenis_transaksi' => 'investor',
            'kode' => $group->json('group.kode'), 'jenis_penarikan' => 'bunga',
            'tanggal_penarikan' => '2026-02-14', 'nominal_uang' => '600000'])->assertCreated();

        $this->getJson('/api/rekap-bunga/notifikasi')->assertOk()->assertJsonCount(2, 'details')
            ->assertJsonPath('details.0.kode', '-003')->assertJsonPath('details.0.belum_dibayar', 300000)
            ->assertJsonPath('details.1.kode', $group->json('group.kode'))->assertJsonPath('details.1.termin', 2);
    }

    public function test_reception_page_renders_group_form_and_dashboard_reads_group_schedule(): void
    {
        [$investor, $first, $second] = $this->prepareDeposits();
        $this->postJson('/api/pengelompokan', $this->payload($investor, $first, $second))->assertCreated();

        $this->get('/penerimaan')->assertOk()->assertSee(route('investment-groups.page'))
            ->assertDontSee('id="groupForm"', false);
        $this->get('/penerimaan/pengelompokan')->assertOk()->assertSee('Pengelompokan Pokok Investor')
            ->assertSee('Tanggal Jatuh Tempo Termin 4')->assertSee('Tanggal Mulai Kelompok');
        $this->get('/dashboard')->assertOk()->assertViewHas('totalScheduledInterest', 1200000.0);
    }
}
