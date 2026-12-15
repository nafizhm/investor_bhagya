<?php

namespace App\Http\Controllers;

use App\Models\Investor;
use App\Models\Project;
use App\Models\Receipt;
use App\Models\Withdrawal;
use App\Services\InvestmentLedger;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(InvestmentLedger $ledger): View
    {
        if (! session('active_project_id')) {
            $project = Project::query()->where('status', 'aktif')->orderBy('nama_proyek')->first();
            if ($project) {
                session(['active_project_id' => $project->id]);
            }
        }
        $modal = Investor::query()->whereHas('receipts', fn ($query) => $query->where('project_id', session('active_project_id'))->where('jenis_transaksi', 'modal'))->get();
        $investors = Investor::query()->whereHas('receipts', fn ($query) => $query->where('project_id', session('active_project_id'))->where('jenis_transaksi', 'investor'))->get();
        $modal->each(function (Investor $person) use ($ledger): void {
            $balance = $ledger->calculate($person->id, 'modal', now());
            $person->total_investasi = $balance['pokok_awal'];
            $person->ditarik = $balance['pokok_ditarik'];
            $person->sisa_investasi = $balance['pokok'];
        });
        $investors->each(function (Investor $person) use ($ledger): void {
            $balance = $ledger->calculate($person->id, 'investor', now());
            $person->total_investasi = $balance['pokok_awal'];
            $person->ditarik = $balance['pokok_ditarik'];
            $person->sisa_investasi = $balance['pokok'];
        });

        $projectId = session('active_project_id');
        $latestSchedules = Receipt::query()->where('project_id', $projectId)->where('jenis_transaksi', 'investor')
            ->whereNull('investment_group_id')
            ->whereNotNull('kode')->orderBy('tanggal_transaksi')->orderBy('id')->get()
            ->keyBy(fn (Receipt $receipt) => $receipt->investor_id.':'.$receipt->kode);
        $paidInterest = Withdrawal::query()->where('project_id', $projectId)->where('jenis_transaksi', 'investor')
            ->where('jenis_penarikan', 'bunga')->selectRaw('investor_id, SUM(nominal_uang) AS total_dibayar')
            ->groupBy('investor_id')->pluck('total_dibayar', 'investor_id');

        $investors->each(function (Investor $person) use ($projectId, $latestSchedules, $paidInterest): void {
            $receipts = Receipt::query()->where('project_id', $projectId)->where('jenis_transaksi', 'investor')
                ->with('investmentGroup.terms')
                ->where('investor_id', $person->id)->orderBy('tanggal_transaksi')->orderBy('id')->get();
            $totalInterest = 0.0;
            $dailyInterest = 0.0;
            foreach ($receipts as $receipt) {
                $receipt->applyGroupTerms();
                $schedule = $receipt->investment_group_id ? $receipt
                    : ($receipt->kode ? $latestSchedules->get($receipt->investor_id.':'.$receipt->kode) : $receipt);
                $lastDueDate = collect([
                    $schedule->tanggal_jatuh_tempo,
                    $schedule->tanggal_jatuh_tempo_2,
                    $schedule->tanggal_jatuh_tempo_3,
                    $schedule->tanggal_jatuh_tempo_4,
                ])->filter()->last();
                if (! $receipt->investmentGroup || $receipt->investmentGroup->tanggal_mulai->lte(Carbon::today())) {
                    $dailyInterest += (float) $receipt->nominal_uang * ((float) ($receipt->bunga ?? 0) / 100) / 365;
                }
                if (! $lastDueDate) {
                    continue;
                }

                $previousDate = CarbonImmutable::parse($receipt->investmentGroup?->tanggal_mulai ?? $receipt->tanggal_transaksi)->startOfDay();
                foreach ([
                    $schedule->tanggal_jatuh_tempo,
                    $schedule->tanggal_jatuh_tempo_2,
                    $schedule->tanggal_jatuh_tempo_3,
                    $schedule->tanggal_jatuh_tempo_4,
                ] as $dueDate) {
                    if (! $dueDate) {
                        continue;
                    }
                    $due = CarbonImmutable::parse($dueDate)->startOfDay();
                    $days = max(0, $previousDate->diffInDays($due));
                    $totalInterest += (float) $receipt->nominal_uang * ((float) ($receipt->bunga ?? 0) / 100) * ($days / 365);
                    $previousDate = $due;
                }
            }

            $person->bunga_perhari = $dailyInterest;
            $person->bunga_total = $totalInterest;
            $person->bunga_terbayar = (float) ($paidInterest[$person->id] ?? 0);
            $person->bunga_sisa = max(0, $totalInterest - $person->bunga_terbayar);
        });

        $modal = $modal->sortByDesc(fn (Investor $person) => (float) ($person->persentase ?? 0))->values();
        $investors = $investors->sortByDesc('total_investasi')->values();

        $totalModal = (float) $modal->sum('total_investasi');
        $totalInvestor = (float) $investors->sum('total_investasi');
        $jumlahDitarik = (float) $modal->sum('ditarik') + (float) $investors->sum('ditarik');
        $sisaModal = (float) $modal->sum('sisa_investasi') + (float) $investors->sum('sisa_investasi');

        return view('dashboard', [
            'modalInvestors' => $modal,
            'investors' => $investors,
            'jumlahModal' => $totalModal,
            'jumlahInvestor' => $totalInvestor,
            'jumlahDitarik' => $jumlahDitarik,
            'sisaModal' => $sisaModal,
            'totalModal' => $totalModal,
            'totalInvestor' => $totalInvestor,
            'totalDailyInterest' => $investors->sum('bunga_perhari'),
            'totalScheduledInterest' => $investors->sum('bunga_total'),
            'totalPaidInterest' => $investors->sum('bunga_terbayar'),
            'totalRemainingInterest' => $investors->sum('bunga_sisa'),
        ]);
    }

    public function investorTransactions(Investor $investor, Request $request, InvestmentLedger $ledger): JsonResponse
    {
        $kind = $request->query('jenis') === 'investor' ? 'investor' : 'modal';
        abort_unless(Receipt::query()->where('investor_id', $investor->id)->where('project_id', session('active_project_id'))->where('jenis_transaksi', $kind)->exists(), 404);
        $ledgerData = $ledger->calculate($investor->id, $kind, Carbon::today());

        return response()->json([
            'history' => array_map(fn (array $event) => [
                'tanggal_transaksi' => $event['date'],
                'jenis' => $event['type'],
                'kode' => $event['kode'] ?? null,
                'nominal_uang' => $event['nominal_uang'],
                'bunga' => $event['bunga'],
                'bunga_berjalan' => $event['bunga_berjalan'],
                'hari_berjalan' => $event['hari_berjalan'] ?? null,
                'tanggal_jatuh_tempo' => $event['tanggal_jatuh_tempo'],
                'tanggal_jatuh_tempo_2' => $event['tanggal_jatuh_tempo_2'] ?? null,
                'tanggal_jatuh_tempo_3' => $event['tanggal_jatuh_tempo_3'] ?? null,
                'tanggal_jatuh_tempo_4' => $event['tanggal_jatuh_tempo_4'] ?? null,
                'keterangan' => $event['keterangan'],
            ], $ledgerData['history']),
            'pokok_awal' => $ledgerData['pokok_awal'],
            'pokok_tersisa' => $ledgerData['pokok'],
            'bunga_berjalan' => $ledgerData['bunga_berjalan'],
        ]);
    }

    public function investorDailyInterest(Investor $investor, InvestmentLedger $ledger): JsonResponse
    {
        abort_unless(Receipt::query()->where('investor_id', $investor->id)->where('project_id', session('active_project_id'))->where('jenis_transaksi', 'investor')->exists(), 404);
        $allRows = $ledger->dailyInterestHistory($investor->id, Carbon::today());
        $earliestMonth = Carbon::parse($allRows[0]['tanggal'])->startOfMonth();
        $lastMonth = Carbon::today()->startOfMonth();
        $validMonths = [];
        for ($month = $earliestMonth->copy(); $month->lessThanOrEqualTo($lastMonth); $month->addMonth()) {
            $validMonths[] = $month->format('Y-m');
        }
        $requestedMonth = request()->query('bulan');
        $selectedMonth = in_array($requestedMonth, $validMonths, true) ? $requestedMonth : end($validMonths);
        $monthStart = Carbon::createFromFormat('Y-m', $selectedMonth)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();
        if ($monthEnd->greaterThan(Carbon::today())) {
            $monthEnd = Carbon::today();
        }
        $monthRows = array_values(array_filter($allRows, fn (array $row) => str_starts_with($row['tanggal'], $selectedMonth)));
        $previousRows = array_values(array_filter($allRows, fn (array $row) => $row['tanggal'] < $monthStart->format('Y-m-d')));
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

        return response()->json([
            'history' => $monthRows,
            'bulan' => $selectedMonth,
            'saldo_awal_bulan' => (float) ($previous['saldo_bunga'] ?? 0),
            'saldo_akhir_bulan' => $monthRows ? (float) end($monthRows)['saldo_bunga'] : 0,
            'tanggal_akhir' => $monthEnd->format('Y-m-d'),
        ]);
    }

    public function investorDailyInterestPage(Investor $investor): View
    {
        $firstReceiptDate = Receipt::query()->where('investor_id', $investor->id)
            ->where('project_id', session('active_project_id'))->where('jenis_transaksi', 'investor')
            ->min('tanggal_transaksi');
        abort_unless($firstReceiptDate, 404);

        $firstMonth = Carbon::parse($firstReceiptDate)->startOfMonth();
        $lastMonth = Carbon::today()->startOfMonth();
        $months = [];
        for ($month = $firstMonth->copy(); $month->lessThanOrEqualTo($lastMonth); $month->addMonth()) {
            $months[] = ['value' => $month->format('Y-m'), 'label' => $month->locale('id')->translatedFormat('F Y')];
        }
        $monthValues = array_column($months, 'value');
        $requestedMonth = request()->query('bulan');
        $selectedMonth = in_array($requestedMonth, $monthValues, true) ? $requestedMonth : end($monthValues);
        $selectedMonthLabel = collect($months)->firstWhere('value', $selectedMonth)['label'] ?? $selectedMonth;

        return view('dashboard.investor-daily-interest', compact('investor', 'months', 'selectedMonth', 'selectedMonthLabel'));
    }
}
