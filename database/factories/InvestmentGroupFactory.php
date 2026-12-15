<?php

namespace Database\Factories;

use App\Models\InvestmentGroup;
use App\Models\Investor;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvestmentGroup>
 */
class InvestmentGroupFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'investor_id' => fn (): int => Investor::create(['nama' => fake()->name(), 'jenis' => 'investor'])->id,
            'project_id' => fn (): int => Project::create(['nama_proyek' => fake()->company(), 'lokasi' => fake()->city(), 'status' => 'aktif'])->id,
            'kode' => 'KLP-'.fake()->unique()->numerify('######'),
            'tanggal_mulai' => '2026-01-15',
            'bunga' => 10,
        ];
    }
}
