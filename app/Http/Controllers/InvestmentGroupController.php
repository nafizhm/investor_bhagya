<?php

namespace App\Http\Controllers;

use App\Models\InvestmentGroup;
use App\Models\Investor;
use App\Models\Receipt;
use App\Models\Withdrawal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InvestmentGroupController extends Controller
{
    public function receipts(Investor $investor): JsonResponse
    {
        $receipts = Receipt::query()->where('project_id', session('active_project_id'))
            ->where('investor_id', $investor->id)->where('jenis_transaksi', 'investor')
            ->with('investmentGroup')->orderBy('tanggal_transaksi')->orderBy('id')->get();
        $withdrawals = Withdrawal::query()->where('project_id', session('active_project_id'))
            ->where('investor_id', $investor->id)->where('jenis_transaksi', 'investor')->get();

        return response()->json($receipts->map(function (Receipt $receipt) use ($withdrawals): array {
            $hasWithdrawal = $withdrawals->contains(fn (Withdrawal $withdrawal): bool => ! $withdrawal->kode || $withdrawal->kode === $receipt->kode);
            $reason = $receipt->investment_group_id ? 'Sudah masuk '.$receipt->investmentGroup->kode
                : ($hasWithdrawal ? 'Sudah terkait penarikan' : null);

            return [
                'id' => $receipt->id, 'kode' => $receipt->kode,
                'tanggal' => $receipt->tanggal_transaksi->format('Y-m-d'),
                'nominal' => $receipt->nominal_uang, 'bunga' => $receipt->bunga,
                'alasan' => $reason,
            ];
        }));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'investor_id' => ['required', 'integer'],
            'receipt_ids' => ['required', 'array', 'min:2', 'max:500'],
            'receipt_ids.*' => ['required', 'integer', 'distinct'],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'termin' => ['required', 'array:1,2,3,4', 'size:4'],
            'termin.1' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'termin.2' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:termin.1'],
            'termin.3' => ['nullable', 'date_format:Y-m-d'],
            'termin.4' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $group = DB::transaction(function () use ($data): InvestmentGroup {
            $investor = Investor::query()->where('status', 'aktif')->where('jenis', 'investor')
                ->lockForUpdate()->find($data['investor_id']);
            if (! $investor) {
                throw ValidationException::withMessages(['investor_id' => 'Pilih investor aktif.']);
            }
            $receipts = Receipt::query()->where('project_id', session('active_project_id'))
                ->where('investor_id', $investor->id)->where('jenis_transaksi', 'investor')
                ->whereIn('id', $data['receipt_ids'])->lockForUpdate()->get();
            if ($receipts->count() !== count($data['receipt_ids']) || $receipts->contains(fn (Receipt $receipt): bool => $receipt->investment_group_id !== null)) {
                throw ValidationException::withMessages(['receipt_ids' => 'Setoran tidak tersedia atau sudah dikelompokkan.']);
            }
            if ($receipts->contains(fn (Receipt $receipt): bool => $receipt->bunga === null) || $receipts->pluck('bunga')->unique()->count() !== 1) {
                throw ValidationException::withMessages(['receipt_ids' => 'Setoran yang digabung harus memiliki persentase bagi hasil yang sama.']);
            }
            $latestDate = $receipts->max(fn (Receipt $receipt): string => $receipt->tanggal_transaksi->format('Y-m-d'));
            if ($data['tanggal_mulai'] < $latestDate) {
                throw ValidationException::withMessages(['tanggal_mulai' => 'Tanggal mulai harus sama atau setelah setoran terakhir yang dipilih.']);
            }
            $codes = $receipts->pluck('kode')->filter()->unique();
            if (Receipt::query()->where('project_id', session('active_project_id'))->where('investor_id', $investor->id)
                ->where('jenis_transaksi', 'investor')->whereIn('kode', $codes)->whereNotIn('id', $data['receipt_ids'])->exists()) {
                throw ValidationException::withMessages(['receipt_ids' => 'Pilih seluruh setoran yang memakai kode pokok yang sama.']);
            }
            if (Withdrawal::query()->where('project_id', session('active_project_id'))->where('investor_id', $investor->id)
                ->where('jenis_transaksi', 'investor')->where(fn ($query) => $query->whereNull('kode')->orWhereIn('kode', $codes))->exists()) {
                throw ValidationException::withMessages(['receipt_ids' => 'Setoran yang sudah terkait penarikan tidak dapat dikelompokkan.']);
            }
            $previous = $data['tanggal_mulai'];
            foreach (range(1, 4) as $number) {
                $date = $data['termin'][$number] ?? null;
                if (! $date) {
                    continue;
                }
                if ($date < $previous) {
                    throw ValidationException::withMessages(['termin.'.$number => 'Tanggal termin harus berurutan setelah termin sebelumnya.']);
                }
                $previous = $date;
            }
            $group = InvestmentGroup::create([
                'investor_id' => $investor->id, 'project_id' => session('active_project_id'),
                'kode' => 'KLP-'.Str::uuid(), 'tanggal_mulai' => $data['tanggal_mulai'],
                'bunga' => $receipts->first()->bunga,
            ]);
            $group->update(['kode' => 'KLP-'.str_pad((string) $group->id, 6, '0', STR_PAD_LEFT)]);
            foreach ($data['termin'] as $number => $date) {
                if ($date) {
                    $group->terms()->create(['termin' => $number, 'tanggal_jatuh_tempo' => $date]);
                }
            }
            Receipt::query()->whereIn('id', $data['receipt_ids'])->update(['investment_group_id' => $group->id]);

            return $group;
        });

        return response()->json(['message' => 'Pengelompokan pokok berhasil disimpan.', 'group' => $group->load('terms')], 201);
    }
}
