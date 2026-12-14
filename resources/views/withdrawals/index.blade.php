@extends('layouts.app')
@section('title','Penarikan | Bhagya Bridging')
@section('content')
<div class="content-header"><div class="container-fluid"><div class="row align-items-center"><div class="col-sm-6"><h1 class="m-0">Data Penarikan</h1></div><div class="col-sm-6 text-sm-right mt-2 mt-sm-0"><button class="btn btn-primary" id="addWithdrawal"><i class="fas fa-plus mr-1"></i>Tambah Penarikan</button></div></div></div></div>
<section class="content"><div class="container-fluid"><div class="card"><div class="card-body"><table id="withdrawalsTable" class="table table-bordered table-striped"><thead><tr><th>No</th><th>Tanggal</th><th>Nama</th><th>Kode</th><th>Jenis Pemodal</th><th>Penarikan</th><th>Nominal</th><th>Keterangan</th><th>Aksi</th></tr></thead></table></div></div></div></section>
<div class="modal fade" id="withdrawalModal" tabindex="-1"><div class="modal-dialog modal-lg"><form id="withdrawalForm" class="modal-content"><div class="modal-header"><h5 class="modal-title">Tambah Penarikan</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div><div class="modal-body">
    <div class="form-group row align-items-center"><label class="col-md-4 col-form-label">Tanggal Penarikan</label><div class="col-md-8"><input name="tanggal_penarikan" type="date" class="form-control" required></div></div>
    <div class="form-group row align-items-center"><label class="col-md-4 col-form-label">Nama</label><div class="col-md-8"><select id="withdrawalParticipant" class="form-control" required><option value="">Pilih Pemodal / Investor</option></select></div></div>
    <div class="form-group row align-items-center" id="withdrawalCodeGroup" style="display:none"><label class="col-md-4 col-form-label">Kode Investor</label><div class="col-md-8"><select name="kode" id="withdrawalCode" class="form-control"><option value="">Pilih kode</option></select></div></div>
    <input name="investor_id" id="withdrawalInvestorId" type="hidden"><input name="jenis_transaksi" id="withdrawalKind" type="hidden">
    <div class="form-group row align-items-center"><label class="col-md-4 col-form-label">Jenis Pemodal</label><div class="col-md-8"><input id="withdrawalKindLabel" class="form-control" disabled></div></div>
    <div class="form-group row align-items-center"><label class="col-md-4 col-form-label">Jenis Penarikan</label><div class="col-md-8"><select name="jenis_penarikan" id="withdrawalType" class="form-control" required><option value="pokok">Pokok</option><option value="bunga">Bunga</option></select><small id="availableHint" class="form-text text-muted"></small></div></div>
    <div class="form-group row align-items-center"><label class="col-md-4 col-form-label">Nominal</label><div class="col-md-8"><div class="input-group"><div class="input-group-prepend"><span class="input-group-text">Rp</span></div><input name="nominal_uang" type="text" class="form-control numeric-separator" inputmode="numeric" autocomplete="off" required></div></div></div>
    <div class="form-group row"><label class="col-md-4 col-form-label">Keterangan</label><div class="col-md-8"><textarea name="keterangan" class="form-control" rows="3" maxlength="5000"></textarea></div></div>
    <div class="row"><div class="col-md-8 offset-md-4 text-danger small" id="withdrawalFormError"></div></div>
