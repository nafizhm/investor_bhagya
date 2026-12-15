<?php

namespace App\Http\Controllers;

use App\Models\InvestmentGroup;
use App\Models\Investor;
use App\Models\Receipt;
use App\Models\Withdrawal;
use App\Services\InvestmentLedger;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class WithdrawalController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Withdrawal::query()->where('project_id', session('active_project_id'))->with('investor:id,nama')->orderByDesc('tanggal_penarikan')->orderByDesc('id')->get()->map(fn (Withdrawal $withdrawal) => [
            'id' => $withdrawal->id,
            'investor_id' => $withdrawal->investor_id,
            'kode' => $withdrawal->kode,
            'nama' => $withdrawal->investor?->nama,
            'jenis_transaksi' => $withdrawal->jenis_transaksi,
            'jenis_penarikan' => $withdrawal->jenis_penarikan,
            'tanggal_penarikan' => $withdrawal->tanggal_penarikan->format('Y-m-d'),
            'nominal_uang' => $withdrawal->nominal_uang,
            'keterangan' => $withdrawal->keterangan,
        ]));
    }

    public function participants(InvestmentLedger $ledger): JsonResponse
    {
        $participants = [];
        foreach (Investor::query()->where('status', 'aktif')->whereHas('receipts', fn ($query) => $query
            ->where('project_id', session('active_project_id'))
            ->where(fn ($query) => $query->whereNotNull('kode')->orWhereNotNull('investment_group_id')))->orderBy('nama')->get() as $investor) {
            foreach (['modal', 'investor'] as $kind) {
                $receipts = $investor->receipts()->where('project_id', session('active_project_id'))
                    ->where('jenis_transaksi', $kind)->with('investmentGroup')->get();
                if ($receipts->isEmpty()) {
                    continue;
                }
                $allBalance = $ledger->calculate($investor->id, $kind, now());
                $codes = [];
                foreach ($receipts->map(fn (Receipt $receipt) => $receipt->investmentGroup?->kode ?? $receipt->kode)->filter()->unique() as $code) {
                    $codeBalance = $ledger->calculate($investor->id, $kind, now(), null, (int) session('active_project_id'), $code);
                    if ($codeBalance['pokok'] <= 0.009 && $codeBalance['bunga_berjalan'] <= 0.009) {
                        continue;
                    }
                    $codes[] = ['kode' => $code, 'pokok_tersedia' => $codeBalance['pokok'], 'bunga_tersedia' => $codeBalance['bunga_berjalan']];
                }
                $balance = $kind === 'investor' ? $allBalance : $ledger->calculate($investor->id, $kind, now());
                if ($balance['pokok'] <= 0.009 && $balance['bunga_berjalan'] <= 0.009) {
                    continue;
                }
                $participants[] = [
                    'investor_id' => $investor->id,
                    'nama' => $investor->nama,
                    'jenis_transaksi' => $kind,
                    'pokok_tersedia' => $balance['pokok'],
                    'bunga_tersedia' => $balance['bunga_berjalan'],
                    'codes' => $codes,
                ];
            }
        }

        return response()->json($participants);
    }

    public function store(Request $request, InvestmentLedger $ledger): JsonResponse
    {
        $withdrawal = DB::transaction(function () use ($request, $ledger): Withdrawal {
            Investor::query()->whereKey($request->input('investor_id'))->lockForUpdate()->first();

            return Withdrawal::create($this->validatedData($request, $ledger));
        });

        return response()->json(['message' => 'Penarikan berhasil disimpan.', 'withdrawal' => $withdrawal], 201);
    }

    public function update(Request $request, Withdrawal $withdrawal, InvestmentLedger $ledger): JsonResponse
    {
        abort_unless((int) $withdrawal->project_id === (int) session('active_project_id'), 404);
        DB::transaction(function () use ($request, $ledger, $withdrawal): void {
            Investor::query()->whereIn('id', [$withdrawal->investor_id, $request->input('investor_id')])->orderBy('id')->lockForUpdate()->get();
            $withdrawal->update($this->validatedData($request, $ledger, $withdrawal));
        });

        return response()->json(['message' => 'Penarikan berhasil diperbarui.']);
    }

    public function destroy(Withdrawal $withdrawal): JsonResponse
    {
        abort_unless((int) $withdrawal->project_id === (int) session('active_project_id'), 404);
        $withdrawal->delete();

        return response()->json(['message' => 'Penarikan berhasil dihapus.']);
    }

    public function pdf(Withdrawal $withdrawal): Response
    {
        abort_unless((int) $withdrawal->project_id === (int) session('active_project_id'), 404);
        $withdrawal->load(['investor', 'project', 'investmentGroup']);
        $logoPath = public_path('images/bhagya-group-logo-receipt.jpg');
        $logo = file_get_contents($logoPath);
        [$logoWidth, $logoHeight] = getimagesize($logoPath);
        $amount = 'Rp '.number_format((float) $withdrawal->nominal_uang, 0, ',', '.');
        $withdrawalType = $withdrawal->jenis_penarikan === 'pokok' ? 'Penarikan Pokok' : 'Penarikan Bunga';
        $category = $withdrawal->jenis_transaksi === 'modal' ? 'Modal' : 'Investor';
        $investorName = ($withdrawal->investor?->nama ?? '-').($withdrawal->kode ? ' ('.$withdrawal->kode.')' : '');
        $principalReceipt = $withdrawal->kode
            ? Receipt::query()->where('project_id', $withdrawal->project_id)
                ->where('investor_id', $withdrawal->investor_id)
                ->where('jenis_transaksi', $withdrawal->jenis_transaksi)
                ->where('kode', $withdrawal->kode)
                ->whereDate('tanggal_transaksi', '<=', $withdrawal->tanggal_penarikan)
                ->orderBy('tanggal_transaksi')->orderBy('id')->first()
            : null;
        $principalDate = $withdrawal->investmentGroup?->tanggal_mulai ?? $principalReceipt?->tanggal_transaksi;
        $principalDescription = $withdrawal->kode
            ? str_replace('-', '', $withdrawal->kode).' / '.($principalDate?->locale('id')->translatedFormat('d F Y') ?? '-')
            : ($withdrawal->jenis_transaksi === 'modal' ? 'Gabungan setoran modal' : 'Kode setoran tidak tercatat');

        $content = $this->pdfRect(0, 720, 595, 122, [0.06, 0.22, 0.32]);
        $content .= $this->pdfRect(42, 744, 86, 74, [1, 1, 1]);
        $content .= "q\n72 0 0 60 49 751 cm\n/Logo Do\nQ\n";
        $content .= $this->pdfTextAt('BHAGYA BRIDGING', 'F2', 21, 151, 793, [1, 1, 1]);
        $content .= $this->pdfTextAt('BUKTI PENARIKAN DANA', 'F1', 10, 152, 773, [0.82, 0.88, 0.9]);
        $content .= $this->pdfTextAt('KWITANSI PENARIKAN', 'F2', 21, 42, 681, [0.06, 0.22, 0.32]);
        $content .= $this->pdfTextAt('No. '.str_pad((string) $withdrawal->id, 6, '0', STR_PAD_LEFT), 'F2', 10, 430, 691, [0.35, 0.4, 0.45]);
        $content .= $this->pdfLine(42, 665, 553, 665, [0.82, 0.85, 0.88]);
        $content .= $this->pdfTextAt('TELAH DIBAYARKAN KEPADA', 'F2', 8, 42, 642, [0.4, 0.46, 0.5]);
        $content .= $this->pdfTextAt($investorName, 'F2', 16, 42, 615, [0.1, 0.16, 0.2]);
        $content .= $this->pdfTextAt('Jenis pemodal: '.$category, 'F1', 10, 42, 594, [0.35, 0.4, 0.45]);
        $content .= $this->pdfRect(42, 519, 511, 53, [0.94, 0.97, 0.97]);
        $content .= $this->pdfTextAt('JUMLAH PENARIKAN', 'F2', 8, 58, 553, [0.3, 0.4, 0.43]);
        $content .= $this->pdfTextAt($amount, 'F2', 22, 58, 530, [0.04, 0.36, 0.43]);

        $details = [
            ['Tanggal penarikan', $withdrawal->tanggal_penarikan->format('d/m/Y')],
            ['Jenis penarikan', $withdrawalType],
            ['Pokok Bridging :', $principalDescription],
            ['Proyek', $withdrawal->project?->nama_proyek ?? '-'],
        ];
        $y = 487;
        foreach ($details as [$label, $value]) {
            $content .= $this->pdfTextAt($label, 'F1', 10, 50, $y, [0.4, 0.46, 0.5]);
            $content .= $this->pdfTextAt($value, 'F2', 10, 230, $y, [0.1, 0.16, 0.2]);
            $content .= $this->pdfLine(50, $y - 10, 545, $y - 10, [0.9, 0.91, 0.92]);
            $y -= 30;
        }
        $content .= $this->pdfTextAt('KETERANGAN', 'F2', 8, 50, $y - 2, [0.4, 0.46, 0.5]);
        $noteLines = explode("\n", wordwrap($this->pdfText($withdrawal->keterangan ?: '-'), 82, "\n", true));
        $noteY = $y - 25;
        foreach (array_slice($noteLines, 0, 5) as $line) {
            $content .= $this->pdfTextAt($line, 'F1', 10, 50, $noteY, [0.1, 0.16, 0.2]);
            $noteY -= 16;
        }
        $signatureY = max(150, min(350, $noteY - 68));
        $content .= $this->pdfTextAt('Terima kasih.', 'F1', 10, 50, $signatureY + 35, [0.35, 0.4, 0.45]);
        $content .= $this->pdfTextAt('Penerima,', 'F1', 10, 390, $signatureY + 45, [0.35, 0.4, 0.45]);
        $content .= $this->pdfLine(390, $signatureY, 535, $signatureY, [0.35, 0.4, 0.45]);
        $content .= $this->pdfTextAt($withdrawal->investor?->nama ?? '-', 'F2', 9, 390, $signatureY - 17, [0.1, 0.16, 0.2]);
        $content .= $this->pdfLine(42, 65, 553, 65, [0.82, 0.85, 0.88]);
        $content .= $this->pdfTextAt('BHAGYA BRIDGING  |  Bukti penarikan dana', 'F1', 8, 42, 48, [0.5, 0.55, 0.58]);

        $pdf = $this->makePdf($content, $logo, $logoWidth, $logoHeight);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="kwitansi-penarikan-'.$withdrawal->id.'.pdf"',
        ]);
    }

    private function pdfText(string $value): string
    {
        $value = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) ?: $value;

        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', '', ' '], $value);
    }

    private function pdfTextAt(string $text, string $font, int $size, int $x, int $y, array $color): string
    {
        [$r, $g, $b] = $color;

        return sprintf("BT\n%.3F %.3F %.3F rg\n/%s %d Tf\n%d %d Td\n(%s) Tj\nET\n", $r, $g, $b, $font, $size, $x, $y, $this->pdfText($text));
    }

    private function pdfRect(int $x, int $y, int $width, int $height, array $color): string
    {
        return sprintf("%.3F %.3F %.3F rg\n%d %d %d %d re f\n", $color[0], $color[1], $color[2], $x, $y, $width, $height);
    }

    private function pdfLine(int $x1, int $y1, int $x2, int $y2, array $color): string
    {
        return sprintf("%.3F %.3F %.3F RG\n0.7 w\n%d %d m %d %d l S\n", $color[0], $color[1], $color[2], $x1, $y1, $x2, $y2);
    }

    private function makePdf(string $content, string $logo, int $logoWidth, int $logoHeight): string
    {
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 5 0 R /F2 6 0 R >> /XObject << /Logo 7 0 R >> >> /Contents 4 0 R >>',
            '<< /Length '.strlen($content).">>\nstream\n{$content}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>',
            '<< /Type /XObject /Subtype /Image /Width '.$logoWidth.' /Height '.$logoHeight.' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length '.strlen($logo).">>\nstream\n{$logo}\nendstream",
        ];
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n{$object}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= 'xref'."\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf.'trailer'."\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
    }

    private function validatedData(Request $request, InvestmentLedger $ledger, ?Withdrawal $current = null): array
    {
        $request->merge(['nominal_uang' => str_replace('.', '', (string) $request->input('nominal_uang'))]);
        $data = $request->validate([
            'investor_id' => ['required', 'integer', Rule::exists('investors', 'id')],
            'jenis_transaksi' => ['required', Rule::in(['modal', 'investor'])],
            'kode' => [Rule::requiredIf($request->input('jenis_transaksi') === 'investor'), 'nullable', 'string', 'max:50'],
            'jenis_penarikan' => ['required', Rule::in(['pokok', 'bunga'])],
            'tanggal_penarikan' => ['required', 'date', 'before_or_equal:today'],
            'nominal_uang' => ['required', 'numeric', 'gt:0', 'max:999999999999.99'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
        ]);

        $investor = Investor::query()->where('status', 'aktif')->find($data['investor_id']);
        abort_unless($investor, 404);
        $hasKind = Receipt::query()->where('investor_id', $data['investor_id'])->where('project_id', session('active_project_id'))->where('jenis_transaksi', $data['jenis_transaksi'])->exists();
        if (! $hasKind) {
            throw ValidationException::withMessages(['investor_id' => 'Pemodal tidak memiliki transaksi pada jenis ini.']);
        }

        $data['investment_group_id'] = null;
        if ($data['jenis_transaksi'] === 'investor') {
            $group = InvestmentGroup::query()->where('project_id', session('active_project_id'))
                ->where('investor_id', $investor->id)->where('kode', $data['kode'])->first();
            $hasCode = Receipt::query()->where('project_id', session('active_project_id'))
                ->where('investor_id', $investor->id)->where('jenis_transaksi', 'investor')
                ->whereNull('investment_group_id')->where('kode', $data['kode'])->exists();
            if (! $group && ! $hasCode) {
                throw ValidationException::withMessages(['kode' => 'Kode pokok tidak tersedia untuk investor dan proyek ini.']);
            }
            if ($group && Carbon::parse($data['tanggal_penarikan'])->lt($group->tanggal_mulai)) {
                throw ValidationException::withMessages(['tanggal_penarikan' => 'Penarikan kelompok harus sama atau setelah tanggal mulai kelompok.']);
            }
            $data['investment_group_id'] = $group?->id;
        }

        $balance = $ledger->calculate(
            (int) $data['investor_id'],
            $data['jenis_transaksi'],
            Carbon::parse($data['tanggal_penarikan']),
            $current?->id,
            (int) session('active_project_id'),
            $data['kode'] ?? null,
        );
        $available = $data['jenis_penarikan'] === 'pokok' ? $balance['pokok'] : $balance['bunga_berjalan'];
        if ((float) $data['nominal_uang'] > $available + 0.009) {
            $label = $data['jenis_penarikan'] === 'pokok' ? 'pokok tersedia' : 'bunga berjalan tersedia';
            throw ValidationException::withMessages(['nominal_uang' => 'Nominal melebihi '.$label.' sebesar Rp '.number_format($available, 0, ',', '.').'.']);
        }

        $data['project_id'] = session('active_project_id');
        if ($data['jenis_transaksi'] === 'modal') {
            $data['kode'] = null;
        }

        return $data;
    }
}
