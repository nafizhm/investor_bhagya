<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#101b2d">
    <title>Masuk Investor | Bhagya Bridging</title>
    <link rel="stylesheet" href="{{ asset('templates/plugins/fontawesome-free/css/all.min.css') }}">
    <style>
        :root { color-scheme: dark; --navy:#101b2d; --navy-light:#192941; --gold:#d6b574; --text:#f4f1e9; --muted:#aeb9c8; }
        * { box-sizing:border-box; }
        body { min-height:100vh; margin:0; display:grid; place-items:center; padding:24px; overflow-x:hidden; color:var(--text); font-family:Inter,"Segoe UI",Arial,sans-serif; background:radial-gradient(ellipse at 50% 8%,#31415a 0,#1b2a40 36%,var(--navy) 78%); }
        body::before,body::after { content:""; position:fixed; z-index:-1; pointer-events:none; }
        body::before { width:540px;height:540px;border:1px solid #d6b57418;border-radius:50%;top:-290px;left:calc(50% - 270px);box-shadow:0 0 0 48px #d6b57408,0 0 0 96px #d6b57405; }
        body::after { inset:0;opacity:.16;background-image:linear-gradient(#ffffff08 1px,transparent 1px),linear-gradient(90deg,#ffffff08 1px,transparent 1px);background-size:64px 64px;mask-image:linear-gradient(to bottom,black,transparent 75%); }
        .login-shell { width:min(100%,430px); }
        .brand { text-align:center;margin:0 0 20px; }
        .brand-logo { display:block;width:min(230px,72vw);height:112px;object-fit:contain;margin:0 auto;filter:drop-shadow(0 8px 18px #0004); }
        .login-card { padding:36px 38px 30px;border:1px solid #ffffff20;border-radius:18px;background:linear-gradient(145deg,#1d2b40f5,#142136f5);box-shadow:0 28px 80px #050a13a6, inset 0 1px #ffffff0c; }
        .eyebrow { margin:0 0 9px;color:var(--gold);font-size:10px;font-weight:700;letter-spacing:.22em;text-align:center;text-transform:uppercase; }
        h1 { margin:0;text-align:center;color:#fff;font-size:25px;font-weight:600;letter-spacing:-.03em; }
        .intro { margin:0 0 27px;color:var(--muted);font-size:13px;line-height:1.6;text-align:center; }
        .field { margin:0 0 18px; }
        .field label { display:block;margin:0 0 8px;color:#d6deea;font-size:12px;font-weight:600; }
        .input-wrap { height:49px;display:flex;align-items:center;border:1px solid #ffffff24;border-radius:9px;background:#0d1727a8;transition:border-color .2s,box-shadow .2s; }
        .input-wrap:focus-within { border-color:var(--gold);box-shadow:0 0 0 3px #d6b5741e; }
        .input-icon { width:44px;flex:0 0 44px;text-align:center;color:#9eacbd;font-size:14px; }
        .input-wrap input { width:100%;height:100%;border:0;outline:0;background:transparent;color:#fff;font-size:14px; }
        .input-wrap input::placeholder { color:#8492a5; }
        .input-wrap select { color:#fff; }
        .input-wrap select option { background:#fff;color:#192941; }
        .input-wrap select option:checked { background:#d6b574;color:#192941; }
        .field-error { margin:7px 0 0;color:#ff9a9a;font-size:12px; }
        .options { display:flex;align-items:center;justify-content:flex-end;margin:2px 0 22px;color:var(--muted);font-size:12px; }
        .submit { width:100%;height:49px;border:1px solid #e4c889;border-radius:9px;background:linear-gradient(110deg,#c6a35f,#e4cc96);color:#182335;font-size:12px;font-weight:800;letter-spacing:.14em;text-transform:uppercase;cursor:pointer;transition:filter .2s,transform .2s; }
        .submit:hover { filter:brightness(1.08);transform:translateY(-1px); }
        .submit i { margin-left:7px; }
        .copyright { margin:19px 0 0;color:#8290a3;font-size:10px;letter-spacing:.06em;text-align:center; }
        @media(max-width:480px) { body{padding:20px}.login-card{padding:30px 24px 25px}.brand{margin-bottom:20px}h1{font-size:23px} }
    </style>
</head>
<body>
    <main class="login-shell">
        <header class="brand">
            <img class="brand-logo" src="{{ asset('images/bhagya-group-logo.png') }}" alt="Bhagya Group">
        </header>
        <section class="login-card" aria-labelledby="login-title">
            <p class="eyebrow">Investor Access</p>
            <h1 id="login-title">Selamat Datang</h1>
            <p class="intro">Masuk ke portal informasi dan pengelolaan investasi Anda.</p>
            <form method="POST" action="{{ route('login.post') }}">
                @csrf
                <div class="field">
                    <label for="username">Username</label>
                    <div class="input-wrap"><span class="input-icon"><i class="far fa-user" aria-hidden="true"></i></span><input id="username" name="username" value="{{ old('username') }}" placeholder="Masukkan username" autocomplete="username" required autofocus></div>
                    @error('username')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <div class="input-wrap"><span class="input-icon"><i class="fas fa-lock" aria-hidden="true"></i></span><input id="password" type="password" name="password" placeholder="Masukkan password" autocomplete="current-password" required></div>
                </div>
                <div class="field">
                    <label for="project_id">Proyek</label>
                    <div class="input-wrap"><span class="input-icon"><i class="fas fa-map-marker-alt" aria-hidden="true"></i></span><select id="project_id" name="project_id" required style="width:100%;height:100%;border:0;outline:0;background:transparent;color:#fff;font-size:14px;padding-right:12px"><option value="">Pilih proyek</option>@foreach($projects as $project)<option value="{{ $project->id }}" @selected(old('project_id') == $project->id)>{{ $project->nama_proyek }}{{ $project->lokasi ? ' — '.$project->lokasi : '' }}</option>@endforeach</select></div>
                    @error('project_id')<p class="field-error">{{ $message }}</p>@enderror
                    @if($projects->isEmpty())<p class="field-error">Belum ada proyek aktif. Hubungi administrator.</p>@endif
                </div>
                <button class="submit" type="submit">Masuk ke Portal <i class="fas fa-arrow-right" aria-hidden="true"></i></button>
            </form>
        </section>
        <p class="copyright"><a href="{{ route('investor-portal.login') }}" style="color:#d6b574;text-decoration:none">Login Pemodal</a><br><br>&copy; {{ date('Y') }} Bhagya Bridging. Hak cipta dilindungi.</p>
    </main>
</body>
</html>
