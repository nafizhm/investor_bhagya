<?php

namespace App\Http\Controllers;

use App\Models\Receipt;
use App\Models\Withdrawal;
use App\Services\InstallmentSchedule;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class InterestRecapController extends Controller
{
    public function __construct(private InstallmentSchedule $schedule) {}

    public function index(): View
    {
        $receipts = $this->receipts();
        $firstDate = $receipts->min(fn (Receipt $receipt) => $receipt->tanggal_transaksi?->format('Y-m-d'));
        $months = [];
        $installments = $this->schedule->calculate($receipts);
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
        abort_unless(preg_match('/^\d{4}-\d{2}$/', $month) && Carbon::hasFormat($month.'-01', 'Y-m-d'), 404);
        $rows = collect($this->schedule->calculate($this->receipts()))->where('bulan', $month)->values();

        return response()->json(['details' => $rows, 'total' => $rows->sum('jumlah')]);
    }

    public function notifications(): JsonResponse
    {
        $today = Carbon::today();
        $dueThrough = $today->copy()->endOfMonth()->format('Y-m-d');
        $rows = collect($this->schedule->calculate($this->receipts()))
            ->filter(fn (array $row) => $row['tanggal'] <= $dueThrough && $row['jumlah'] > 0)
            ->values();
        $paidByCode = Withdrawal::query()
            ->where('project_id', session('active_project_id'))
            ->where('jenis_transaksi', 'investor')->where('jenis_penarikan', 'bunga')
            ->whereDate('tanggal_penarikan', '<=', $today)
            ->get()->groupBy(fn (Withdrawal $withdrawal): string => $withdrawal->investor_id.':'.($withdrawal->kode ?? '*'))
            ->map(fn ($withdrawals): float => (float) $withdrawals->sum('nominal_uang'));

        $unpaid = [];
        foreach ($rows as $row) {
            $key = $row['investor_id'].':'.$row['kode'];
            $legacyKey = $row['investor_id'].':*';
            $remainingPaid = (float) ($paidByCode[$key] ?? 0);
            $applied = min($row['jumlah'], $remainingPaid);
            $paidByCode[$key] = max(0, $remainingPaid - $applied);
            $legacyApplied = min(max(0, $row['jumlah'] - $applied), (float) ($paidByCode[$legacyKey] ?? 0));
            $paidByCode[$legacyKey] = max(0, (float) ($paidByCode[$legacyKey] ?? 0) - $legacyApplied);
            $row['belum_dibayar'] = round(max(0, $row['jumlah'] - $applied - $legacyApplied), 2);
            if ($row['belum_dibayar'] > 0.009) {
                $unpaid[] = $row;
            }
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
            ->with(['investor:id,nama', 'investmentGroup.terms'])
            ->orderBy('tanggal_transaksi')->orderBy('id')->get();
    }
}
