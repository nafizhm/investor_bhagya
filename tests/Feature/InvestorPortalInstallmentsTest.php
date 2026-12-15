<?php

namespace Tests\Feature;

use App\Models\Investor;
use App\Models\Project;
use App\Models\Receipt;
use App\Models\Withdrawal;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class InvestorPortalInstallmentsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guests_cannot_access_installments(): void
    {
        $this->get('/pemodal/termin')->assertRedirect();
    }

    public function test_installments_show_profit_per_deposit_and_hide_other_investors(): void
    {
        $project = Project::create(['nama_proyek' => 'Proyek Satu', 'lokasi' => 'Jakarta', 'status' => 'aktif']);
        $investor = Investor::create(['nama' => 'Pemodal Satu', 'jenis' => 'investor', 'project_id' => $project->id]);
        $other = Investor::create(['nama' => 'Pemodal Lain', 'jenis' => 'investor', 'project_id' => $project->id]);
        $deposit = [
            'project_id' => $project->id,
            'jenis_transaksi' => 'investor',
            'tanggal_transaksi' => '2026-01-01',
            'nominal_uang' => 36500000,
            'bunga' => 10,
            'tanggal_jatuh_tempo' => '2026-01-31',
            'tanggal_jatuh_tempo_2' => '2026-03-02',
        ];
        Receipt::create($deposit + ['investor_id' => $investor->id, 'kode' => 'SETORAN-SATU']);
        Receipt::create($deposit + ['investor_id' => $other->id, 'kode' => 'RAHASIA-PEMODAL-LAIN']);

        $response = $this->actingAs($investor, 'investor')->get('/pemodal/termin');

        $response->assertOk()->assertSee('SETORAN-SATU')->assertSee('Termin 1')->assertSee('Termin 2')
            ->assertSee('300.000')->assertSee('600.000')->assertDontSee('RAHASIA-PEMODAL-LAIN')
            ->assertSeeInOrder(['Ringkasan</a>', 'Histori</a>', 'Termin</a>', 'Detail</a>'], false);
        $response->assertViewHas('deposits', function ($deposits): bool {
            $rows = $deposits->sole()['installments']->values();

            return $rows->count() === 2 && $rows[0]['jumlah'] === 300000.0 && $rows[1]['jumlah'] === 300000.0;
        });
    }

    public function test_investors_without_deposits_see_an_empty_state(): void
    {
        $investor = Investor::create(['nama' => 'Pemodal Baru', 'jenis' => 'investor']);

        $this->actingAs($investor, 'investor')->get('/pemodal/termin')
            ->assertOk()->assertSee('Belum ada setoran investor.');
    }

    public function test_interest_withdrawals_mark_oldest_term_paid_and_next_term_partially_paid(): void
    {
        $this->travelTo(Carbon::parse('2026-04-01'));
        $project = Project::create(['nama_proyek' => 'Proyek Termin', 'lokasi' => 'Jakarta', 'status' => 'aktif']);
        $investor = Investor::create(['nama' => 'Pemodal Termin', 'jenis' => 'investor']);
        Receipt::create(['investor_id' => $investor->id, 'project_id' => $project->id,
            'kode' => '-001', 'jenis_transaksi' => 'investor', 'tanggal_transaksi' => '2026-01-01',
            'nominal_uang' => 36500000, 'bunga' => 10, 'tanggal_jatuh_tempo' => '2026-01-31',
            'tanggal_jatuh_tempo_2' => '2026-03-02', 'tanggal_jatuh_tempo_3' => '2026-04-01']);
        $withdrawal = ['investor_id' => $investor->id, 'project_id' => $project->id,
            'kode' => '-001', 'jenis_transaksi' => 'investor', 'jenis_penarikan' => 'bunga'];
        Withdrawal::create($withdrawal + ['tanggal_penarikan' => '2026-03-15', 'nominal_uang' => 450000]);
        Withdrawal::create(array_replace($withdrawal, ['jenis_penarikan' => 'pokok', 'tanggal_penarikan' => '2026-03-16', 'nominal_uang' => 1000000]));
        Withdrawal::create($withdrawal + ['tanggal_penarikan' => '2026-05-01', 'nominal_uang' => 1000000]);

        $response = $this->actingAs($investor, 'investor')->get('/pemodal/termin');

        $response->assertOk()->assertSee('Sudah dicairkan')->assertSee('Dicairkan sebagian')->assertSee('Belum dicairkan')
            ->assertSee('Sisa Rp 150.000')->assertViewHas('deposits', function ($deposits): bool {
                $terms = $deposits->sole()['installments']->values();

                return $terms->pluck('status_pembayaran')->all() === ['lunas', 'sebagian', 'belum']
                    && $terms->pluck('dibayar')->all() === [300000.0, 150000.0, 0.0];
            });
    }

    public function test_payment_status_is_isolated_by_project_code_and_investor(): void
    {
        $this->travelTo(Carbon::parse('2026-04-01'));
        $project = Project::create(['nama_proyek' => 'Proyek A', 'lokasi' => 'Jakarta', 'status' => 'aktif']);
        $otherProject = Project::create(['nama_proyek' => 'Proyek B', 'lokasi' => 'Jakarta', 'status' => 'aktif']);
        $investor = Investor::create(['nama' => 'Pemodal A', 'jenis' => 'investor']);
        $other = Investor::create(['nama' => 'Pemodal B', 'jenis' => 'investor']);
        $receipt = ['investor_id' => $investor->id, 'project_id' => $project->id, 'kode' => '-001',
            'jenis_transaksi' => 'investor', 'tanggal_transaksi' => '2026-01-01', 'nominal_uang' => 36500000,
            'bunga' => 10, 'tanggal_jatuh_tempo' => '2026-01-31'];
        Receipt::create($receipt);
        Receipt::create(array_replace($receipt, ['project_id' => $otherProject->id]));
        Receipt::create(array_replace($receipt, ['kode' => '-002']));
        $withdrawal = ['investor_id' => $investor->id, 'project_id' => $project->id, 'kode' => '-001',
            'jenis_transaksi' => 'investor', 'jenis_penarikan' => 'bunga', 'tanggal_penarikan' => '2026-03-01', 'nominal_uang' => 300000];
        Withdrawal::create($withdrawal);
        Withdrawal::create(array_replace($withdrawal, ['investor_id' => $other->id, 'kode' => '-002']));

        $this->actingAs($investor, 'investor')->get('/pemodal/termin')->assertOk()
            ->assertViewHas('deposits', function ($deposits) use ($project): bool {
                foreach ($deposits as $deposit) {
                    $expected = $deposit['receipt']->project_id === $project->id && $deposit['receipt']->kode === '-001'
                        ? 'lunas' : 'belum';
                    if ($deposit['installments']->sole()['status_pembayaran'] !== $expected) {
                        return false;
                    }
                }

                return $deposits->count() === 3;
            });
    }
}
