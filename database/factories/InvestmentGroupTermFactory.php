<?php

namespace Database\Factories;

use App\Models\InvestmentGroup;
use App\Models\InvestmentGroupTerm;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvestmentGroupTerm>
 */
class InvestmentGroupTermFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'investment_group_id' => InvestmentGroup::factory(),
            'termin' => 1,
            'tanggal_jatuh_tempo' => '2026-02-14',
        ];
    }
}
