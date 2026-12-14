<?php

namespace App\Http\Controllers;

use App\Models\Receipt;
use App\Models\Withdrawal;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class InterestRecapController extends Controller
{
    public function index(): View
    {
        $receipts = $this->receipts();
        $firstDate = $receipts->min(fn (Receipt $receipt) => $receipt->tanggal_transaksi?->format('Y-m-d'));
        $months = [];
        $installments = $this->installments($receipts);
        if ($firstDate) {
            $start = Carbon::parse($firstDate)->startOfMonth();
            $end = Carbon::parse($firstDate)->addYear()->startOfMonth();
            for ($month = $start->copy(); $month->lessThanOrEqualTo($end); $month->addMonth()) {
                $key = $month->format('Y-m');
                $months[] = [
                    'value' => $key,
                    'label' => $month->locale('id')->translatedFormat('F Y'),
                    'total' => collect($installments)->where('bulan', $key)->sum('jumlah'),
                ];
            }
        }

        return view('interest-recap.index', compact('months'));
    }

    public function detail(string $month): JsonResponse
    {
        abort_unless(preg_match('/^\d{4}-\d{2}$/', $month) && Carbon::hasFormat($month . '-01', 'Y-m-d'), 404);
        $rows = collect($this->installments($this->receipts()))->where('bulan', $month)->values();

        return response()->json(['details' => $rows, 'total' => $rows->sum('jumlah')]);
    }

    public function notifications(): JsonResponse
    {
        $today = Carbon::today();
        $dueThrough = $today->copy()->endOfMonth()->format('Y-m-d');
        $rows = collect($this->installments($this->receipts()))
            ->filter(fn (array $row) => $row['tanggal'] <= $dueThrough && $row['jumlah'] > 0)
            ->values();
        $paidByInvestor = Withdrawal::query()
            ->where('project_id', session('active_project_id'))
            ->where('jenis_transaksi', 'investor')->where('jenis_penarikan', 'bunga')
            ->whereDate('tanggal_penarikan', '<=', $today)
            ->selectRaw('investor_id, SUM(nominal_uang) AS total_dibayar')
            ->groupBy('investor_id')->pluck('total_dibayar', 'investor_id');

        $unpaid = [];
        foreach ($rows as $row) {
            $remainingPaid = (float) ($paidByInvestor[$row['investor_id']] ?? 0);
            $applied = min($row['jumlah'], $remainingPaid);
            $row['belum_dibayar'] = round(max(0, $row['jumlah'] - $applied), 2);
            $paidByInvestor[$row['investor_id']] = max(0, $remainingPaid - $applied);
            if ($row['belum_dibayar'] > 0.009) $unpaid[] = $row;
        }

        return response()->json([
            'details' => $unpaid,
            'count' => count($unpaid),
            'total' => round(array_sum(array_column($unpaid, 'belum_dibayar')), 2),
        ]);
    }

    private function receipts()
    {
        return Receipt::query()
            ->where('project_id', session('active_project_id'))
            ->where('jenis_transaksi', 'investor')
            ->with('investor:id,nama')
            ->orderBy('tanggal_transaksi')->orderBy('id')->get();
    }

    private function installments($receipts): array
    {
        $rows = [];
        $latestReceipts = [];
        foreach ($receipts as $receipt) {
            $key = $receipt->kode
                ? $receipt->investor_id . ':' . $receipt->kode
                : 'receipt:' . $receipt->id;
            $latestReceipts[$key] = $receipt;
        }

        foreach ($receipts as $receipt) {
            $key = $receipt->kode
                ? $receipt->investor_id . ':' . $receipt->kode
                : 'receipt:' . $receipt->id;
            $schedule = $latestReceipts[$key];
            $previousDate = CarbonImmutable::parse($schedule->tanggal_transaksi)->startOfDay();
            $dates = [
                $schedule->tanggal_jatuh_tempo,
                $schedule->tanggal_jatuh_tempo_2,
                $schedule->tanggal_jatuh_tempo_3,
                $schedule->tanggal_jatuh_tempo_4,
            ];
            foreach ($dates as $index => $dueDate) {
                if (! $dueDate) continue;
                $due = CarbonImmutable::parse($dueDate)->startOfDay();
                $days = max(0, $previousDate->diffInDays($due));
                $amount = (float) $receipt->nominal_uang * ((float) ($receipt->bunga ?? 0) / 100) * ($days / 365);
                $rows[] = [
                    'investor_id' => $receipt->investor_id,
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
