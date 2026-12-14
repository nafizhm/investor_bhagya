@extends('layouts.app')
@section('title', 'Rekap Bunga | Bhagya Bridging')
@section('content')
<div class="content-header"><div class="container-fluid"><h1 class="m-0">Rekap Bunga Investor</h1></div></div>
<section class="content"><div class="container-fluid">
    <div class="card"><div class="card-body table-responsive">
        <table class="table table-bordered table-striped"><thead><tr><th style="width:52px">No</th><th>Bulan</th><th class="text-right">Jumlah Bunga Harus Dibayar</th><th style="width:90px">Detail</th></tr></thead><tbody>
        @forelse($months as $index => $month)
            <tr><td class="text-center">{{ $index + 1 }}</td><td>{{ $month['label'] }}</td><td class="text-right">Rp {{ number_format($month['total'], 0, ',', '.') }}</td><td class="text-center"><button type="button" class="btn btn-sm btn-info show-interest-detail" data-month="{{ $month['value'] }}" data-label="{{ $month['label'] }}" title="Lihat detail"><i class="fas fa-eye"></i></button></td></tr>
        @empty
            <tr><td colspan="4" class="text-center text-muted">Belum ada investasi Investor di proyek ini.</td></tr>
        @endforelse
        </tbody></table>
    </div></div>
</div></section>
<div class="modal fade" id="interestDetailModal" tabindex="-1"><div class="modal-dialog modal-xl"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Detail Bunga</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
    <div class="modal-body"><div id="interestDetailLoading" class="text-center py-4" style="display:none"><span class="spinner-border text-primary"></span></div><div class="table-responsive"><table id="interestDetailsTable" class="table table-bordered table-striped"><thead><tr><th>No</th><th>Tanggal Jatuh Tempo</th><th>Nama Investor</th><th>Kode</th><th>Termin</th><th class="text-right">Pokok</th><th class="text-right">Bunga</th><th class="text-right">Hari</th><th class="text-right">Jumlah Bunga</th></tr></thead><tbody></tbody><tfoot><tr><th colspan="8" class="text-right">Total</th><th class="text-right" id="interestDetailTotal">Rp 0</th></tr></tfoot></table></div><div id="interestDetailsEmpty" class="text-center text-muted py-3" style="display:none">Tidak ada bunga jatuh tempo pada bulan ini.</div></div>
    <div class="modal-footer"><button class="btn btn-secondary" data-dismiss="modal">Tutup</button></div>
</div></div></div>
@endsection
@push('scripts')
<script>
function recapMoney(value){return 'Rp '+Number(value||0).toLocaleString('id-ID',{maximumFractionDigits:0})}
function recapEscape(value){return $('<div>').text(value??'').html()}
$('.show-interest-detail').on('click',function(){const month=$(this).data('month');$('#interestDetailModal .modal-title').text('Detail Bunga — '+$(this).data('label'));$('#interestDetailsTable tbody').empty();$('#interestDetailsTable').hide();$('#interestDetailsEmpty').hide();$('#interestDetailLoading').show();$('#interestDetailModal').modal('show');$.getJSON(`/api/rekap-bunga/${month}`).done(result=>{const body=$('#interestDetailsTable tbody');(result.details||[]).forEach((row,index)=>body.append(`<tr><td>${index+1}</td><td>${new Date(row.tanggal+'T00:00:00').toLocaleDateString('id-ID')}</td><td>${recapEscape(row.nama)}</td><td>${recapEscape(row.kode)}</td><td>Termin ${row.termin}</td><td class="text-right">${recapMoney(row.pokok)}</td><td class="text-right">${Number(row.bunga).toLocaleString('id-ID')}%</td><td class="text-right">${Number(row.hari).toLocaleString('id-ID')}</td><td class="text-right">${recapMoney(row.jumlah)}</td></tr>`));$('#interestDetailTotal').text(recapMoney(result.total));$('#interestDetailLoading').hide();if(body.children().length)$('#interestDetailsTable').show();else $('#interestDetailsEmpty').show()}).fail(()=>{$('#interestDetailLoading').hide();$('#interestDetailsEmpty').text('Detail bunga gagal dimuat.').show()})});
</script>
@endpush
