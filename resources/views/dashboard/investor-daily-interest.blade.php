@extends('layouts.app')
@section('title', 'Rincian Bunga Harian | Bhagya Bridging')
@section('content')
@push('styles')
<style>
    #dailyInterestTable th,#dailyInterestTable td{font-size:.84rem;vertical-align:middle}
    #dailyInterestTable .money{text-align:right;white-space:nowrap}
    #dailyInterestTable .rupiah-cell{display:flex;justify-content:space-between;align-items:center;gap:.55rem;width:100%;min-width:125px}
    #dailyInterestTable .rupiah-value{text-align:right;flex:1}
</style>
@endpush
<div class="content-header"><div class="container-fluid"><div class="d-flex align-items-center"><a href="{{ route('dashboard') }}" class="btn btn-default btn-sm mr-3"><i class="fas fa-arrow-left mr-1"></i>Dashboard</a><div><h1 class="m-0">Rincian Bunga Harian</h1><p class="text-muted mb-0 mt-1">{{ $investor->nama }} · Investor</p></div></div></div></div>
<section class="content"><div class="container-fluid">
    <div class="card card-outline card-success">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-calendar-alt mr-1"></i>Filter Periode</h3></div>
        <div class="card-body"><form method="GET" action="{{ route('dashboard.investor-daily-interest.page', ['investor' => $investor->id]) }}" class="form-inline"><label for="monthFilter" class="mr-2">Bulan</label><select id="monthFilter" name="bulan" class="form-control mr-2">@foreach($months as $month)<option value="{{ $month['value'] }}" @selected($selectedMonth === $month['value'])>{{ $month['label'] }}</option>@endforeach</select><button class="btn btn-success" type="submit"><i class="fas fa-filter mr-1"></i>Tampilkan</button></form><small class="form-text text-muted mt-2">Pilihan bulan tersedia dari awal transaksi sampai bulan berjalan.</small></div>
    </div>
    <div class="row"><div class="col-md-6"><div class="small-box bg-info"><div class="inner"><h3 id="openingBalance">Rp 0</h3><p>Saldo Bunga Bulan Sebelumnya</p></div><div class="icon"><i class="fas fa-history"></i></div></div></div><div class="col-md-6"><div class="small-box bg-success"><div class="inner"><h3 id="closingBalance">Rp 0</h3><p>Saldo Bunga Akhir Periode</p></div><div class="icon"><i class="fas fa-coins"></i></div></div></div></div>
    <div class="card"><div class="card-header"><h3 class="card-title">Pergerakan Bunga <span class="text-muted">— {{ $selectedMonthLabel }}</span></h3></div><div class="card-body"><div id="dailyInterestLoading" class="text-center py-4"><span class="spinner-border text-success"></span><div class="mt-2 text-muted">Memuat rincian bunga...</div></div><div class="table-responsive"><table id="dailyInterestTable" class="table table-bordered table-striped table-sm" style="display:none"><thead><tr><th style="width:48px">No</th><th>Tanggal</th><th>Deskripsi</th><th class="money">Sisa Pokok</th><th class="money">Bunga Hari Ini</th><th class="money">Penarikan Bunga</th><th class="money">Saldo Bunga</th></tr></thead><tbody></tbody></table></div><div id="dailyInterestEmpty" class="text-center text-muted py-4" style="display:none">Belum ada data bunga untuk bulan ini.</div></div></div>
</div></section>
@endsection
@push('scripts')
<script>
const dailyInterestUrl='{{ route('dashboard.investor-daily-interest', ['investor' => $investor->id]) }}?bulan={{ $selectedMonth }}';
function dailyRupiah(value,negative=false){return `<span class="rupiah-cell"><span>${negative?'− Rp':'Rp'}</span><span class="rupiah-value">${Number(value||0).toLocaleString('id-ID')}</span></span>`}
$.getJSON(dailyInterestUrl).done(result=>{
    const rows=result.history||[];const body=$('#dailyInterestTable tbody');
    rows.forEach((row,index)=>body.append(`<tr class="${row.saldo_sebelumnya?'table-info font-weight-bold':''}"><td>${index+1}</td><td>${new Date(row.tanggal+'T00:00:00').toLocaleDateString('id-ID')}</td><td>${$('<div>').text(row.deskripsi||'Bunga berjalan').html()}</td><td class="money">${dailyRupiah(row.sisa_pokok)}</td><td class="money">${dailyRupiah(row.bunga_harian)}</td><td class="money">${Number(row.penarikan_bunga)>0?dailyRupiah(row.penarikan_bunga,true):'-'}</td><td class="money font-weight-bold">${dailyRupiah(row.saldo_bunga)}</td></tr>`));
    $('#openingBalance').text('Rp '+Number(result.saldo_awal_bulan||0).toLocaleString('id-ID'));
    $('#closingBalance').text('Rp '+Number(result.saldo_akhir_bulan||0).toLocaleString('id-ID'));
    $('#dailyInterestLoading').hide();if(rows.length)$('#dailyInterestTable').show();else $('#dailyInterestEmpty').show();
}).fail(()=>{$('#dailyInterestLoading').hide();$('#dailyInterestEmpty').text('Rincian bunga gagal dimuat.').show()});
</script>
@endpush
