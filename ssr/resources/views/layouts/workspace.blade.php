<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Workspace · '.$school->name)</title>
    <link rel="stylesheet" href="{{ asset('css/erph-design-system.css') }}">
    <style>
        :root{--ink:#0f172a;--muted:#64748b;--line:#e2e8f0;--canvas:#f8fafc;--brand:#0f766e;--brand-dark:#115e59;--soft:#f0fdfa;--amber:#a16207}
        *,*::before,*::after{box-sizing:border-box}
        html,body{margin:0;padding:0;width:100%;max-width:100%;overflow-x:hidden;background:var(--canvas);color:var(--ink);font:14.5px/1.55 Inter,ui-sans-serif,system-ui,sans-serif}
        .ws-top{height:64px;padding:0 22px;display:flex;align-items:center;justify-content:space-between;gap:12px;background:#fff;border-bottom:1px solid var(--line)}
        .ws-top-left{display:flex;align-items:center;gap:12px;min-width:0}
        button.ws-toggle{display:inline-grid;place-items:center;width:36px;height:36px;border-radius:9px;border:1px solid var(--line);background:#fff !important;color:var(--ink) !important;cursor:pointer;font-size:16px;flex-shrink:0;padding:0}
        button.ws-toggle:hover{background:var(--soft) !important;border-color:#99f6e4;color:var(--brand-dark) !important}
        .ws-btn,button.ws-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;min-height:38px;padding:0 14px;border-radius:9px;border:1px solid transparent;background:var(--brand) !important;color:#fff !important;text-decoration:none;font:700 13px/1 inherit;cursor:pointer;white-space:nowrap}
        .ws-btn:hover,button.ws-btn:hover{background:var(--brand-dark) !important;color:#fff !important}
        .ws-btn.secondary,button.ws-btn.secondary{background:#fff !important;color:var(--ink) !important;border:1px solid #cbd5e1}
        .ws-btn.secondary:hover,button.ws-btn.secondary:hover{background:#f1f5f9 !important;color:var(--ink) !important}
        .ws-brand{display:flex;align-items:center;gap:10px;font-weight:800;font-size:16px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .ws-mark{display:grid;place-items:center;width:32px;height:32px;border-radius:9px;background:var(--brand);color:#fff;flex-shrink:0}
        .ws-user{display:flex;align-items:center;gap:10px;color:var(--muted);font-size:13px;white-space:nowrap}
        .ws-role-pill{padding:3px 9px;border-radius:999px;background:var(--soft);border:1px solid #99f6e4;color:var(--brand-dark);font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.04em}

        .ws-shell{display:grid;grid-template-columns:240px minmax(0,1fr);min-height:calc(100vh - 64px);width:100%;transition:grid-template-columns .18s ease}
        .ws-shell.is-collapsed{grid-template-columns:68px minmax(0,1fr)}
        .ws-aside{padding:18px 12px;background:#fff;border-right:1px solid var(--line);overflow:hidden}
        .ws-nav-group{margin:14px 10px 6px;color:#94a3b8;font-size:10.5px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;white-space:nowrap}
        .ws-nav{display:flex;align-items:center;gap:10px;padding:9px 11px;margin:2px 0;border-radius:9px;color:var(--muted);text-decoration:none;font-weight:650;font-size:13.5px;white-space:nowrap;overflow:hidden}
        .ws-nav .ic{width:20px;text-align:center;flex-shrink:0;font-style:normal}
        .ws-nav.active,.ws-nav:hover{color:var(--brand-dark);background:var(--soft)}
        .ws-shell.is-collapsed .ws-nav-group,.ws-shell.is-collapsed .ws-nav span,.ws-shell.is-collapsed .ws-logout span{display:none}
        .ws-shell.is-collapsed .ws-nav{justify-content:center;padding:10px 0}
        .ws-logout{margin-top:20px;padding:9px 11px;width:100%;display:flex;align-items:center;gap:10px;border:0;background:none;color:var(--muted);font:600 13.5px/1 inherit;cursor:pointer;border-radius:9px}
        .ws-logout:hover{background:#fef2f2;color:#b91c1c}

        .ws-main{min-width:0;width:100%;max-width:100%;padding:26px clamp(16px,2.5vw,32px) 64px;overflow-x:hidden}
        .ws-heading{display:flex;align-items:flex-end;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:20px}
        .ws-eyebrow{color:var(--brand);font-size:11px;font-weight:800;letter-spacing:.12em;text-transform:uppercase}
        .ws-heading h1{margin:4px 0 4px;font-size:clamp(22px,2.8vw,32px);letter-spacing:-.035em;line-height:1.15}
        .ws-muted{color:var(--muted);margin:0;font-size:13.5px}
        .ws-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;min-height:38px;padding:0 14px;border-radius:9px;border:1px solid transparent;background:var(--brand);color:#fff;text-decoration:none;font:700 13px/1 inherit;cursor:pointer;white-space:nowrap}
        .ws-btn:hover{background:var(--brand-dark)}
        .ws-btn.secondary{background:#fff;color:var(--ink);border-color:#cbd5e1}
        .ws-btn.secondary:hover{background:#f8fafc}
        .ws-btn:disabled{opacity:.5;cursor:not-allowed}
        .ws-alert{padding:11px 15px;border-radius:10px;background:var(--soft);border:1px solid #99f6e4;color:var(--brand-dark);font-weight:600;margin-bottom:16px;font-size:13.5px}
        .ws-panel{border:1px solid var(--line);border-radius:14px;background:#fff;padding:20px;box-shadow:0 6px 20px rgba(15,23,42,.035);min-width:0;overflow:hidden}
        .ws-table-wrap{width:100%;overflow-x:auto}
        table{width:100%;border-collapse:collapse}
        th,td{text-align:left;padding:10px 8px;border-bottom:1px solid var(--line);font-size:13px}
        th{color:var(--muted);font-size:11px;text-transform:uppercase;letter-spacing:.07em}

        @media(max-width:860px){
            .ws-shell,.ws-shell.is-collapsed{grid-template-columns:1fr}
            .ws-aside{display:flex;gap:6px;overflow-x:auto;padding:10px 14px;border-right:0;border-bottom:1px solid var(--line)}
            .ws-nav-group{display:none}
            .ws-shell.is-collapsed .ws-nav span{display:inline}
            .ws-shell.is-collapsed .ws-nav{justify-content:flex-start;padding:8px 10px}
            .ws-logout{margin-top:0;width:auto}
            .ws-user span:last-child{display:none}
        }
    </style>
    @stack('styles')
</head>
<body>
@include('partials.demo-sandbox-banner')
@php
    $wsMembership = request()->attributes->get('membership');
    $wsRole = (string) ($wsMembership?->role ?? ($role ?? 'teacher'));
    $wsIsManager = in_array($wsRole, ['school_admin', 'principal', 'vice_principal'], true);
    $wsIsInspector = $wsRole === 'inspector';
@endphp
<header class="ws-top">
    <div class="ws-top-left">
        <button type="button" id="ws-sidebar-toggle" class="ws-toggle" title="Collapse / Expand sidebar" aria-label="Toggle sidebar">☰</button>
        <div class="ws-brand">
            <span class="ws-mark" aria-hidden="true">e</span>
            <span>{{ $school->name }}</span>
        </div>
    </div>
    <div class="ws-user">
        <span class="ws-role-pill">{{ str_replace('_', ' ', $wsRole) }}</span>
        <span>{{ auth()->user()->name }}</span>
    </div>
</header>

<div class="ws-shell" id="ws-shell">
    <aside class="ws-aside" aria-label="Workspace navigation">
        <div class="ws-nav-group">My Teaching</div>
        <a class="ws-nav {{ request()->routeIs('workspace.dashboard') ? 'active' : '' }}" href="{{ route('workspace.dashboard') }}"><i class="ic">⌂</i><span>Overview</span></a>
        @if(!$wsIsInspector)
            <a class="ws-nav {{ request()->routeIs('rph.create') ? 'active' : '' }}" href="{{ route('rph.create') }}"><i class="ic">✎</i><span>Write RPH (Weekly)</span></a>
            <a class="ws-nav {{ request()->routeIs('rph.weekly') ? 'active' : '' }}" href="{{ route('rph.weekly') }}"><i class="ic">▦</i><span>Weekly RPH &amp; Print</span></a>
            <a class="ws-nav {{ request()->routeIs('timetable.*') ? 'active' : '' }}" href="{{ route('timetable.index') }}"><i class="ic">◷</i><span>My Timetable (OCR)</span></a>
        @endif
        <a class="ws-nav {{ request()->routeIs('dskp.*') ? 'active' : '' }}" href="{{ route('dskp.index') }}"><i class="ic">☰</i><span>DSKP / KP2027 Bank</span></a>
        <a class="ws-nav {{ request()->routeIs('rpt.*') ? 'active' : '' }}" href="{{ route('rpt.index') }}"><i class="ic">▤</i><span>Annual Plan (RPT 2027)</span></a>
        <a class="ws-nav {{ request()->routeIs('workspace.maklumat-am') ? 'active' : '' }}" href="{{ route('workspace.maklumat-am') }}"><i class="ic">ℹ</i><span>Maklumat Am</span></a>
        <a class="ws-nav {{ request()->routeIs('teacher.profile.*') ? 'active' : '' }}" href="{{ route('teacher.profile.edit') }}"><i class="ic">☺</i><span>Teacher record</span></a>
        <a class="ws-nav {{ request()->routeIs('account.identities') ? 'active' : '' }}" href="{{ route('account.identities') }}"><i class="ic">⚙</i><span>Google Accounts</span></a>

        @if($wsIsManager)
            <div class="ws-nav-group">School Management</div>
            <a class="ws-nav {{ request()->routeIs('school.admin') ? 'active' : '' }}" href="{{ route('school.admin') }}"><i class="ic">⊞</i><span>School Admin Console</span></a>
            <a class="ws-nav {{ request()->routeIs('school.academic-data') ? 'active' : '' }}" href="{{ route('school.academic-data') }}"><i class="ic">◫</i><span>Academic Years &amp; Classes</span></a>
            <a class="ws-nav {{ request()->routeIs('school.student-affairs') ? 'active' : '' }}" href="{{ route('school.student-affairs') }}"><i class="ic">★</i><span>Student Affairs &amp; PBD</span></a>
            <a class="ws-nav {{ request()->routeIs('school.reports') ? 'active' : '' }}" href="{{ route('school.reports') }}"><i class="ic">▤</i><span>RPH Submission Reports</span></a>
            <a class="ws-nav {{ request()->routeIs('school.inspector-view') ? 'active' : '' }}" href="{{ route('school.inspector-view') }}"><i class="ic">◎</i><span>Inspector View</span></a>
        @elseif($wsIsInspector)
            <div class="ws-nav-group">Inspection</div>
            <a class="ws-nav {{ request()->routeIs('school.inspector-view') ? 'active' : '' }}" href="{{ route('school.inspector-view') }}"><i class="ic">◎</i><span>Scoped Inspector View</span></a>
        @endif

        <button type="button" id="ws-sidebar-collapse-bottom" class="ws-logout" style="margin-top:16px;color:var(--muted)" onclick="document.getElementById('ws-sidebar-toggle')?.click()"><i class="ic">«</i><span>Collapse Sidebar</span></button>
        <form method="post" action="{{ route('logout') }}" data-demo-bypass="1">
            @csrf
            <button class="ws-logout" type="submit" style="margin-top:4px"><i class="ic">↪</i><span>Sign out</span></button>
        </form>
    </aside>

    <main class="ws-main">
        @if(session('status'))
            <div class="ws-alert" role="status">{{ session('status') }}</div>
        @endif
        @yield('content')
    </main>
</div>

<script>
(function () {
    const shell = document.getElementById('ws-shell');
    const toggle = document.getElementById('ws-sidebar-toggle');
    const key = 'erph_sidebar_collapsed';
    if (shell && localStorage.getItem(key) === '1') {
        shell.classList.add('is-collapsed');
    }
    if (toggle && shell) {
        toggle.addEventListener('click', function () {
            const collapsed = shell.classList.toggle('is-collapsed');
            localStorage.setItem(key, collapsed ? '1' : '0');
        });
    }
})();
</script>
@stack('scripts')
@include('partials.smart-help-fab')
</body>
</html>
