<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}"><title>@yield('title', 'Bhagya Bridging')</title>
    <link rel="stylesheet" href="{{ asset('templates/plugins/fontawesome-free/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('templates/dist/css/adminlte.min.css') }}">
    <link rel="stylesheet" href="{{ asset('templates/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <style>
      .main-header.navbar{background:#0e78a8}.brand-link{background:#095b80}.main-sidebar{background:#163e52}
      .nav-sidebar .nav-link.active{background:#0e78a8}.content-wrapper{background:#f4f6f9}
      #usersTable th:first-child,#usersTable td:first-child{width:48px!important;max-width:48px;text-align:center;white-space:nowrap}
      #projectsTable th:first-child,#projectsTable td:first-child{width:48px!important;max-width:48px;text-align:center;white-space:nowrap}
      #investorsTable th:first-child,#investorsTable td:first-child{width:48px!important;max-width:48px;text-align:center;white-space:nowrap}
      #investorsTable td:nth-child(4){min-width:220px}
      #receiptsTable th:first-child,#receiptsTable td:first-child{width:48px!important;max-width:48px;text-align:center;white-space:nowrap}
      #withdrawalsTable th:first-child,#withdrawalsTable td:first-child{width:48px!important;max-width:48px;text-align:center;white-space:nowrap}
      .save-spinner{display:none}.btn.is-saving .save-spinner{display:inline-block}.btn.is-saving .save-label{display:none}
    </style>@stack('styles')
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
  <nav class="main-header navbar navbar-expand navbar-light">
    <ul class="navbar-nav"><li class="nav-item"><a class="nav-link text-white" data-widget="pushmenu" href="#"><i class="fas fa-bars"></i></a></li></ul>
    <ul class="navbar-nav ml-auto align-items-center"><li class="nav-item mr-2"><form method="POST" action="{{ route('project.switch') }}" class="form-inline">@csrf<select name="project_id" class="form-control form-control-sm mr-1" aria-label="Pilih proyek" onchange="this.form.submit()">@foreach($availableProjects as $project)<option value="{{ $project->id }}" @selected((int) $activeProject?->id === (int) $project->id)>{{ $project->nama_proyek }}{{ $project->lokasi ? ' — '.$project->lokasi : '' }}</option>@endforeach</select><noscript><button class="btn btn-sm btn-light" type="submit">Pilih</button></noscript></form></li><li class="nav-item dropdown"><a class="nav-link dropdown-toggle text-white" data-toggle="dropdown" href="#"><i class="fas fa-user-circle mr-1"></i>{{ auth()->user()->username }}</a><div class="dropdown-menu dropdown-menu-right"><button class="dropdown-item" type="button" onclick="confirmLogout()"><i class="fas fa-sign-out-alt mr-2"></i>Keluar</button></div></li></ul>
  </nav>
  <aside class="main-sidebar sidebar-dark-primary elevation-4">
    <a href="{{ route('dashboard') }}" class="brand-link text-center"><span class="brand-text font-weight-light"><b>BHAGYA</b> BRIDGING</span></a>
    <div class="sidebar"><nav class="mt-2"><ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu">
      <li class="nav-item"><a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard')?'active':'' }}"><i class="nav-icon fas fa-tachometer-alt"></i><p>Dashboard</p></a></li>
      <li class="nav-item"><a href="{{ route('receipts.page') }}" class="nav-link {{ request()->routeIs('receipts.*')?'active':'' }}"><i class="nav-icon fas fa-hand-holding-usd"></i><p>Penerimaan</p></a></li>
      <li class="nav-item"><a href="{{ route('withdrawals.page') }}" class="nav-link {{ request()->routeIs('withdrawals.*')?'active':'' }}"><i class="nav-icon fas fa-money-bill-wave"></i><p>Penarikan</p></a></li>
      <li class="nav-item"><a href="{{ route('interest-recap.page') }}" class="nav-link {{ request()->routeIs('interest-recap.*')?'active':'' }}"><i class="nav-icon fas fa-calendar-check"></i><p>Rekap Bunga</p></a></li>
      <li class="nav-item {{ request()->routeIs('projects.*','investors.*')?'menu-open':'' }}"><a href="#" class="nav-link {{ request()->routeIs('projects.*','investors.*')?'active':'' }}"><i class="nav-icon fas fa-database"></i><p>Master Data<i class="right fas fa-angle-left"></i></p></a>
        <ul class="nav nav-treeview">
          <li class="nav-item"><a href="{{ route('projects.page') }}" class="nav-link {{ request()->routeIs('projects.*')?'active':'' }}"><i class="far fa-circle nav-icon"></i><p>Proyek</p></a></li>
          <li class="nav-item"><a href="{{ route('investors.page') }}" class="nav-link {{ request()->routeIs('investors.*')?'active':'' }}"><i class="far fa-circle nav-icon"></i><p>Pemodal</p></a></li>
        </ul>
      </li>
      <li class="nav-item {{ request()->routeIs('users.*')?'menu-open':'' }}"><a href="#" class="nav-link {{ request()->routeIs('users.*')?'active':'' }}"><i class="nav-icon fas fa-cog"></i><p>Pengaturan<i class="right fas fa-angle-left"></i></p></a>
        <ul class="nav nav-treeview"><li class="nav-item"><a href="{{ route('users.page') }}" class="nav-link {{ request()->routeIs('users.*')?'active':'' }}"><i class="far fa-circle nav-icon"></i><p>Pengguna</p></a></li></ul>
      </li>
    </ul></nav></div>
  </aside>
  <div class="content-wrapper">@yield('content')</div>
  <footer class="main-footer"><strong>Bhagya Bridging</strong></footer>
</div>
<script src="{{ asset('templates/plugins/jquery/jquery.min.js') }}"></script>
<script src="{{ asset('templates/plugins/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('templates/dist/js/adminlte.min.js') }}"></script>
<script src="{{ asset('templates/plugins/datatables/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('templates/plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
<script>$.ajaxSetup({headers:{'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content}});</script>
<form id="logout-form" method="POST" action="{{ route('logout') }}" class="d-none">@csrf</form>
<script>function confirmLogout(){if(window.confirm('Apakah Anda yakin ingin keluar?'))document.getElementById('logout-form').submit();}</script>
@stack('scripts')
</body></html>
