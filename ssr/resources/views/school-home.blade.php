<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $school->name }} official school portal powered by eRPH Pro">
    <title>{{ $school->name }} · Official School Portal</title>
    <link rel="stylesheet" href="{{ asset('css/erph-design-system.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    @php
        $theme = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($school->theme_color ?? '')) ? $school->theme_color : '#0f766e';
        $schoolCode = strtoupper((string) ($school->school_code ?: $school->subdomain));
        $ppdLabel = $school->ppd_state ?: trim(implode(', ', array_filter([$school->ppd, $school->state]))) ?: 'Kementerian Pendidikan Malaysia';
        $motto = $school->motto ?: 'Ilmu · Disiplin · Berbakti';
        $principal = $school->principal_name ?: 'Guru Besar / Pengetua';
        $welcome = $school->welcome_message ?: 'Welcome to our official digital school portal. Teachers, school leaders, and administrators collaborate here for weekly RPH planning, curriculum alignment, and student progress.';
        $vision = $school->vision ?: 'Pendidikan Berkualiti Insan Terdidik Negara Sejahtera.';
        $mission = $school->mission ?: 'Melestarikan sistem pendidikan yang berkualiti untuk membangunkan potensi individu bagi memenuhi aspirasi negara.';
        $hours = $school->school_hours ?: 'Sesi Pagi: 7:30 PG – 1:00 PTG (Isnin – Jumaat)';
        $isDemo = $school->subdomain === 'demo' || (bool) $school->is_demo;
    @endphp
    <style>
        :root { --ink:#0f172a; --muted:#475569; --brand:{{ $theme }}; --line:#e2e8f0; --canvas:#f8fafc; --surface:#fff; }
        * { box-sizing:border-box; }
        body { margin:0; background:var(--canvas); color:var(--ink); font:15.5px/1.6 "DM Sans",system-ui,sans-serif; }
        a { color:inherit; text-decoration:none; }
        .top-strip { background:var(--ink); color:#cbd5e1; font-size:12px; padding:7px 24px; }
        .top-strip-inner { max-width:1200px; margin:0 auto; display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap; }
        .nav { background:#fff; border-bottom:1px solid var(--line); }
        .nav-inner { max-width:1200px; margin:0 auto; padding:14px 24px; display:flex; align-items:center; justify-content:space-between; gap:18px; flex-wrap:wrap; }
        .crest { display:flex; align-items:center; gap:14px; }
        .crest-badge { width:46px; height:46px; border-radius:12px; background:var(--brand); color:#fff; display:grid; place-items:center; font:800 18px Manrope,sans-serif; box-shadow:0 8px 20px rgba(15,23,42,.12); }
        .crest strong { display:block; font:800 18px/1.2 Manrope,sans-serif; letter-spacing:-.02em; }
        .crest small { display:block; color:var(--muted); font-size:12px; }
        .nav-links { display:flex; align-items:center; gap:18px; flex-wrap:wrap; font-size:14px; font-weight:600; color:var(--muted); }
        .nav-links a:hover { color:var(--brand); }
        .btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; min-height:42px; padding:0 18px; border-radius:10px; border:1px solid transparent; font:700 14px/1 inherit; cursor:pointer; }
        .btn-primary { background:var(--brand); color:#fff; }
        .btn-outline { background:#fff; color:var(--ink); border-color:#cbd5e1; }
        .hero { background:linear-gradient(155deg,#fff 0%,#f0fdfa 100%); border-bottom:1px solid var(--line); }
        .hero-inner { max-width:1200px; margin:0 auto; padding:56px 24px 64px; display:grid; grid-template-columns:1.15fr .85fr; gap:44px; align-items:center; }
        .code-pill { display:inline-flex; align-items:center; gap:8px; padding:5px 12px; border-radius:999px; background:#fff; border:1px solid var(--line); color:var(--brand); font-size:12px; font-weight:800; letter-spacing:.06em; text-transform:uppercase; }
        h1 { margin:14px 0 12px; font:800 clamp(32px,4.4vw,54px)/1.08 Manrope,sans-serif; letter-spacing:-.04em; }
        .motto { font-size:16px; font-weight:700; color:var(--brand); margin:0 0 14px; }
        .lead { margin:0; color:var(--muted); font-size:16px; max-width:560px; }
        .actions { display:flex; flex-wrap:wrap; gap:12px; margin-top:26px; }
        .principal-card { background:#fff; border:1px solid var(--line); border-radius:18px; padding:26px; box-shadow:0 18px 42px rgba(15,23,42,.06); }
        .principal-card .label { font-size:11px; font-weight:800; letter-spacing:.1em; text-transform:uppercase; color:var(--brand); }
        .principal-card h2 { margin:8px 0 10px; font:800 20px Manrope,sans-serif; }
        .principal-card p { margin:0 0 16px; color:var(--muted); font-size:14.5px; }
        .principal-meta { padding-top:14px; border-top:1px solid var(--line); font-size:13px; color:var(--muted); display:flex; justify-content:space-between; gap:10px; flex-wrap:wrap; }
        .section { max-width:1200px; margin:0 auto; padding:52px 24px; }
        .grid-3 { display:grid; grid-template-columns:repeat(3,1fr); gap:18px; }
        .card { background:#fff; border:1px solid var(--line); border-radius:16px; padding:24px; }
        .card h3 { margin:8px 0 8px; font:800 18px Manrope,sans-serif; }
        .card p { margin:0; color:var(--muted); font-size:14px; }
        .card .tag { font-size:11px; font-weight:800; letter-spacing:.09em; text-transform:uppercase; color:var(--brand); }
        .footer { background:#fff; border-top:1px solid var(--line); padding:24px; color:var(--muted); font-size:13px; }
        .footer-inner { max-width:1200px; margin:0 auto; display:flex; justify-content:space-between; gap:16px; flex-wrap:wrap; }
        @media(max-width:860px){ .hero-inner,.grid-3 { grid-template-columns:1fr; } }
    </style>
</head>
<body>
<div class="top-strip">
    <div class="top-strip-inner">
        <span>Kod Sekolah: <strong>{{ $schoolCode }}</strong> · {{ $ppdLabel }}</span>
        <span>{{ $hours }}</span>
    </div>
</div>

<header class="nav">
    <div class="nav-inner">
        <a class="crest" href="{{ url('/') }}">
            <span class="crest-badge">{{ strtoupper(substr($school->name, 0, 1)) }}</span>
            <span>
                <strong>{{ $school->name }}</strong>
                <small>{{ $school->school_type ? $school->school_type.' · ' : '' }}School workspace &amp; Official Portal</small>
            </span>
        </a>
        <nav class="nav-links">
            <a href="#vision">Visi &amp; Misi</a>
            <a href="#portal">Portal Guru</a>
            <a class="btn btn-primary" href="{{ route('login') }}">Staff Portal Sign In</a>
        </nav>
    </div>
</header>

<main>
    <section class="hero">
        <div class="hero-inner">
            <div>
                <span class="code-pill">{{ $schoolCode }} · {{ $school->school_type ?? 'Official Portal' }}</span>
                <h1>{{ $school->name }}</h1>
                <p class="motto">“{{ $motto }}”</p>
                <p class="lead">Official school website and digital teaching workspace—connecting teachers, school leaders, and administrators in one calm, secure portal.</p>
                <div class="actions">
                    @if($isDemo)
                        <form method="post" action="{{ route('school.demo.enter') }}" style="display:inline">
                            @csrf
                            <input type="hidden" name="role" value="school_admin">
                            <button class="btn btn-primary" type="submit">Enter Ghost Demo Workspace &rarr;</button>
                        </form>
                        <form method="post" action="{{ route('school.demo.enter') }}" style="display:inline">
                            @csrf
                            <input type="hidden" name="role" value="teacher">
                            <button class="btn btn-outline" type="submit">Try as Teacher</button>
                        </form>
                    @else
                        <a class="btn btn-primary" href="{{ route('login') }}">Staff Sign In (Google Workspace / DELIMa)</a>
                    @endif
                </div>
            </div>

            <aside class="principal-card">
                <span class="label">Perutusan / Principal's Welcome</span>
                <h2>{{ $principal }}</h2>
                <p>{{ $welcome }}</p>
                <div class="principal-meta">
                    <span><strong>{{ $school->name }}</strong></span>
                    <span>{{ $ppdLabel }}</span>
                </div>
            </aside>
        </div>
    </section>

    <section class="section" id="vision">
        <div class="grid-3">
            <article class="card">
                <span class="tag">Visi Sekolah</span>
                <h3>Vision</h3>
                <p>{{ $vision }}</p>
            </article>
            <article class="card">
                <span class="tag">Misi Sekolah</span>
                <h3>Mission</h3>
                <p>{{ $mission }}</p>
            </article>
            <article class="card" id="portal">
                <span class="tag">Waktu Persekolahan &amp; Portal</span>
                <h3>School Hours &amp; Staff Access</h3>
                <p>{{ $hours }}. Teachers and school leaders can sign in with their school Google Workspace / DELIMa account to access RPH, timetables, and reports.</p>
            </article>
        </div>
    </section>
</main>

<footer class="footer">
    <div class="footer-inner">
        <span>© {{ date('Y') }} {{ $school->name }} ({{ $schoolCode }})</span>
        <span>Powered by <a href="{{ route('public.home') }}" style="color:var(--brand);font-weight:700">eRPH Pro</a> · School workspace</span>
    </div>
</footer>

@guest
<aside id="login-invite" class="login-invite" hidden role="dialog" aria-modal="false" aria-labelledby="login-invite-title"><button type="button" class="login-invite-close" aria-label="Dismiss">×</button><span class="eyebrow">{{ $school->name }} workspace</span><h2 id="login-invite-title">Join your school workspace.</h2><p>Use your authorised Google Workspace account to continue.</p><a class="btn btn-primary" href="{{ route('auth.google.redirect') }}">Continue with Google</a></aside>
<style>.login-invite{position:fixed;right:22px;bottom:22px;z-index:20;width:min(360px,calc(100vw - 44px));padding:22px;border:1px solid var(--line);border-radius:18px;background:#fff;box-shadow:0 20px 55px #17203322}.login-invite[hidden]{display:none}.login-invite h2{margin:10px 0 6px;font-size:22px}.login-invite p{margin:0;color:var(--muted);font-size:14px}.login-invite .btn{margin-top:16px}.login-invite-close{position:absolute;right:12px;top:8px;border:0;background:none;color:var(--muted);font-size:25px;cursor:pointer}</style>
<script>(()=>{const k='erphpro.login-invite.dismissed';const e=document.getElementById('login-invite');if(!e||sessionStorage.getItem(k))return;e.hidden=false;e.querySelector('button').addEventListener('click',()=>{sessionStorage.setItem(k,'1');e.hidden=true})})();</script>
@endguest
</body>
</html>
