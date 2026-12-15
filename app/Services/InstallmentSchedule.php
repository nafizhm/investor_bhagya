<?php

namespace App\Services;

use App\Models\Receipt;
use Carbon\CarbonImmutable;

class InstallmentSchedule
{
    public function __construct(private GroupedInterestSchedule $groupSchedule) {}

    public function withPayments(iterable $receipts, iterable $withdrawals): array
    {
        $paidByCode = [];
        foreach ($withdrawals as $withdrawal) {
            $key = $withdrawal->project_id.':'.$withdrawal->investor_id.':'.($withdrawal->kode ?? '*');
            $paidByCode[$key] = ($paidByCode[$key] ?? 0) + (float) $withdrawal->nominal_uang;
        }
        $rows = $this->calculate($receipts);
        foreach ($rows as &$row) {
            $key = $row['project_id'].':'.$row['investor_id'].':'.$row['kode'];
            $legacyKey = $row['project_id'].':'.$row['investor_id'].':*';
            $applied = min($row['jumlah'], (float) ($paidByCode[$key] ?? 0));
            $paidByCode[$key] = max(0, (float) ($paidByCode[$key] ?? 0) - $applied);
            $legacyApplied = min(max(0, $row['jumlah'] - $applied), (float) ($paidByCode[$legacyKey] ?? 0));
            $paidByCode[$legacyKey] = max(0, (float) ($paidByCode[$legacyKey] ?? 0) - $legacyApplied);
            $row['dibayar'] = round($applied + $legacyApplied, 2);
            $row['belum_dibayar'] = round(max(0, $row['jumlah'] - $row['dibayar']), 2);
            $row['status_pembayaran'] = $row['jumlah'] <= 0 ? 'nihil'
                : ($row['belum_dibayar'] <= 0.009 ? 'lunas' : ($row['dibayar'] > 0 ? 'sebagian' : 'belum'));
        }
        unset($row);

        return $rows;
    }

    public function calculate(iterable $receipts): array
    {
        $receipts = collect($receipts);
        $rows = [];
        foreach ($receipts->whereNotNull('investment_group_id')->groupBy('investment_group_id') as $members) {
            $receipt = $members->first();
            $group = $receipt->investmentGroup;
            foreach ($this->groupSchedule->calculate($group, (float) $members->sum('nominal_uang')) as $row) {
                $rows[] = $row + [
                    'investor_id' => $receipt->investor_id,
                    'project_id' => $receipt->project_id,
                    'receipt_id' => $receipt->id,
                    'investment_group_id' => $group->id,
                    'bulan' => substr($row['tanggal'], 0, 7),
                    'nama' => $receipt->investor?->nama ?? '-',
                    'kode' => $group->kode,
                ];
            }
        }
        $receipts = $receipts->filter(fn (Receipt $receipt): bool => $receipt->investment_group_id === null);
        $latestReceipts = [];
        foreach ($receipts as $receipt) {
            $key = $receipt->kode
                ? $receipt->project_id.':'.$receipt->investor_id.':'.$receipt->kode
                : 'receipt:'.$receipt->id;
            $latestReceipts[$key] = $receipt;
        }

        foreach ($receipts as $receipt) {
            $key = $receipt->kode
                ? $receipt->project_id.':'.$receipt->investor_id.':'.$receipt->kode
                : 'receipt:'.$receipt->id;
            $schedule = $latestReceipts[$key];
            $previousDate = CarbonImmutable::parse($schedule->tanggal_transaksi)->startOfDay();
            $dates = [
                $schedule->tanggal_jatuh_tempo,
                $schedule->tanggal_jatuh_tempo_2,
                $schedule->tanggal_jatuh_tempo_3,
                $schedule->tanggal_jatuh_tempo_4,
            ];
            foreach ($dates as $index => $dueDate) {
                if (! $dueDate) {
                    continue;
                }
                $due = CarbonImmutable::parse($dueDate)->startOfDay();
                $days = max(0, $previousDate->diffInDays($due));
                $amount = (float) $receipt->nominal_uang * ((float) ($receipt->bunga ?? 0) / 100) * ($days / 365);
                $rows[] = [
                    'investor_id' => $receipt->investor_id,
                    'project_id' => $receipt->project_id,
                    'receipt_id' => $receipt->id,
                    'bulan' => $due->format('Y-m'),
                    'tanggal' => $due->format('Y-m-d'),
                    'nama' => $receipt->investor?->nama ?? '-',
                    'kode' => $receipt->kode ?? '-',
                    'termin' => $index + 1,
                    'pokok' => (float) $receipt->nominal_uang,
                    'bunga' => (float) ($receipt->bunga ?? 0),
                    'hari' => $days,
                    'jumlah' => round($amount, 2),
                ];
                $previousDate = $due;
            }
        }

        usort($rows, fn (array $left, array $right) => [$left['tanggal'], $left['nama'], $left['kode']] <=> [$right['tanggal'], $right['nama'], $right['kode']]);

        return $rows;
    }
}
