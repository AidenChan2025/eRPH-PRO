<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Workspace · {{ $school->name }}</title>
    <link rel="stylesheet" href="{{ asset('css/erph-design-system.css') }}">
    <style>
        :root{--ink:#0f172a;--muted:#64748b;--line:#e2e8f0;--canvas:#f8fafc;--brand:#0f766e;--brand-dark:#115e59;--soft:#f0fdfa;--amber:#a16207}
        *{box-sizing:border-box}
        body{margin:0;background:var(--canvas);color:var(--ink);font:15px/1.55 Inter,ui-sans-serif,system-ui,sans-serif}
        .top{height:72px;padding:0 clamp(18px,4vw,48px);display:flex;align-items:center;justify-content:space-between;background:#fff;border-bottom:1px solid var(--line)}
        .brand{display:flex;align-items:center;gap:11px;font-weight:800;font-size:17px}
        .mark{display:grid;place-items:center;width:34px;height:34px;border-radius:10px;background:var(--brand);color:#fff}
        .user{display:flex;align-items:center;gap:10px;color:var(--muted);font-size:13px}
        .role-pill{padding:3px 10px;border-radius:999px;background:var(--soft);border:1px solid #99f6e4;color:var(--brand-dark);font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.04em}
        .layout{display:grid;grid-template-columns:245px 1fr;min-height:calc(100vh - 72px)}
        aside{padding:22px 14px;background:#fff;border-right:1px solid var(--line)}
        .nav-group{margin:16px 10px 6px;color:#94a3b8;font-size:10.5px;font-weight:800;letter-spacing:.1em;text-transform:uppercase}
        .nav{display:block;padding:10px 12px;margin:3px 0;border-radius:9px;color:var(--muted);text-decoration:none;font-weight:650;font-size:14px}
        .nav.active,.nav:hover{color:var(--brand-dark);background:var(--soft)}
        .logout{margin-top:24px;padding:8px 12px;border:0;background:none;color:var(--muted);font:inherit;cursor:pointer;font-weight:600}
        .main{width:min(100% - 44px,1520px);margin:auto;padding:clamp(24px,3.5vw,44px) 0 64px}
        .heading{display:flex;align-items:end;justify-content:space-between;gap:20px;flex-wrap:wrap;margin-bottom:24px}
        .eyebrow{color:var(--brand);font-size:11px;font-weight:800;letter-spacing:.13em;text-transform:uppercase}
        .heading h1{margin:6px 0 6px;font-size:clamp(26px,3.4vw,40px);letter-spacing:-.045em}
        .muted,.empty{color:var(--muted)}
        .button{display:inline-flex;align-items:center;justify-content:center;min-height:42px;padding:0 16px;border-radius:9px;background:var(--brand);color:#fff;text-decoration:none;font-weight:700;font-size:14px}
        .button.secondary{background:#fff;color:var(--ink);border:1px solid var(--line)}
        .stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;margin-bottom:18px}
        .stat,.panel{border:1px solid var(--line);border-radius:16px;background:#fff;box-shadow:0 8px 24px rgba(15,23,42,.04)}
        .stat{padding:18px}
        .stat span{color:var(--muted);font-size:12px;font-weight:600}
        .stat strong{display:block;margin-top:6px;font-size:28px;letter-spacing:-.05em}
        .stat.highlight{border-top:3px solid var(--brand)}
        .stat.orange{border-top:3px solid var(--amber)}
        .grid{display:grid;grid-template-columns:1.2fr .8fr;gap:18px}
        .panel{padding:22px}
        .panel h2{margin:4px 0 8px;font-size:19px;letter-spacing:-.03em}
        table{width:100%;border-collapse:collapse;margin-top:14px}
        th,td{text-align:left;padding:11px 8px;border-bottom:1px solid var(--line);font-size:13px}
        th{color:var(--muted);font-size:11px;text-transform:uppercase;letter-spacing:.08em}
        .status{font-weight:750}
        .status.draft{color:var(--amber)}
        .status.submitted{color:#2563eb}
        .status.returned{color:#c2410c}
        .status.approved{color:#16845a}
        .quick-links{display:grid;gap:8px;margin-top:14px}
        .quick-link{display:flex;justify-content:space-between;align-items:center;padding:11px 14px;border:1px solid var(--line);border-radius:10px;text-decoration:none;color:var(--ink);font-weight:650;font-size:13.5px}
        .quick-link:hover{border-color:#99f6e4;background:var(--soft);color:var(--brand-dark)}
        @media(max-width:860px){.layout{display:block}aside{display:flex;gap:4px;overflow:auto;padding:10px}.nav-group{display:none}.nav{white-space:nowrap}.grid{grid-template-columns:1fr}}
    </style>
</head>
<body>
@include('partials.demo-sandbox-banner')
<header class="top">
    <div class="brand"><span class="mark" aria-hidden="true">e</span><span>{{ $school->name }}</span></div>
    <div class="user">
        <span class="role-pill">{{ str_replace('_', ' ', $role ?? 'teacher') }}</span>
        <span>{{ auth()->user()->name }}</span>
    </div>
</header>
<div class="layout">
    <aside>
        <div class="nav-group">My Teaching</div>
        <a class="nav active" href="{{ route('workspace.dashboard') }}">Overview</a>
        @if(!($isInspector ?? false))
            <a class="nav" href="{{ route('rph.weekly') }}">Weekly RPH</a>
            <a class="nav" href="{{ route('rph.create') }}">New RPH</a>
            <a class="nav" href="{{ route('timetable.index') }}">My Timetable (OCR)</a>
        @endif
        <a class="nav" href="{{ route('dskp.index') }}">DSKP / KP2027 Bank</a>
        <a class="nav" href="{{ route('workspace.maklumat-am') }}">Maklumat Am</a>
        <a class="nav" href="{{ route('teacher.profile.edit') }}">Teacher Record</a>
        <a class="nav" href="{{ route('account.identities') }}">Google Accounts</a>

        @if($isManager ?? false)
            <div class="nav-group">School Management</div>
            <a class="nav" href="{{ route('school.admin') }}">School Admin Console</a>
            <a class="nav" href="{{ route('school.academic-data') }}">Academic Years &amp; Classes</a>
            <a class="nav" href="{{ route('school.student-affairs') }}">Student Affairs &amp; PBD</a>
            <a class="nav" href="{{ route('school.reports') }}">RPH Submission Reports</a>
            <a class="nav" href="{{ route('school.inspector-view') }}">Inspector View</a>
        @elseif($isInspector ?? false)
            <div class="nav-group">Inspection</div>
            <a class="nav" href="{{ route('school.inspector-view') }}">Scoped Inspector View</a>
        @endif

        <form method="post" action="{{ route('logout') }}" data-demo-bypass="1">@csrf<button class="logout" type="submit">Sign out</button></form>
    </aside>

    <main class="main">
        @if(session('status'))
            <div style="padding:12px 16px;border-radius:10px;background:var(--soft);border:1px solid #99f6e4;color:var(--brand-dark);font-weight:600;margin-bottom:18px">{{ session('status') }}</div>
        @endif

        <div class="heading">
            <div>
                <span class="eyebrow">{{ $school->subdomain }} · Adaptive Workspace</span>
                <h1>Good to see you, {{ Str::of(auth()->user()->name)->before(' ') }}.</h1>
                <p class="muted">Your personal teaching tools{{ ($isManager ?? false) ? ' and school management controls' : '' }} in one unified workspace.</p>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap">
                @if(!($isInspector ?? false))
                    <a class="button" href="{{ route('rph.create') }}">New RPH</a>
                    <a class="button secondary" href="{{ route('rph.weekly') }}">Weekly RPH</a>
                @endif
                @if($isManager ?? false)
                    <a class="button secondary" href="{{ route('school.reports') }}">School Reports</a>
                @endif
            </div>
        </div>

        <section class="stats">
            <div class="stat"><span>My Plans</span><strong>{{ $lessonPlanCount }}</strong></div>
            <div class="stat orange"><span>Drafts</span><strong>{{ $statusCounts['draft'] }}</strong></div>
            <div class="stat"><span>Submitted</span><strong>{{ $statusCounts['submitted'] }}</strong></div>
            <div class="stat"><span>Approved</span><strong>{{ $statusCounts['approved'] }}</strong></div>
            @if($isManager ?? false)
                <div class="stat highlight"><span>School Pending Review</span><strong>{{ $pendingReviewCount ?? 0 }}</strong></div>
            @endif
        </section>

        <div class="grid">
            <section class="panel" id="lesson-plans">
                <span class="eyebrow">My Recent RPH</span>
                <h2>Lesson Plans</h2>
                @if($recentPlans->isEmpty())
                    <p class="empty">No lesson plans yet. Create your first plan or generate a full week from your timetable.</p>
                @else
                    <table>
                        <thead><tr><th>Date</th><th>Subject / Class</th><th>Status</th></tr></thead>
                        <tbody>
                            @foreach($recentPlans as $plan)
                                <tr>
                                    <td>{{ $plan->lesson_date->format('d M Y') }}</td>
                                    <td><strong>{{ $plan->subject }}</strong><div class="muted">{{ $plan->class_name }}</div></td>
                                    <td class="status {{ $plan->status }}">{{ ucfirst($plan->status) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>

            <section class="panel">
                <span class="eyebrow">Role-Adaptive Shortcuts</span>
                <h2>Quick Actions</h2>
                <div class="quick-links">
                    @if(!($isInspector ?? false))
                        <a class="quick-link" href="{{ route('rph.create') }}"><span>Write New KPM RPH</span><span>&rarr;</span></a>
                        <a class="quick-link" href="{{ route('rph.weekly') }}"><span>Weekly RPH Planner &amp; Batch Submit</span><span>&rarr;</span></a>
                        <a class="quick-link" href="{{ route('timetable.index') }}"><span>Upload Timetable Photo / CSV (OCR)</span><span>&rarr;</span></a>
                        <a class="quick-link" href="{{ route('rph.weekly.print') }}" target="_blank" rel="noopener"><span>Print Weekly Approval Packet</span><span>&rarr;</span></a>
                    @endif
                    @if($isManager ?? false)
                        <a class="quick-link" href="{{ route('school.admin') }}"><span>Manage School Staff &amp; Website</span><span>&rarr;</span></a>
                        <a class="quick-link" href="{{ route('school.reports') }}"><span>View School Submission Reports</span><span>&rarr;</span></a>
                    @endif
                </div>
            </section>
        </div>
    </main>
</div>
</body>
</html>
