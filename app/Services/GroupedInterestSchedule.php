<?php

namespace App\Services;

use App\Models\InvestmentGroup;
use Carbon\CarbonImmutable;

class GroupedInterestSchedule
{
    /** @return list<array{termin: int, tanggal: string, hari: float, pokok: float, bunga: float, jumlah: float}> */
    public function calculate(InvestmentGroup $group, float $principal): array
    {
        $previousDate = CarbonImmutable::parse($group->tanggal_mulai)->startOfDay();
        $rows = [];
        foreach ($group->terms as $term) {
            $due = CarbonImmutable::parse($term->tanggal_jatuh_tempo)->startOfDay();
            $days = max(0, $previousDate->diffInDays($due));
            $rows[] = [
                'termin' => $term->termin, 'tanggal' => $due->format('Y-m-d'),
                'hari' => (float) $days, 'pokok' => $principal, 'bunga' => (float) $group->bunga,
                'jumlah' => round($principal * ((float) $group->bunga / 100) * ($days / 365), 2),
            ];
            $previousDate = $due;
        }

        return $rows;
    }
}
