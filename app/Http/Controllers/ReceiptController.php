<?php

namespace App\Http\Controllers;

use App\Models\Investor;
use App\Models\Receipt;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReceiptController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Receipt::query()->where('project_id', session('active_project_id'))->with(['investor:id,nama,jenis', 'investmentGroup.terms'])->orderByDesc('tanggal_transaksi')->orderByDesc('id')->get()->map(fn (Receipt $receipt) => [
            'id' => $receipt->id,
            'tanggal_transaksi' => $receipt->tanggal_transaksi->format('Y-m-d'),
            'investor_id' => $receipt->investor_id,
            'kode' => $receipt->kode,
            'investment_group_id' => $receipt->investment_group_id,
            'kode_kelompok' => $receipt->investmentGroup?->kode,
            'termin_kelompok' => $receipt->investmentGroup?->terms->map(fn ($term): array => [
                'termin' => $term->termin, 'tanggal' => $term->tanggal_jatuh_tempo->format('Y-m-d'),
            ])->values(),
            'nama' => $receipt->investor?->nama,
            'jenis' => $receipt->jenis_transaksi,
            'nominal_uang' => $receipt->nominal_uang,
            'bunga' => $receipt->bunga,
            'tanggal_jatuh_tempo' => $receipt->tanggal_jatuh_tempo?->format('Y-m-d'),
            'tanggal_jatuh_tempo_2' => $receipt->tanggal_jatuh_tempo_2?->format('Y-m-d'),
            'tanggal_jatuh_tempo_3' => $receipt->tanggal_jatuh_tempo_3?->format('Y-m-d'),
            'tanggal_jatuh_tempo_4' => $receipt->tanggal_jatuh_tempo_4?->format('Y-m-d'),
            'keterangan' => $receipt->keterangan,
        ]));
    }

    public function investors(): JsonResponse
    {
        return response()->json(Investor::query()->where('status', 'aktif')->orderBy('nama')->get(['id', 'nama', 'jenis']));
    }

    public function investorCodes(Investor $investor): JsonResponse
    {
        abort_unless($investor->jenis === 'investor', 404);
        $codes = Receipt::query()->where('investor_id', $investor->id)
            ->where('project_id', session('active_project_id'))->whereNull('investment_group_id')
            ->where('jenis_transaksi', 'investor')->whereNotNull('kode')
            ->orderByDesc('tanggal_transaksi')->orderByDesc('id')->get()
            ->groupBy('kode')->map(fn ($receipts, $code) => [
                'kode' => $code,
                'tanggal_terakhir' => $receipts->first()->tanggal_transaksi->format('Y-m-d'),
            ])->values();

        return response()->json($codes);
    }

    public function store(Request $request): JsonResponse
    {
        $receipt = DB::transaction(function () use ($request): Receipt {
            Investor::query()->whereKey($request->input('investor_id'))->lockForUpdate()->first();

            return Receipt::create($this->validatedData($request));
        });

        return response()->json(['message' => 'Penerimaan berhasil ditambahkan.', 'receipt' => $receipt], 201);
    }

    public function update(Request $request, Receipt $receipt): JsonResponse
    {
        abort_unless((int) $receipt->project_id === (int) session('active_project_id'), 404);
        DB::transaction(function () use ($request, $receipt): void {
            Investor::query()->whereIn('id', [$receipt->investor_id, $request->input('investor_id')])->orderBy('id')->lockForUpdate()->get();
            $receipt = Receipt::query()->lockForUpdate()->findOrFail($receipt->id);
            if ($receipt->investment_group_id) {
                throw ValidationException::withMessages(['receipt' => 'Setoran dalam kelompok tidak dapat diubah satu per satu.']);
            }
            $receipt->update($this->validatedData($request, $receipt));
        });

        return response()->json(['message' => 'Penerimaan berhasil diperbarui.']);
    }

    public function destroy(Receipt $receipt): JsonResponse
    {
        abort_unless((int) $receipt->project_id === (int) session('active_project_id'), 404);
        DB::transaction(function () use ($receipt): void {
            Investor::query()->whereKey($receipt->investor_id)->lockForUpdate()->first();
            $receipt = Receipt::query()->lockForUpdate()->findOrFail($receipt->id);
            if ($receipt->investment_group_id) {
                throw ValidationException::withMessages(['receipt' => 'Setoran dalam kelompok tidak dapat dihapus satu per satu.']);
            }
            $receipt->delete();
        });

        return response()->json(['message' => 'Penerimaan berhasil dihapus.']);
    }

    public function pdf(Receipt $receipt): Response
    {
        $receipt->load(['investor', 'investmentGroup.terms']);
        abort_unless((int) $receipt->project_id === (int) session('active_project_id'), 404);
        $money = 'Rp '.number_format((float) $receipt->nominal_uang, 0, ',', '.');
        $transactionDate = $receipt->tanggal_transaksi->format('d/m/Y');
        $investorName = ($receipt->investor?->nama ?? '-').($receipt->kode ? ' ('.$receipt->kode.')' : '');
        $kind = ucfirst($receipt->jenis_transaksi ?? '-');
        $logoPath = public_path('images/bhagya-group-logo-receipt.jpg');
        $logo = file_get_contents($logoPath);
        [$logoWidth, $logoHeight] = getimagesize($logoPath);

        $content = $this->pdfRect(0, 720, 595, 122, [0.06, 0.22, 0.32]);
        $content .= $this->pdfRect(42, 744, 86, 74, [1, 1, 1]);
        $content .= "q\n72 0 0 60 49 751 cm\n/Logo Do\nQ\n";
        $content .= $this->pdfTextAt('BHAGYA BRIDGING', 'F2', 21, 151, 793, [1, 1, 1]);
        $content .= $this->pdfTextAt('BUKTI PENERIMAAN DANA', 'F1', 10, 152, 773, [0.82, 0.88, 0.9]);
        $content .= $this->pdfTextAt('KWITANSI', 'F2', 23, 42, 681, [0.06, 0.22, 0.32]);
        $content .= $this->pdfTextAt('No. '.str_pad((string) $receipt->id, 6, '0', STR_PAD_LEFT), 'F2', 10, 430, 691, [0.35, 0.4, 0.45]);
        $content .= $this->pdfLine(42, 665, 553, 665, [0.82, 0.85, 0.88]);
        $content .= $this->pdfTextAt('TELAH DITERIMA DARI', 'F2', 8, 42, 642, [0.4, 0.46, 0.5]);
        $content .= $this->pdfTextAt($investorName, 'F2', 16, 42, 615, [0.1, 0.16, 0.2]);
        $content .= $this->pdfTextAt('Jenis pemodal: '.$kind, 'F1', 10, 42, 594, [0.35, 0.4, 0.45]);
        $content .= $this->pdfRect(42, 519, 511, 53, [0.94, 0.97, 0.97]);
        $content .= $this->pdfTextAt('JUMLAH PENERIMAAN', 'F2', 8, 58, 553, [0.3, 0.4, 0.43]);
        $content .= $this->pdfTextAt($money, 'F2', 22, 58, 530, [0.04, 0.36, 0.43]);

        $details = [
            ['Tanggal transaksi', $transactionDate],
        ];
        if ($receipt->investment_group_id) {
            $details[] = ['Kelompok pokok', $receipt->investmentGroup->kode];
            $details[] = ['Mulai bagi hasil', $receipt->investmentGroup->tanggal_mulai->locale('id')->translatedFormat('d F Y')];
        }
        if ($receipt->investor?->jenis === 'investor' && $receipt->bunga !== null) {
            $details[] = ['Bunga', rtrim(rtrim(number_format((float) $receipt->bunga, 2, ',', '.'), '0'), ',').'%'];
            $schedule = $receipt;
            if ($receipt->investment_group_id) {
                $schedule = clone $receipt;
                $schedule->applyGroupTerms();
            } elseif ($receipt->kode) {
                $schedule = Receipt::query()->where('project_id', $receipt->project_id)
                    ->where('investor_id', $receipt->investor_id)->where('jenis_transaksi', 'investor')
                    ->where('kode', $receipt->kode)->orderByDesc('tanggal_transaksi')->orderByDesc('id')->first() ?? $receipt;
            }
            $previousDate = CarbonImmutable::parse($receipt->investmentGroup?->tanggal_mulai ?? $schedule->tanggal_transaksi)->startOfDay();
            foreach ([$schedule->tanggal_jatuh_tempo, $schedule->tanggal_jatuh_tempo_2, $schedule->tanggal_jatuh_tempo_3, $schedule->tanggal_jatuh_tempo_4] as $index => $dueDate) {
                if (! $dueDate) {
                    continue;
                }
                $due = CarbonImmutable::parse($dueDate)->startOfDay();
                $days = max(0, $previousDate->diffInDays($due));
                $interestAmount = (float) $receipt->nominal_uang * ((float) $receipt->bunga / 100) * ($days / 365);
                $details[] = [
                    'Bunga termin '.($index + 1).' ('.$due->format('d/m/Y').')',
                    'Rp '.number_format($interestAmount, 0, ',', '.'),
                ];
                $previousDate = $due;
            }
        }
        $y = 487;
        foreach ($details as [$label, $value]) {
            $content .= $this->pdfTextAt($label, 'F1', 10, 50, $y, [0.4, 0.46, 0.5]);
            $content .= $this->pdfTextAt($value, 'F2', 10, 230, $y, [0.1, 0.16, 0.2]);
            $content .= $this->pdfLine(50, $y - 10, 545, $y - 10, [0.9, 0.91, 0.92]);
            $y -= 30;
        }

        $content .= $this->pdfTextAt('KETERANGAN', 'F2', 8, 50, $y - 2, [0.4, 0.46, 0.5]);
        $noteLines = explode("\n", wordwrap($this->pdfText($receipt->keterangan ?: '-'), 82, "\n", true));
        $noteY = $y - 25;
        foreach (array_slice($noteLines, 0, 5) as $line) {
            $content .= $this->pdfTextAt($line, 'F1', 10, 50, $noteY, [0.1, 0.16, 0.2]);
            $noteY -= 16;
        }
        $thanksY = min(363, $noteY - 16);
        $signatureY = max(90, $thanksY - 68);
        $content .= $this->pdfTextAt('Terima kasih atas kepercayaan Anda.', 'F1', 10, 50, $thanksY, [0.35, 0.4, 0.45]);
        $content .= $this->pdfTextAt('Hormat kami,', 'F1', 10, 390, $signatureY + 45, [0.35, 0.4, 0.45]);
        $content .= $this->pdfLine(390, $signatureY, 535, $signatureY, [0.35, 0.4, 0.45]);
        $content .= $this->pdfTextAt('Bhagya Bridging', 'F2', 10, 390, $signatureY - 17, [0.1, 0.16, 0.2]);
        $content .= $this->pdfLine(42, 65, 553, 65, [0.82, 0.85, 0.88]);
        $content .= $this->pdfTextAt('BHAGYA BRIDGING  |  Bukti penerimaan dana', 'F1', 8, 42, 48, [0.5, 0.55, 0.58]);

        $pdf = $this->makePdf($content, $logo, $logoWidth, $logoHeight);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="kwitansi-penerimaan-'.$receipt->id.'.pdf"',
        ]);
    }

    private function validatedData(Request $request, ?Receipt $receipt = null): array
    {
        $request->merge(['nominal_uang' => str_replace('.', '', (string) $request->input('nominal_uang'))]);
        $investor = Investor::query()->where('status', 'aktif')->find($request->input('investor_id'));
        $request->merge(['tanggal_jatuh_tempo' => $investor?->jenis === 'investor'
            ? $request->input('tanggal_jatuh_tempo_1')
            : $request->input('tanggal_jatuh_tempo_modal')]);
        $request->merge(['bunga' => str_replace(',', '.', (string) $request->input('bunga'))]);

        $codeMode = $request->input('kode_mode', 'baru');
        $selectedCode = trim((string) $request->input('kode_lama'));

        $data = $request->validate([
            'tanggal_transaksi' => ['required', 'date'],
            'investor_id' => ['required', 'integer', Rule::exists('investors', 'id')],
            'kode_mode' => [Rule::requiredIf(! $receipt && $investor?->jenis === 'investor'), Rule::in(['baru', 'lama'])],
            'kode_lama' => [Rule::requiredIf(! $receipt && $investor?->jenis === 'investor' && $codeMode === 'lama'), 'nullable', 'string', 'max:50'],
            'nominal_uang' => ['required', 'numeric', 'gt:0', 'max:999999999999.99'],
            'bunga' => [Rule::requiredIf($investor?->jenis === 'investor'), 'nullable', 'numeric', 'min:0', 'max:100'],
            'tanggal_jatuh_tempo' => [Rule::requiredIf($investor?->jenis === 'investor'), 'nullable', 'date', 'after_or_equal:tanggal_transaksi'],
            'tanggal_jatuh_tempo_2' => ['nullable', 'date', 'after_or_equal:tanggal_transaksi'],
            'tanggal_jatuh_tempo_3' => ['nullable', 'date', 'after_or_equal:tanggal_transaksi'],
            'tanggal_jatuh_tempo_4' => ['nullable', 'date', 'after_or_equal:tanggal_transaksi'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
        ]);

        if ($investor?->jenis === 'investor') {
            $previousDate = $data['tanggal_jatuh_tempo'];
            foreach (['tanggal_jatuh_tempo_2', 'tanggal_jatuh_tempo_3', 'tanggal_jatuh_tempo_4'] as $field) {
                if (! empty($data[$field])) {
                    if ($data[$field] < $previousDate) {
                        throw ValidationException::withMessages([$field => 'Tanggal termin harus sama atau setelah termin sebelumnya yang diisi.']);
                    }
                    $previousDate = $data[$field];
                }
            }
        }

        if ($investor?->jenis !== 'investor') {
            $data['bunga'] = null;
            $data['kode'] = null;
            $data['tanggal_jatuh_tempo_2'] = null;
            $data['tanggal_jatuh_tempo_3'] = null;
            $data['tanggal_jatuh_tempo_4'] = null;
        }
        if ($investor?->jenis === 'investor') {
            if ($receipt) {
                $data['kode'] = $receipt->kode ?? $this->nextInvestorCode((int) $investor->id);
            } elseif ($codeMode === 'lama') {
                $existingCode = Receipt::query()->where('investor_id', $investor->id)
                    ->where('project_id', session('active_project_id'))->whereNull('investment_group_id')
                    ->where('jenis_transaksi', 'investor')
                    ->where('kode', $selectedCode)->orderByDesc('tanggal_transaksi')->orderByDesc('id')->first();
                if (! $existingCode) {
                    throw ValidationException::withMessages(['kode_lama' => 'Kode lama tidak ditemukan untuk investor ini pada proyek aktif.']);
                }
                if (strtotime($data['tanggal_transaksi']) < strtotime($existingCode->tanggal_transaksi->format('Y-m-d'))) {
                    throw ValidationException::withMessages(['tanggal_transaksi' => 'Tanggal transaksi harus sama atau setelah setoran terakhir pada kode tersebut.']);
                }
                $data['kode'] = $selectedCode;
            } else {
                $data['kode'] = $this->nextInvestorCode((int) $investor->id);
            }
        }
        $sameInvestor = $receipt && (int) $receipt->investor_id === (int) $data['investor_id'];
        $data['project_id'] = session('active_project_id');
        $data['jenis_transaksi'] = $sameInvestor
            ? $receipt->jenis_transaksi
            : ($investor?->jenis === 'investor' ? 'investor' : 'modal');

        return $data;
    }

    private function nextInvestorCode(int $investorId): string
    {
        $lastNumber = Receipt::query()
            ->where('investor_id', $investorId)
            ->whereNotNull('kode')
            ->get(['kode'])
            ->map(fn (Receipt $receipt) => preg_match('/-(\d+)$/', (string) $receipt->kode, $matches) ? (int) $matches[1] : 0)
            ->max() ?? 0;

        return '-'.str_pad((string) ($lastNumber + 1), 3, '0', STR_PAD_LEFT);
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
}
