@extends('layouts.app')
@section('title','Pemodal | Bhagya Bridging')
@section('content')
<div class="content-header"><div class="container-fluid"><div class="row align-items-center"><div class="col-sm-6"><h1 class="m-0">Data Pemodal</h1></div><div class="col-sm-6 text-sm-right mt-2 mt-sm-0"><button class="btn btn-primary" id="addInvestor"><i class="fas fa-plus mr-1"></i>Tambah Pemodal</button></div></div></div></div>
<section class="content"><div class="container-fluid"><div class="card"><div class="card-body"><table id="investorsTable" class="table table-bordered table-striped"><thead><tr><th>No</th><th>Nama</th><th>Jenis</th><th>Kontak &amp; Alamat</th><th>Proyek</th><th>Status</th><th>Aksi</th></tr></thead></table></div></div></div></section>
<div class="modal fade" id="investorModal" tabindex="-1"><div class="modal-dialog modal-lg"><form id="investorForm" class="modal-content"><div class="modal-header"><h5 class="modal-title">Tambah Pemodal</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div><div class="modal-body">
    <div class="form-group row align-items-center"><label class="col-md-4 col-form-label">Nama</label><div class="col-md-8"><input name="nama" class="form-control" required maxlength="255"></div></div>
    <div class="form-group row align-items-center"><label class="col-md-4 col-form-label">Jenis</label><div class="col-md-8"><select name="jenis" class="form-control" required><option value="modal">Modal</option><option value="investor">Investor</option></select></div></div>
    <div class="form-group row align-items-center" id="percentageGroup" style="display:none"><label class="col-md-4 col-form-label">Persentase</label><div class="col-md-8"><div class="input-group"><input name="persentase" type="text" inputmode="decimal" class="form-control percentage-input" placeholder="Contoh: 25"><div class="input-group-append"><span class="input-group-text">%</span></div></div></div></div>
    <div class="form-group row align-items-center"><label class="col-md-4 col-form-label">No. Telp</label><div class="col-md-8"><input name="no_telp" id="investorPhone" type="tel" class="form-control" required maxlength="40" autocomplete="tel"><small class="form-text text-muted">Nomor telepon ini digunakan sebagai username untuk login pemodal.</small></div></div>
    <div class="form-group row align-items-center"><label class="col-md-4 col-form-label">Username</label><div class="col-md-8"><input id="investorUsername" class="form-control" readonly><small class="form-text text-muted">Otomatis mengikuti nomor telepon.</small></div></div>
    <div class="form-group row align-items-center"><label class="col-md-4 col-form-label">Password <small class="text-muted">{{ '(wajib untuk akun baru)' }}</small></label><div class="col-md-8"><input name="password" id="investorPassword" type="password" class="form-control" minlength="8" autocomplete="new-password"><small class="form-text text-muted">Minimal 8 karakter. Saat mengedit, kosongkan jika tidak diubah.</small></div></div>
    <div class="form-group row align-items-center"><label class="col-md-4 col-form-label">Ulangi Password</label><div class="col-md-8"><input name="password_confirmation" id="investorPasswordConfirmation" type="password" class="form-control" minlength="8" autocomplete="new-password"></div></div>
    <div class="form-group row"><label class="col-md-4 col-form-label">Alamat <small class="text-muted">(opsional)</small></label><div class="col-md-8"><textarea name="alamat" class="form-control" rows="3" maxlength="1000"></textarea></div></div>
    <div class="form-group row align-items-center"><label class="col-md-4 col-form-label">Status</label><div class="col-md-8"><select name="status" class="form-control" required><option value="aktif">Aktif</option><option value="non_aktif">Non Aktif</option></select></div></div>
    <div class="text-danger small" id="investorFormError"></div>
