<?php

namespace Database\Seeders;

use App\Models\InvestmentGroup;
use App\Models\Receipt;
use Illuminate\Database\Seeder;

class InvestmentGroupSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $group = InvestmentGroup::factory()->create();
        foreach (['2026-01-01', '2026-01-10'] as $index => $date) {
            Receipt::create([
                'investor_id' => $group->investor_id, 'project_id' => $group->project_id,
                'investment_group_id' => $group->id, 'kode' => '-00'.($index + 1),
                'tanggal_transaksi' => $date, 'jenis_transaksi' => 'investor',
                'nominal_uang' => 36500000, 'bunga' => $group->bunga,
            ]);
        }
        foreach (['2026-02-14', '2026-03-16', '2026-04-15', '2026-05-15'] as $index => $date) {
            $group->terms()->create(['termin' => $index + 1, 'tanggal_jatuh_tempo' => $date]);
        }
    }
}
