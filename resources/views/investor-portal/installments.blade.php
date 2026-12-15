<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#102c3b">
    <title>Termin Bagi Hasil | Bhagya Bridging</title>
    <link rel="stylesheet" href="{{ asset('templates/plugins/fontawesome-free/css/all.min.css') }}">
    <style>
        :root{--navy:#102c3b;--navy2:#19475a;--ink:#18313d;--muted:#73838b;--bg:#f1f5f6}*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font-family:Inter,"Segoe UI",Arial,sans-serif;padding-bottom:82px}.topbar{position:sticky;top:0;z-index:5;background:var(--navy);color:#fff;padding:12px max(16px,calc((100vw - 980px)/2));display:flex;align-items:center;justify-content:space-between;box-shadow:0 3px 14px #102c3b26}.brand{display:flex;align-items:center;gap:11px}.brand img{width:54px;height:42px;object-fit:contain}.brand strong{letter-spacing:.08em;font-size:14px}.brand small{display:block;color:#c0ced3;font-size:11px;margin-top:2px}.logout{background:#ffffff12;border:1px solid #ffffff40;color:#fff;border-radius:9px;padding:9px 12px;font-size:13px;font-weight:700}.container{width:min(100% - 24px,850px);margin:20px auto 0}.heading h1{font-size:21px;margin:0 0 4px}.heading p{color:var(--muted);font-size:13px;margin:0 0 16px}.transaction{background:#fff;border-radius:14px;padding:15px;margin-bottom:10px;box-shadow:0 3px 14px #1234440b}.transaction-top{display:flex;justify-content:space-between;align-items:flex-start;gap:10px}.date{font-size:12px;color:var(--muted)}.amount{font-size:16px;font-weight:800;white-space:nowrap}.positive{color:#18805e}.negative{color:#bd514b}.tags{display:flex;flex-wrap:wrap;gap:6px;margin:8px 0}.tag{font-size:10px;font-weight:700;background:#eaf4f5;color:#257081;border-radius:20px;padding:4px 8px}.tag.modal{background:#e6f4f8;color:#16758b}.tag.investor{background:#fff2d2;color:#9a6b00}.project{font-size:13px;font-weight:700;margin:8px 0 4px}.note{font-size:12px;color:var(--muted);line-height:1.5}.empty{background:#fff;border-radius:14px;padding:25px;text-align:center;color:var(--muted)}.bottom-nav{position:fixed;z-index:8;bottom:0;left:0;right:0;display:grid;grid-template-columns:repeat(4,1fr);padding:8px max(6px,calc((100vw - 600px)/2)) calc(8px + env(safe-area-inset-bottom));background:#fff;border-top:1px solid #e1e8ea;box-shadow:0 -4px 16px #12344410}.bottom-nav a,.bottom-nav button{border:0;background:none;text-decoration:none;color:#52656e;text-align:center;font-size:10px;font-weight:700;padding:6px 2px}.bottom-nav i{display:block;font-size:17px;margin-bottom:4px;color:var(--navy2)}.bottom-nav button i{color:#b45d56}.bottom-nav .active,.bottom-nav .active i{color:#14718a}@media(min-width:700px){body{padding-bottom:28px}.bottom-nav{display:none}.container{margin-top:28px}.transaction{padding:18px}.amount{font-size:18px}}
    </style>
    <style>.logout-overlay{position:fixed;inset:0;z-index:30;background:#071720a8;display:flex;align-items:center;justify-content:center;padding:20px}.logout-overlay[hidden]{display:none}.logout-dialog{width:min(100%,390px);padding:24px;border-radius:18px;background:#fff;color:#18313d;text-align:center;box-shadow:0 22px 70px #0005}.logout-dialog .icon{width:54px;height:54px;margin:0 auto 12px;border-radius:50%;display:grid;place-items:center;background:#fff2e9;color:#bd6a4d;font-size:22px}.logout-dialog h2{font-size:19px;margin:0 0 8px}.logout-dialog p{color:#73838b;font-size:14px;line-height:1.5;margin:0 0 20px}.logout-actions{display:flex;gap:10px}.logout-actions button{flex:1;border:0;border-radius:10px;padding:12px;font-weight:700}.logout-cancel{background:#edf1f2;color:#405761}.logout-confirm{background:#b84e48;color:#fff}</style>
<style>.installment{display:flex;justify-content:space-between;align-items:center;gap:12px;border-top:1px solid #e1e8ea;padding:13px 0;font-size:13px}.installment strong{white-space:nowrap}.installment .note{margin-top:4px}.payment-status{display:inline-block;margin-top:7px;padding:4px 8px;border-radius:12px;font-size:11px;font-weight:700;background:#edf1f2;color:#52656e}.payment-status.lunas{background:#e4f5eb;color:#177449}.payment-status.sebagian{background:#fff2d2;color:#8b6200}.payment-amount{text-align:right}.total{padding-bottom:0}</style></head>
<body>
<header class="topbar"><div class="brand"><img src="{{ asset('images/bhagya-group-logo.png') }}" alt="Bhagya Group"><div><strong>BHAGYA BRIDGING</strong><small>Portal Pemodal</small></div></div><button class="logout" type="button" onclick="openLogoutConfirm()"><i class="fas fa-sign-out-alt mr-1"></i>Keluar</button></header>
<main class="container">
    <header class="heading"><h1>Termin Bagi Hasil</h1><p>{{ $investor->nama }} · Seluruh proyek · Berdasarkan setoran investor</p></header>
    @forelse($deposits as $deposit)
        <article class="transaction">
            <div class="transaction-top"><span class="date">Setoran {{ $deposit['receipt']->tanggal_transaksi->format('d/m/Y') }}</span><strong class="amount">Rp {{ number_format((float) $deposit['receipt']->nominal_uang, 0, ',', '.') }}</strong></div>
            <div class="tags"><span class="tag">Kode: {{ $deposit['receipt']->kode ?: 'Setoran #'.$deposit['receipt']->id }}</span><span class="tag investor">Bagi hasil {{ number_format((float) $deposit['receipt']->bunga, 2, ',', '.') }}% / tahun</span></div>
            <div class="project">{{ $deposit['receipt']->project?->nama_proyek ?? '-' }}</div>
            @if($deposit['receipt']->investment_group_id)
                <div class="note">Pokok kelompok dari {{ $deposit['members']->count() }} setoran. Mulai bagi hasil {{ $deposit['receipt']->tanggal_transaksi->locale('id')->translatedFormat('d F Y') }}.</div>
                <details class="note"><summary>Rincian setoran asal</summary>@foreach($deposit['members'] as $member)<div>{{ $member->tanggal_transaksi->locale('id')->translatedFormat('d F Y') }} · {{ $member->kode ?: '-' }} · Rp {{ number_format((float) $member->nominal_uang, 0, ',', '.') }}</div>@endforeach</details>
            @endif
            @forelse($deposit['installments'] as $installment)
                <div class="installment"><div><strong>Termin {{ $installment['termin'] }}</strong><div class="note">Jatuh tempo {{ \Carbon\Carbon::parse($installment['tanggal'])->format('d/m/Y') }} · {{ $installment['hari'] }} hari</div>
                    <span class="payment-status {{ $installment['status_pembayaran'] }}">
                        @if($installment['status_pembayaran'] === 'lunas')<i class="fas fa-check-circle" aria-hidden="true"></i> Sudah dicairkan
                        @elseif($installment['status_pembayaran'] === 'sebagian')Dicairkan sebagian
                        @elseif($installment['status_pembayaran'] === 'nihil')Tidak ada bagi hasil
                        @else Belum dicairkan @endif
                    </span>
                </div><div class="payment-amount"><strong class="positive">Rp {{ number_format($installment['jumlah'], 0, ',', '.') }}</strong>
                    @if($installment['dibayar'] > 0)<div class="note">Dicairkan Rp {{ number_format($installment['dibayar'], 0, ',', '.') }}</div>@endif
                    @if($installment['status_pembayaran'] === 'sebagian')<div class="note">Sisa Rp {{ number_format($installment['belum_dibayar'], 0, ',', '.') }}</div>@endif
                </div></div>
            @empty
                <p class="note">Jadwal termin belum ditentukan untuk setoran ini.</p>
            @endforelse
            @if($deposit['installments']->isNotEmpty())
                <div class="installment total"><strong>Total bagi hasil</strong><strong>Rp {{ number_format($deposit['installments']->sum('jumlah'), 0, ',', '.') }}</strong></div>
            @endif
        </article>
    @empty
        <div class="empty">Belum ada setoran investor.</div>
    @endforelse
    <p class="note">Bagi hasil mengikuti jadwal termin setoran yang berlaku, dihitung dari nominal setoran × persentase tahunan × jumlah hari / 365. Status mengikuti penarikan bunga yang tercatat sampai hari ini, dialokasikan ke termin paling awal pada kode pokok dan proyek yang sama.</p>
</main>
<form id="logoutForm" method="POST" action="{{ route('investor-portal.logout') }}" hidden>@csrf</form>
<div class="logout-overlay" id="logoutConfirmation" role="presentation" hidden><section class="logout-dialog" role="alertdialog" aria-modal="true" aria-labelledby="logoutTitle" aria-describedby="logoutMessage"><div class="icon"><i class="fas fa-sign-out-alt"></i></div><h2 id="logoutTitle">Konfirmasi Keluar</h2><p id="logoutMessage">Apakah Anda yakin ingin keluar dari portal pemodal?</p><div class="logout-actions"><button class="logout-cancel" type="button" onclick="closeLogoutConfirm()">Batal</button><button class="logout-confirm" type="button" onclick="submitLogout()">Ya, Keluar</button></div></section></div>
@include('investor-portal.navigation')
<script>function openLogoutConfirm(){document.getElementById('logoutConfirmation').hidden=false}function closeLogoutConfirm(){document.getElementById('logoutConfirmation').hidden=true}function submitLogout(){document.getElementById('logoutForm').submit()}document.getElementById('logoutConfirmation').addEventListener('click',function(event){if(event.target===this)closeLogoutConfirm()});document.addEventListener('keydown',function(event){if(event.key==='Escape')closeLogoutConfirm()});</script>
</body>
</html>
