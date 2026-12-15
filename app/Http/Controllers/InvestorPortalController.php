<?php

namespace App\Http\Controllers;

use App\Models\Investor;
use App\Models\Project;
use App\Services\InstallmentSchedule;
use App\Services\InvestmentLedger;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class InvestorPortalController extends Controller
{
    public function installments(InstallmentSchedule $schedule): View
    {
        /** @var Investor $investor */
        $investor = Auth::guard('investor')->user();
        $receipts = $investor->receipts()->where('jenis_transaksi', 'investor')
            ->with(['project', 'investor', 'investmentGroup.terms'])->orderBy('tanggal_transaksi')->orderBy('id')->get();
        $withdrawals = $investor->withdrawals()->where('jenis_transaksi', 'investor')
            ->where('jenis_penarikan', 'bunga')->whereDate('tanggal_penarikan', '<=', Carbon::today())->get();
        $rowsByReceipt = collect($schedule->withPayments($receipts, $withdrawals))->groupBy('receipt_id');
        $deposits = $receipts->groupBy(fn ($receipt): string => $receipt->investment_group_id
            ? 'group:'.$receipt->investment_group_id : 'receipt:'.$receipt->id)
            ->map(function ($members) use ($rowsByReceipt): array {
                $receipt = clone $members->first();
                if ($receipt->investment_group_id) {
                    $receipt->applyGroupTerms();
                    $receipt->tanggal_transaksi = $receipt->investmentGroup->tanggal_mulai;
                    $receipt->nominal_uang = $members->sum('nominal_uang');
                }

                return ['receipt' => $receipt, 'members' => $members,
                    'installments' => $rowsByReceipt->get($receipt->id, collect())];
            })->values();

        return view('investor-portal.installments', compact('investor', 'deposits'));
    }

    public function dashboard(InvestmentLedger $ledger): View
    {
        /** @var Investor $investor */
        $investor = Auth::guard('investor')->user();
        $projectIds = $investor->receipts()->whereDate('tanggal_transaksi', '<=', Carbon::today())
            ->distinct()->pluck('project_id');
        $projects = Project::query()->whereIn('id', $projectIds)->orderBy('nama_proyek')->get();

        $portfolio = $projects->map(function (Project $project) use ($investor, $ledger): array {
            $modal = $ledger->calculate($investor->id, 'modal', Carbon::today(), null, $project->id);
            $investorFund = $ledger->calculate($investor->id, 'investor', Carbon::today(), null, $project->id);

            return [
                'id' => $project->id,
                'nama' => $project->nama_proyek,
                'lokasi' => $project->lokasi,
                'modal_awal' => $modal['pokok_awal'],
                'modal_ditarik' => $modal['pokok_ditarik'],
                'modal_sisa' => $modal['pokok'],
                'investasi_awal' => $investorFund['pokok_awal'],
                'investasi_ditarik' => $investorFund['pokok_ditarik'],
                'investasi_sisa' => $investorFund['pokok'],
                'bunga_berjalan' => $investorFund['bunga_berjalan'],
                'total_pokok_sisa' => $modal['pokok'] + $investorFund['pokok'],
            ];
        });

        return view('investor-portal.dashboard', [
            'investor' => $investor,
            'portfolio' => $portfolio,
            'totalModal' => $portfolio->sum('modal_sisa'),
            'totalInvestor' => $portfolio->sum('investasi_sisa'),
            'totalBunga' => $portfolio->sum('bunga_berjalan'),
            'totalPokok' => $portfolio->sum('total_pokok_sisa'),
        ]);
    }

    public function dailyDetail(InvestmentLedger $ledger): View
    {
        /** @var Investor $investor */
        $investor = Auth::guard('investor')->user();
        $rows = $ledger->dailyInterestHistory($investor->id, Carbon::today(), null, true);
        $months = [];
        if ($rows) {
            $firstMonth = Carbon::parse($rows[0]['tanggal'])->startOfMonth();
            $lastMonth = Carbon::today()->startOfMonth();
            for ($month = $firstMonth->copy(); $month->lessThanOrEqualTo($lastMonth); $month->addMonth()) {
                $months[] = ['value' => $month->format('Y-m'), 'label' => $month->locale('id')->translatedFormat('F Y')];
            }
        }
        $monthValues = array_column($months, 'value');
        $requestedMonth = request()->query('bulan');
        $selectedMonth = $monthValues
            ? (in_array($requestedMonth, $monthValues, true) ? $requestedMonth : end($monthValues))
            : Carbon::today()->format('Y-m');
        $selectedMonthLabel = collect($months)->firstWhere('value', $selectedMonth)['label'] ?? $selectedMonth;
        $monthStart = Carbon::createFromFormat('Y-m', $selectedMonth)->startOfMonth();
        $monthRows = array_values(array_filter($rows, fn (array $row) => str_starts_with($row['tanggal'], $selectedMonth)));
        $previousRows = array_values(array_filter($rows, fn (array $row) => $row['tanggal'] < $monthStart->format('Y-m-d')));
        $previous = $previousRows ? end($previousRows) : null;
        array_unshift($monthRows, [
            'tanggal' => $monthStart->copy()->subDay()->format('Y-m-d'),
            'deskripsi' => 'Saldo bulan sebelumnya',
            'sisa_pokok' => $previous['sisa_pokok'] ?? 0,
            'bunga_harian' => 0,
            'penarikan_bunga' => 0,
            'saldo_bunga' => $previous['saldo_bunga'] ?? 0,
            'saldo_sebelumnya' => true,
        ]);
        $lastRow = end($monthRows);

        return view('investor-portal.detail', [
            'investor' => $investor,
            'months' => $months,
            'selectedMonth' => $selectedMonth,
            'selectedMonthLabel' => $selectedMonthLabel,
            'monthRows' => $monthRows,
            'openingBalance' => (float) ($previous['saldo_bunga'] ?? 0),
            'closingBalance' => (float) ($lastRow['saldo_bunga'] ?? 0),
        ]);
    }

    public function history(): View
    {
        /** @var Investor $investor */
        $investor = Auth::guard('investor')->user();
        $deposits = $investor->receipts()->with('project')->get()->map(fn ($receipt) => [
            'date' => $receipt->tanggal_transaksi,
            'project' => $receipt->project?->nama_proyek ?? '-',
            'type' => $receipt->jenis_transaksi === 'modal' ? 'Setoran Modal' : 'Setoran Investor',
            'kind' => $receipt->jenis_transaksi,
            'code' => $receipt->kode,
            'amount' => (float) $receipt->nominal_uang,
            'note' => $receipt->keterangan,
            'sort_id' => $receipt->id,
        ]);
        $withdrawals = $investor->withdrawals()->with('project')->get()->map(fn ($withdrawal) => [
            'date' => $withdrawal->tanggal_penarikan,
            'project' => $withdrawal->project?->nama_proyek ?? '-',
            'type' => $withdrawal->jenis_penarikan === 'pokok' ? 'Penarikan Modal' : 'Penarikan Bunga',
            'kind' => $withdrawal->jenis_transaksi,
            'code' => null,
            'amount' => -(float) $withdrawal->nominal_uang,
            'note' => $withdrawal->keterangan,
            'sort_id' => $withdrawal->id,
        ]);
        $history = $deposits->concat($withdrawals)->sortByDesc(fn (array $row) => [$row['date']->format('Y-m-d'), $row['sort_id']])->values();

        return view('investor-portal.history', compact('investor', 'history'));
    }
}