</div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary" id="saveInvestor"><span class="spinner-border spinner-border-sm save-spinner mr-1" role="status"></span><span class="save-label">Simpan</span></button></div></form></div></div>
@endsection
@push('scripts')<script>
let editingInvestorId=null;
const investorsTable=$('#investorsTable').DataTable({
    ajax:{url:'{{ route('investors.index') }}',dataSrc:''},
    columns:[
        {data:null,orderable:false,searchable:false,width:'48px',render:(d,t,r,m)=>m.row+1+m.settings._iDisplayStart},
        {data:'nama'},
        {data:'jenis',render:(j,t,i)=>j==='modal'?`<span class="badge badge-info">Modal</span>${i.persentase!==null&&i.persentase!==''?` <span class="badge badge-secondary">${Number(i.persentase)}%</span>`:''}`:'<span class="badge badge-warning">Investor</span>'},
        {data:null,render:i=>{const phone=i.no_telp?`<div><i class="fas fa-phone-alt text-muted mr-1"></i>${$('<div>').text(i.no_telp).html()}</div>`:'';const address=i.alamat?`<div class="text-muted small ${phone?'mt-1':''}">${$('<div>').text(i.alamat).html()}</div>`:'';return phone||address||'<span class="text-muted">-</span>'}},
        {data:'nama_proyek',defaultContent:'-'},
        {data:'status',render:s=>s==='aktif'?'<span class="badge badge-success">Aktif</span>':'<span class="badge badge-secondary">Non Aktif</span>'},
        {data:null,orderable:false,searchable:false,render:i=>`<button class="btn btn-sm btn-warning edit-investor" data-id="${i.id}" title="Edit"><i class="fas fa-edit"></i></button> <button class="btn btn-sm btn-danger delete-investor" data-id="${i.id}" title="Hapus"><i class="fas fa-trash"></i></button>`}
    ],responsive:true,autoWidth:false,language:{emptyTable:'Belum ada data pemodal',search:'Cari:',lengthMenu:'Tampilkan _MENU_ data',info:'Menampilkan _START_–_END_ dari _TOTAL_ data',infoEmpty:'Tidak ada data',paginate:{previous:'Sebelumnya',next:'Berikutnya'}}
});
const investorForm=document.getElementById('investorForm');
$('#investorPhone').on('input',function(){$('#investorUsername').val(this.value.trim())});
function togglePercentage(){const isModal=investorForm.elements.jenis.value==='modal';$('#percentageGroup').toggle(isModal);investorForm.elements.persentase.required=isModal;if(!isModal)investorForm.elements.persentase.value=''}
$(investorForm.elements.jenis).on('change',togglePercentage);
function openInvestorModal(investor=null){
    editingInvestorId=investor?.id||null;investorForm.reset();$('#investorFormError').text('');$('#investorModal .modal-title').text(editingInvestorId?'Edit Pemodal':'Tambah Pemodal');$('#investorPassword,#investorPasswordConfirmation').prop('required',!editingInvestorId);
    $('#saveInvestor').prop('disabled',false);$('#investorModal').modal('show');
    if(investor){investorForm.elements.nama.value=investor.nama;investorForm.elements.jenis.value=investor.jenis;investorForm.elements.persentase.value=investor.persentase??'';investorForm.elements.no_telp.value=investor.no_telp??'';$('#investorUsername').val(investor.username||investor.no_telp||'');investorForm.elements.alamat.value=investor.alamat??'';investorForm.elements.status.value=investor.status}togglePercentage();
}
$('#addInvestor').on('click',()=>openInvestorModal());
$('#investorsTable').on('click','.edit-investor',function(){let row=investorsTable.row($(this).closest('tr'));if(!row.data())row=investorsTable.row($(this).closest('tr').prev());openInvestorModal(row.data())});
$('#investorsTable').on('click','.delete-investor',function(){const id=$(this).data('id');if(confirm('Hapus pemodal ini?'))$.ajax({url:`/api/pemodal/${id}`,method:'DELETE'}).done(()=>investorsTable.ajax.reload(null,false)).fail(x=>alert(x.responseJSON?.message||'Gagal menghapus pemodal.'))});
$('.percentage-input').on('input',function(){let value=this.value.replace(/[^\d.,]/g,'').replace(',', '.');const parts=value.split('.');value=parts.shift()+ (parts.length?'.'+parts.join('').slice(0,2):'');this.value=value});
investorForm.addEventListener('submit',function(e){e.preventDefault();const btn=$('#saveInvestor').addClass('is-saving').prop('disabled',true);$('#investorFormError').text('');$.ajax({url:editingInvestorId?`/api/pemodal/${editingInvestorId}`:'{{ route('investors.store') }}',method:editingInvestorId?'PUT':'POST',data:$(investorForm).serialize()}).done(()=>{$('#investorModal').modal('hide');investorsTable.ajax.reload(null,false)}).fail(x=>$('#investorFormError').text(Object.values(x.responseJSON?.errors||{error:[x.responseJSON?.message||'Gagal menyimpan data.']}).flat().join(' '))).always(()=>btn.removeClass('is-saving').prop('disabled',false))});
</script>@endpush
