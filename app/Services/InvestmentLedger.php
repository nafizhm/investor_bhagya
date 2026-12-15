<?php

namespace App\Services;

use App\Models\Project;
use App\Models\Receipt;
use App\Models\Withdrawal;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class InvestmentLedger
{
    public function dailyInterestHistory(int $investorId, CarbonInterface|string $asOf, ?int $projectId = null, bool $allProjects = false): array
    {
        $cutoff = CarbonImmutable::parse($asOf)->startOfDay();
        if ($allProjects) {
            $projectIds = Receipt::query()->where('investor_id', $investorId)->where('jenis_transaksi', 'investor')
                ->whereDate('tanggal_transaksi', '<=', $cutoff)->distinct()->pluck('project_id');
            $projectNames = Project::query()->whereIn('id', $projectIds)->pluck('nama_proyek', 'id');
            $combined = [];
            foreach ($projectIds as $id) {
                foreach ($this->dailyInterestHistory($investorId, $cutoff, (int) $id) as $row) {
                    $key = $row['tanggal'];
                    $combined[$key] ??= [
                        'tanggal' => $key, 'deskripsi' => [], 'sisa_pokok' => 0.0,
                        'bunga_harian' => 0.0, 'penarikan_bunga' => 0.0,
                        'saldo_bunga' => 0.0, 'penarikan_pokok' => 0.0,
                    ];
                    if ($row['deskripsi'] !== 'Bunga berjalan') {
                        $combined[$key]['deskripsi'][] = ($projectNames[$id] ?? 'Proyek').': '.$row['deskripsi'];
                    }
                    foreach (['sisa_pokok', 'bunga_harian', 'penarikan_bunga', 'saldo_bunga', 'penarikan_pokok'] as $field) {
                        $combined[$key][$field] += $row[$field];
                    }
                }
            }
            ksort($combined);

            return array_values(array_map(function (array $row): array {
                $row['deskripsi'] = $row['deskripsi'] ? implode('; ', $row['deskripsi']) : 'Bunga berjalan';
                foreach (['sisa_pokok', 'bunga_harian', 'penarikan_bunga', 'saldo_bunga', 'penarikan_pokok'] as $field) {
                    $row[$field] = round($row[$field], 2);
                }

                return $row;
            }, $combined));
        }

        $projectId ??= session('active_project_id');
        $receipts = Receipt::query()->where('investor_id', $investorId)->where('project_id', $projectId)
            ->where('jenis_transaksi', 'investor')->whereDate('tanggal_transaksi', '<=', $cutoff)
            ->with('investmentGroup.terms')
            ->orderBy('tanggal_transaksi')->orderBy('id')->get();
        $receipts->each(fn (Receipt $receipt) => $receipt->applyGroupTerms());
        if ($receipts->isEmpty()) {
            return [];
        }

        $withdrawals = Withdrawal::query()->where('investor_id', $investorId)->where('project_id', $projectId)
            ->where('jenis_transaksi', 'investor')->whereDate('tanggal_penarikan', '<=', $cutoff)
            ->orderBy('tanggal_penarikan')->orderBy('id')->get();
        $byDate = [];
        foreach ($receipts as $receipt) {
            $byDate[$receipt->tanggal_transaksi->format('Y-m-d')]['setoran'][] = $receipt;
        }
        foreach ($withdrawals as $withdrawal) {
            $byDate[$withdrawal->tanggal_penarikan->format('Y-m-d')]['penarikan'][] = $withdrawal;
        }

        $start = CarbonImmutable::parse($receipts->first()->tanggal_transaksi)->startOfDay();
        $lots = [];
        $rows = [];
        for ($day = $start; $day->lessThanOrEqualTo($cutoff); $day = $day->addDay()) {
            $dailyInterest = 0.0;
            $descriptions = [];
            $resetCodes = array_values(array_unique(array_filter(array_map(
                fn (Receipt $receipt) => $receipt->investment_group_id ? null : $receipt->kode,
                $byDate[$day->format('Y-m-d')]['setoran'] ?? [],
            ))));
            if ($resetCodes) {
                foreach ($lots as &$lot) {
                    if (in_array($lot['kode'], $resetCodes, true)) {
                        $lot['interest'] = 0.0;
                        $lot['date'] = $day;
                    }
                }
                unset($lot);
            }
            if ($day->greaterThan($start)) {
                foreach ($lots as &$lot) {
                    if ($lot['principal'] > 0 && $lot['rate'] > 0 && $day->greaterThan($lot['starts_at'])) {
                        $increment = $lot['principal'] * ($lot['rate'] / 100) / 365;
                        $lot['interest'] += $increment;
                        $dailyInterest += $increment;
                    }
                }
                unset($lot);
            }
            if ($dailyInterest > 0) {
                $descriptions[] = 'Bunga bertambah '.number_format($dailyInterest, 0, ',', '.');
            }

            $principalWithdrawn = 0.0;
            $interestWithdrawn = 0.0;
            $dateKey = $day->format('Y-m-d');
            foreach ($byDate[$dateKey]['setoran'] ?? [] as $receipt) {
                $lots[] = [
                    'principal' => (float) $receipt->nominal_uang,
                    'rate' => (float) ($receipt->bunga ?? 0),
                    'interest' => 0.0,
                    'kode' => $receipt->kode,
                    'starts_at' => $receipt->investmentGroup?->tanggal_mulai ?? $day,
                ];
                $descriptions[] = 'Setoran'.($receipt->kode ? ' '.$receipt->kode : '').' '.number_format((float) $receipt->nominal_uang, 0, ',', '.')
                    .' (bunga '.rtrim(rtrim(number_format((float) ($receipt->bunga ?? 0), 2, ',', '.'), '0'), ',').'%)';
            }
            foreach ($byDate[$dateKey]['penarikan'] ?? [] as $withdrawal) {
                $remaining = (float) $withdrawal->nominal_uang;
                if ($withdrawal->jenis_penarikan === 'pokok') {
                    $principalWithdrawn += $remaining;
                    $descriptions[] = 'Penarikan modal'.($withdrawal->kode ? ' '.$withdrawal->kode : '').' '.number_format($remaining, 0, ',', '.');
                    foreach ($lots as &$lot) {
                        if ($withdrawal->kode && $lot['kode'] !== $withdrawal->kode) {
                            continue;
                        }
                        $take = min($lot['principal'], $remaining);
                        $lot['principal'] -= $take;
                        $remaining -= $take;
                        if ($remaining <= 0.00001) {
                            break;
                        }
                    }
                    unset($lot);
                } else {
                    $interestWithdrawn += $remaining;
                    $descriptions[] = 'Penarikan bunga'.($withdrawal->kode ? ' '.$withdrawal->kode : '').' '.number_format($remaining, 0, ',', '.');
                    foreach ($lots as &$lot) {
                        if ($withdrawal->kode && $lot['kode'] !== $withdrawal->kode) {
                            continue;
                        }
                        $take = min($lot['interest'], $remaining);
                        $lot['interest'] -= $take;
                        $remaining -= $take;
                        if ($remaining <= 0.00001) {
                            break;
                        }
                    }
                    unset($lot);
                }
            }

            $rows[] = [
                'tanggal' => $dateKey,
                'deskripsi' => $descriptions ? implode('; ', $descriptions) : 'Bunga berjalan',
                'sisa_pokok' => round(array_sum(array_column($lots, 'principal')), 2),
                'bunga_harian' => round($dailyInterest, 2),
                'penarikan_bunga' => round($interestWithdrawn, 2),
                'saldo_bunga' => round(array_sum(array_column($lots, 'interest')), 2),
                'penarikan_pokok' => round($principalWithdrawn, 2),
            ];
        }

        return $rows;
    }

    public function calculate(int $investorId, string $kind, CarbonInterface|string $asOf, ?int $excludeWithdrawalId = null, ?int $projectId = null, ?string $code = null): array
    {
        $cutoff = CarbonImmutable::parse($asOf)->startOfDay();
        $projectId ??= session('active_project_id');
        $receipts = Receipt::query()->where('investor_id', $investorId)->where('project_id', $projectId)->where('jenis_transaksi', $kind)
            ->with('investmentGroup.terms')
            ->when($code !== null, fn ($query) => $query->where(fn ($query) => $query
                ->where(fn ($query) => $query->whereNull('investment_group_id')->where('kode', $code))
                ->orWhereHas('investmentGroup', fn ($query) => $query->where('kode', $code))))
            ->whereDate('tanggal_transaksi', '<=', $cutoff)->orderBy('tanggal_transaksi')->orderBy('id')->get();
        $receipts->each(fn (Receipt $receipt) => $receipt->applyGroupTerms());
        $withdrawals = Withdrawal::query()->where('investor_id', $investorId)->where('project_id', $projectId)->where('jenis_transaksi', $kind)
            ->when($code !== null, fn ($q) => $q->where('kode', $code))
            ->whereDate('tanggal_penarikan', '<=', $cutoff)->when($excludeWithdrawalId, fn ($q) => $q->where('id', '<>', $excludeWithdrawalId))
            ->orderBy('tanggal_penarikan')->orderBy('id')->get();

        $events = [];
        foreach ($receipts as $receipt) {
            $events[] = ['date' => CarbonImmutable::parse($receipt->tanggal_transaksi)->startOfDay(), 'order' => 0, 'id' => $receipt->id, 'type' => 'setoran', 'record' => $receipt];
        }
        foreach ($withdrawals as $withdrawal) {
            $events[] = ['date' => CarbonImmutable::parse($withdrawal->tanggal_penarikan)->startOfDay(), 'order' => 1, 'id' => $withdrawal->id, 'type' => $withdrawal->jenis_penarikan, 'record' => $withdrawal];
        }
        usort($events, fn ($a, $b) => [$a['date']->getTimestamp(), $a['order'], $a['id']] <=> [$b['date']->getTimestamp(), $b['order'], $b['id']]);

        $lots = [];
        $history = [];
        $latestReceiptByCode = [];
        $principalWithdrawn = 0.0;
        $interestWithdrawn = 0.0;
        foreach ($events as $event) {
            if ($event['type'] === 'setoran' && $event['record']->kode && ! $event['record']->investment_group_id) {
                foreach ($lots as &$lot) {
                    if ($lot['kode'] === $event['record']->kode) {
                        $lot['interest'] = 0.0;
                        $lot['date'] = $event['date'];
                        $lot['opened_date'] = $event['date'];
                    }
                }
                unset($lot);
                $latestReceiptByCode[$event['record']->kode] = $event['record'];
            }
            $this->accrueLots($lots, $event['date']);
            $record = $event['record'];

            if ($event['type'] === 'setoran') {
                $lots[] = [
                    'receipt_id' => $record->id,
                    'kode' => $record->kode,
                    'date' => CarbonImmutable::parse($record->investmentGroup?->tanggal_mulai ?? $event['date'])->startOfDay(),
                    'opened_date' => CarbonImmutable::parse($record->investmentGroup?->tanggal_mulai ?? $event['date'])->startOfDay(),
                    'closed_date' => null,
                    'principal' => (float) $record->nominal_uang,
                    'rate' => $kind === 'investor' ? (float) ($record->bunga ?? 0) : 0.0,
                    'interest' => 0.0,
                ];
                $history[] = [
                    'date' => $event['date']->format('Y-m-d'), 'sort_id' => $record->id, 'type' => 'setoran',
                    'kode' => $record->kode,
                    'nominal_uang' => (float) $record->nominal_uang, 'bunga' => $kind === 'investor' ? $record->bunga : null,
                    'bunga_berjalan' => 0.0, 'tanggal_jatuh_tempo' => $record->tanggal_jatuh_tempo?->format('Y-m-d'),
                    'tanggal_jatuh_tempo_2' => $record->tanggal_jatuh_tempo_2?->format('Y-m-d'),
                    'tanggal_jatuh_tempo_3' => $record->tanggal_jatuh_tempo_3?->format('Y-m-d'),
                    'tanggal_jatuh_tempo_4' => $record->tanggal_jatuh_tempo_4?->format('Y-m-d'),
                    'keterangan' => $record->keterangan,
                ];

                continue;
            }

            $amount = (float) $record->nominal_uang;
            $targetCode = $record->kode;
            if ($event['type'] === 'pokok') {
                $principalWithdrawn += $amount;
                $remaining = $amount;
                foreach ($lots as &$lot) {
                    if ($targetCode && $lot['kode'] !== $targetCode) {
                        continue;
                    }
                    $take = min($lot['principal'], $remaining);
                    $lot['principal'] -= $take;
                    $remaining -= $take;
                    if ($lot['principal'] <= 0.00001 && $lot['closed_date'] === null) {
                        $lot['closed_date'] = $event['date'];
                    }
                    if ($remaining <= 0.00001) {
                        break;
                    }
                }
                unset($lot);
            } else {
                $interestWithdrawn += $amount;
                $remaining = $amount;
                foreach ($lots as &$lot) {
                    if ($targetCode && $lot['kode'] !== $targetCode) {
                        continue;
                    }
                    $take = min($lot['interest'], $remaining);
                    $lot['interest'] -= $take;
                    $remaining -= $take;
                    if ($remaining <= 0.00001) {
                        break;
                    }
                }
                unset($lot);
            }
            $history[] = [
                'date' => $event['date']->format('Y-m-d'), 'sort_id' => $record->id,
                'type' => $event['type'] === 'pokok' ? 'penarikan_pokok' : 'penarikan_bunga',
                'kode' => $record->kode,
                'nominal_uang' => -$amount, 'bunga' => null, 'bunga_berjalan' => 0.0,
                'tanggal_jatuh_tempo' => null, 'tanggal_jatuh_tempo_2' => null,
                'tanggal_jatuh_tempo_3' => null, 'tanggal_jatuh_tempo_4' => null,
                'keterangan' => $record->keterangan,
            ];
        }

        $this->accrueLots($lots, $cutoff);
        foreach ($history as &$entry) {
            if ($entry['type'] === 'setoran') {
                if (! empty($entry['kode']) && isset($latestReceiptByCode[$entry['kode']])) {
                    $latestReceipt = $latestReceiptByCode[$entry['kode']];
                    $entry['tanggal_jatuh_tempo'] = $latestReceipt->tanggal_jatuh_tempo?->format('Y-m-d');
                    $entry['tanggal_jatuh_tempo_2'] = $latestReceipt->tanggal_jatuh_tempo_2?->format('Y-m-d');
                    $entry['tanggal_jatuh_tempo_3'] = $latestReceipt->tanggal_jatuh_tempo_3?->format('Y-m-d');
                    $entry['tanggal_jatuh_tempo_4'] = $latestReceipt->tanggal_jatuh_tempo_4?->format('Y-m-d');
                }
                foreach ($lots as $lot) {
                    if ($lot['receipt_id'] === $entry['sort_id']) {
                        $entry['bunga_berjalan'] = round($lot['interest'], 2);
                        $entry['sisa_pokok'] = round($lot['principal'], 2);
                        $endDate = $lot['closed_date'] ?? $cutoff;
                        $entry['hari_berjalan'] = max(0, $lot['opened_date']->diffInDays($endDate));
                        break;
                    }
                }
            }
        }
        unset($entry);

        return [
            'pokok_awal' => round((float) $receipts->sum('nominal_uang'), 2),
            'pokok' => round(array_sum(array_column($lots, 'principal')), 2),
            'bunga_berjalan' => round(array_sum(array_column($lots, 'interest')), 2),
            'pokok_ditarik' => round($principalWithdrawn, 2),
            'bunga_ditarik' => round($interestWithdrawn, 2),
            'history' => $history,
        ];
    }

    private function accrueLots(array &$lots, CarbonImmutable $date): void
    {
        foreach ($lots as &$lot) {
            $days = $lot['date']->lessThan($date) ? $lot['date']->diffInDays($date) : 0;
            if ($days > 0 && $lot['principal'] > 0 && $lot['rate'] > 0) {
                $lot['interest'] += $lot['principal'] * ($lot['rate'] / 100) * ($days / 365);
            }
            if ($date->greaterThan($lot['date'])) {
                $lot['date'] = $date;
            }
        }
        unset($lot);
    }
}
