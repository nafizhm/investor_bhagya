@extends('layouts.app')
@section('title','Proyek | Bhagya Bridging')
@section('content')
<div class="content-header"><div class="container-fluid"><div class="row align-items-center"><div class="col-sm-6"><h1 class="m-0">Data Proyek</h1></div><div class="col-sm-6 text-sm-right mt-2 mt-sm-0"><button class="btn btn-primary" id="addProject"><i class="fas fa-plus mr-1"></i>Tambah Proyek</button></div></div></div></div>
<section class="content"><div class="container-fluid"><div class="card"><div class="card-body"><table id="projectsTable" class="table table-bordered table-striped"><thead><tr><th>No</th><th>Nama Proyek</th><th>Nama Perusahaan</th><th>Lokasi</th><th>Status</th><th>Aksi</th></tr></thead></table></div></div></div></section>
<div class="modal fade" id="projectModal" tabindex="-1"><div class="modal-dialog"><form id="projectForm" class="modal-content"><div class="modal-header"><h5 class="modal-title">Tambah Proyek</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div><div class="modal-body">
    <div class="form-group"><label>Nama Proyek</label><input name="nama_proyek" class="form-control" required maxlength="255"></div>
    <div class="form-group"><label>Nama Perusahaan</label><input name="nama_perusahaan" class="form-control" maxlength="255"></div>
    <div class="form-group"><label>Lokasi</label><textarea name="lokasi" class="form-control" rows="3" required maxlength="500"></textarea></div>
    <div class="form-group"><label>Status</label><select name="status" class="form-control" required><option value="aktif">Aktif</option><option value="non_aktif">Non Aktif</option></select></div>
    <div class="text-danger small" id="projectFormError"></div>
</div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary" id="saveProject"><span class="spinner-border spinner-border-sm save-spinner mr-1" role="status"></span><span class="save-label">Simpan</span></button></div></form></div></div>
@endsection
@push('scripts')<script>
let editingProjectId=null;
const projectsTable=$('#projectsTable').DataTable({
    ajax:{url:'{{ route('projects.index') }}',dataSrc:''},
    columns:[
        {data:null,orderable:false,searchable:false,width:'48px',render:(d,t,r,m)=>m.row+1+m.settings._iDisplayStart},
        {data:'nama_proyek'},
        {data:'nama_perusahaan',defaultContent:'-'},
        {data:'lokasi'},
        {data:'status',render:s=>s==='aktif'?'<span class="badge badge-success">Aktif</span>':'<span class="badge badge-secondary">Non Aktif</span>'},
        {data:null,orderable:false,searchable:false,render:p=>`<button class="btn btn-sm btn-warning edit-project" data-id="${p.id}" title="Edit"><i class="fas fa-edit"></i></button> <button class="btn btn-sm btn-danger delete-project" data-id="${p.id}" title="Hapus"><i class="fas fa-trash"></i></button>`}
    ],responsive:true,autoWidth:false,language:{emptyTable:'Belum ada data proyek',search:'Cari:',lengthMenu:'Tampilkan _MENU_ data',info:'Menampilkan _START_–_END_ dari _TOTAL_ data',infoEmpty:'Tidak ada data',paginate:{previous:'Sebelumnya',next:'Berikutnya'}}
});
const projectForm=document.getElementById('projectForm');
function openProjectModal(project=null){editingProjectId=project?.id||null;projectForm.reset();$('#projectFormError').text('');$('#projectModal .modal-title').text(editingProjectId?'Edit Proyek':'Tambah Proyek');if(project){projectForm.elements.nama_proyek.value=project.nama_proyek;projectForm.elements.nama_perusahaan.value=project.nama_perusahaan||'';projectForm.elements.lokasi.value=project.lokasi;projectForm.elements.status.value=project.status}$('#projectModal').modal('show')}
$('#addProject').on('click',()=>openProjectModal());
$('#projectsTable').on('click','.edit-project',function(){let row=projectsTable.row($(this).closest('tr'));if(!row.data())row=projectsTable.row($(this).closest('tr').prev());openProjectModal(row.data())});
$('#projectsTable').on('click','.delete-project',function(){const id=$(this).data('id');if(confirm('Hapus proyek ini?'))$.ajax({url:`/api/proyek/${id}`,method:'DELETE'}).done(()=>projectsTable.ajax.reload(null,false)).fail(x=>alert(x.responseJSON?.message||'Gagal menghapus proyek.'))});
projectForm.addEventListener('submit',function(e){e.preventDefault();const btn=$('#saveProject').addClass('is-saving').prop('disabled',true);$('#projectFormError').text('');$.ajax({url:editingProjectId?`/api/proyek/${editingProjectId}`:'{{ route('projects.store') }}',method:editingProjectId?'PUT':'POST',data:$(projectForm).serialize()}).done(()=>{$('#projectModal').modal('hide');projectsTable.ajax.reload(null,false)}).fail(x=>$('#projectFormError').text(Object.values(x.responseJSON?.errors||{error:[x.responseJSON?.message||'Gagal menyimpan data.']}).flat().join(' '))).always(()=>btn.removeClass('is-saving').prop('disabled',false))});
</script>@endpush
