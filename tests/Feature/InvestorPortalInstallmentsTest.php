<?php

namespace Tests\Feature;

use App\Models\Investor;
use App\Models\Project;
use App\Models\Receipt;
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
}