</div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary" id="saveWithdrawal"><span class="spinner-border spinner-border-sm save-spinner mr-1" role="status"></span><span class="save-label">Simpan</span></button></div></form></div></div>
@endsection
@push('scripts')<script>
let editingWithdrawalId=null;let withdrawalParticipants=[];
const participantSelect=$('#withdrawalParticipant');
function money(value){return 'Rp '+Number(value||0).toLocaleString('id-ID')}
function participantKey(id,kind){return `${id}:${kind}`}
function loadParticipants(selectedId=null,selectedKind=null,editingRow=null,selectedCode=null){
    return $.getJSON('{{ route('withdrawals.participants') }}').done(rows=>{
        withdrawalParticipants=rows;
        if(editingRow){
            const person=rows.find(p=>participantKey(p.investor_id,p.jenis_transaksi)===participantKey(editingRow.investor_id,editingRow.jenis_transaksi));
            if(person){
                if(editingRow.jenis_penarikan==='pokok')person.pokok_tersedia=Number(person.pokok_tersedia)+Number(editingRow.nominal_uang);
                else person.bunga_tersedia=Number(person.bunga_tersedia)+Number(editingRow.nominal_uang);
                if(editingRow.kode){
                    let code=person.codes.find(c=>c.kode===editingRow.kode);
                    if(!code){code={kode:editingRow.kode,pokok_tersedia:0,bunga_tersedia:0};person.codes.push(code)}
                    if(editingRow.jenis_penarikan==='pokok')code.pokok_tersedia=Number(code.pokok_tersedia)+Number(editingRow.nominal_uang);
                    else code.bunga_tersedia=Number(code.bunga_tersedia)+Number(editingRow.nominal_uang);
                }
            }
        }
        participantSelect.empty().append('<option value="">Pilih Pemodal / Investor</option>');
        rows.forEach(person=>participantSelect.append(new Option(`${person.nama} (${person.jenis_transaksi==='modal'?'Modal':'Investor'})`,participantKey(person.investor_id,person.jenis_transaksi))));
        if(selectedId&&selectedKind)participantSelect.val(participantKey(selectedId,selectedKind));
        $('#saveWithdrawal').prop('disabled',rows.length===0);
        updateAvailable(selectedCode);
    });
}
function updateAvailable(selectedCode=null){const person=withdrawalParticipants.find(p=>participantKey(p.investor_id,p.jenis_transaksi)===participantSelect.val());$('#withdrawalInvestorId').val(person?.investor_id||'');$('#withdrawalKind').val(person?.jenis_transaksi||'');$('#withdrawalKindLabel').val(person?(person.jenis_transaksi==='modal'?'Modal':'Investor'):'');const isInvestor=person?.jenis_transaksi==='investor';$('#withdrawalCodeGroup').toggle(isInvestor);const codeSelect=$('#withdrawalCode');if(isInvestor){const current=selectedCode||codeSelect.val();codeSelect.empty().append('<option value="">Pilih kode investor</option>');(person.codes||[]).forEach(code=>codeSelect.append(new Option(`${code.kode} — Pokok ${money(code.pokok_tersedia)}; Bunga ${money(code.bunga_tersedia)}`,code.kode)));if(current)codeSelect.val(current);codeSelect.prop('required',true)}else{codeSelect.empty().append('<option value="">Pilih kode</option>').prop('required',false)}const selectedInvestorCode=isInvestor?(person.codes||[]).find(c=>c.kode===codeSelect.val()):null;$('#withdrawalCode').attr('data-selected',selectedInvestorCode?.kode||'');const interestOption=$('#withdrawalType option[value="bunga"]');interestOption.prop('disabled',!selectedInvestorCode||Number(selectedInvestorCode.bunga_tersedia)<=0);if(interestOption.prop('disabled')&&$('#withdrawalType').val()==='bunga')$('#withdrawalType').val('pokok');const balance=selectedInvestorCode||person;const available=balance?($('#withdrawalType').val()==='pokok'?balance.pokok_tersedia:balance.bunga_tersedia):0;$('#availableHint').text(person?(isInvestor&&!selectedInvestorCode?'Pilih kode untuk melihat saldo tersedia.':`Saldo tersedia: ${money(available)}`):'Pilih pemodal atau investor terlebih dahulu.')}
participantSelect.on('change',()=>updateAvailable());$('#withdrawalCode').on('change',()=>updateAvailable());$('#withdrawalType').on('change',()=>updateAvailable());
const withdrawalsTable=$('#withdrawalsTable').DataTable({ajax:{url:'{{ route('withdrawals.index') }}',dataSrc:''},order:[[1,'desc']],columns:[
    {data:null,orderable:false,searchable:false,width:'48px',render:(d,t,r,m)=>m.row+1+m.settings._iDisplayStart},
    {data:'tanggal_penarikan',render:d=>new Date(d+'T00:00:00').toLocaleDateString('id-ID')},
    {data:'nama'},
    {data:'kode',defaultContent:'-',render:k=>k||'-'},
    {data:'jenis_transaksi',render:k=>k==='modal'?'<span class="badge badge-info">Modal</span>':'<span class="badge badge-warning">Investor</span>'},
    {data:'jenis_penarikan',render:k=>k==='pokok'?'<span class="badge badge-primary">Pokok</span>':'<span class="badge badge-success">Bunga</span>'},
    {data:'nominal_uang',className:'text-right',render:n=>money(n)},
    {data:'keterangan',defaultContent:'-'},
    {data:null,orderable:false,searchable:false,render:w=>`<button class="btn btn-sm btn-warning edit-withdrawal" data-id="${w.id}" title="Edit"><i class="fas fa-edit"></i></button> <button class="btn btn-sm btn-danger delete-withdrawal" data-id="${w.id}" title="Hapus"><i class="fas fa-trash"></i></button> <a class="btn btn-sm btn-info" href="/penarikan/${w.id}/kwitansi" target="_blank" rel="noopener" title="Cetak kwitansi"><i class="fas fa-print"></i></a>`}
],responsive:true,autoWidth:false,language:{emptyTable:'Belum ada data penarikan',search:'Cari:',lengthMenu:'Tampilkan _MENU_ data',info:'Menampilkan _START_–_END_ dari _TOTAL_ data',infoEmpty:'Tidak ada data',paginate:{previous:'Sebelumnya',next:'Berikutnya'}}});
const withdrawalForm=document.getElementById('withdrawalForm');
function openWithdrawalModal(row=null){editingWithdrawalId=row?.id||null;withdrawalForm.reset();$('#withdrawalFormError').text('');$('#withdrawalModal .modal-title').text(editingWithdrawalId?'Edit Penarikan':'Tambah Penarikan');$('#withdrawalCodeGroup').hide();$('#saveWithdrawal').prop('disabled',true);$('#withdrawalModal').modal('show');loadParticipants(row?.investor_id,row?.jenis_transaksi,row,row?.kode).fail(()=>$('#withdrawalFormError').text('Daftar saldo gagal dimuat.'));if(row){withdrawalForm.elements.tanggal_penarikan.value=row.tanggal_penarikan;withdrawalForm.elements.jenis_penarikan.value=row.jenis_penarikan;withdrawalForm.elements.nominal_uang.value=Number(row.nominal_uang).toLocaleString('id-ID');withdrawalForm.elements.keterangan.value=row.keterangan||''}}
$('#addWithdrawal').on('click',()=>openWithdrawalModal());
$('#withdrawalsTable').on('click','.edit-withdrawal',function(){let row=withdrawalsTable.row($(this).closest('tr'));if(!row.data())row=withdrawalsTable.row($(this).closest('tr').prev());openWithdrawalModal(row.data())});
$('#withdrawalsTable').on('click','.delete-withdrawal',function(){const id=$(this).data('id');if(confirm('Hapus transaksi penarikan ini?'))$.ajax({url:`/api/penarikan/${id}`,method:'DELETE'}).done(()=>withdrawalsTable.ajax.reload(null,false)).fail(x=>alert(x.responseJSON?.message||'Gagal menghapus penarikan.'))});
$('.numeric-separator').on('input',function(){const start=this.selectionStart;const old=this.value;const digits=old.replace(/\D/g,'');this.value=digits?Number(digits).toLocaleString('id-ID'):'';const pos=Math.max(0,start+this.value.length-old.length);this.setSelectionRange(pos,pos)});
withdrawalForm.addEventListener('submit',function(e){e.preventDefault();const btn=$('#saveWithdrawal').addClass('is-saving').prop('disabled',true);$('#withdrawalFormError').text('');const payload=$(withdrawalForm).serializeArray().map(f=>f.name==='nominal_uang'?{...f,value:f.value.replace(/\./g,'')}:f);$.ajax({url:editingWithdrawalId?`/api/penarikan/${editingWithdrawalId}`:'{{ route('withdrawals.store') }}',method:editingWithdrawalId?'PUT':'POST',data:$.param(payload)}).done(()=>{$('#withdrawalModal').modal('hide');withdrawalsTable.ajax.reload(null,false)}).fail(x=>$('#withdrawalFormError').text(Object.values(x.responseJSON?.errors||{error:[x.responseJSON?.message||'Gagal menyimpan penarikan.']}).flat().join(' '))).always(()=>btn.removeClass('is-saving').prop('disabled',withdrawalParticipants.length===0))});
</script>@endpush
