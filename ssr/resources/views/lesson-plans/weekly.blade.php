<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Weekly RPH Planner · {{ $school->name }}</title>
    <link rel="stylesheet" href="{{ asset('css/erph-design-system.css') }}">
    <style>
        :root{--ink:#172033;--muted:#667085;--line:#e5eaf2;--canvas:#f5f7fb;--brand:#0f766e;--brand-dark:#115e59;--soft:#e7f7f3;--amber:#a16207}
        *{box-sizing:border-box}
        body{margin:0;background:var(--canvas);color:var(--ink);font:15px/1.55 Inter,ui-sans-serif,system-ui,sans-serif}
        .top{height:76px;padding:0 clamp(20px,4vw,56px);display:flex;align-items:center;justify-content:space-between;background:#fff;border-bottom:1px solid var(--line)}
        .brand{display:flex;align-items:center;gap:11px;font-weight:800;font-size:18px}
        .mark{display:grid;place-items:center;width:34px;height:34px;border-radius:10px;background:var(--brand);color:#fff}
        .user{color:var(--muted);font-size:13px}
        .layout{display:grid;grid-template-columns:230px 1fr;min-height:calc(100vh - 76px)}
        aside{padding:26px 16px;background:#fff;border-right:1px solid var(--line)}
        .nav{display:block;padding:11px 13px;margin:4px 0;border-radius:9px;color:var(--muted);text-decoration:none;font-weight:650}
        .nav.active,.nav:hover{color:var(--brand-dark);background:var(--soft)}
        .main{width:min(100% - 48px,1560px);margin:auto;padding:clamp(28px,4vw,48px) 0 72px}
        .heading{display:flex;align-items:end;justify-content:space-between;gap:20px;flex-wrap:wrap;margin-bottom:22px}
        .eyebrow{color:var(--brand);font-size:11px;font-weight:800;letter-spacing:.14em;text-transform:uppercase}
        .heading h1{margin:6px 0 6px;font-size:clamp(26px,3.4vw,40px);letter-spacing:-.045em}
        .muted{color:var(--muted)}
        .actions{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
        .btn{display:inline-flex;align-items:center;justify-content:center;min-height:40px;padding:0 16px;border-radius:9px;border:1px solid transparent;background:var(--brand);color:#fff;text-decoration:none;font:600 14px/1 inherit;cursor:pointer}
        .btn:hover{background:var(--brand-dark)}
        .btn.secondary{background:#fff;color:var(--ink);border-color:var(--line)}
        .btn.secondary:hover{background:#f8fafc}
        .btn:disabled{opacity:.5;cursor:not-allowed}
        .alert{padding:12px 16px;border-radius:10px;background:var(--soft);color:var(--brand-dark);border:1px solid #99f6e4;margin-bottom:18px;font-weight:600}
        .week-bar{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:16px 20px;border:1px solid var(--line);border-radius:14px;background:#fff;margin-bottom:18px}
        .stats{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px;margin-bottom:18px}
        .stat,.panel{border:1px solid var(--line);border-radius:16px;background:#fff;box-shadow:0 10px 28px rgba(15,23,42,.045)}
        .stat{padding:18px}
        .stat span{color:var(--muted);font-size:12px}
        .stat strong{display:block;margin-top:6px;font-size:28px;letter-spacing:-.05em}
        .panel{padding:22px}
        table{width:100%;border-collapse:collapse;margin-top:14px}
        th,td{text-align:left;padding:12px 10px;border-bottom:1px solid var(--line);font-size:13px;vertical-align:top}
        th{color:var(--muted);font-size:11px;text-transform:uppercase;letter-spacing:.08em}
        .badge{display:inline-block;padding:3px 9px;border-radius:999px;font-size:12px;font-weight:700}
        .badge.draft{background:#fef3c7;color:#92400e}
        .badge.submitted{background:#dbeafe;color:#1d4ed8}
        .badge.returned{background:#ffedd5;color:#c2410c}
        .badge.approved{background:#d1fae5;color:#065f46}
        .row-actions{display:flex;gap:10px;flex-wrap:wrap}
        .row-actions a{color:var(--brand);font-weight:600;text-decoration:none}
        .row-actions a:hover{text-decoration:underline}
        @media(max-width:900px){.stats{grid-template-columns:repeat(2,1fr)}.layout{display:block}aside{display:flex;gap:4px;overflow:auto;padding:10px}.nav{white-space:nowrap}}
    </style>
</head>
<body>
@include('partials.demo-sandbox-banner')
<header class="top">
    <div class="brand"><span class="mark" aria-hidden="true">e</span><span>Weekly RPH Planner</span></div>
    <div class="user">{{ auth()->user()->name }} · {{ $school->name }}</div>
</header>
<div class="layout">
    <aside>
        <a class="nav" href="{{ route('workspace.dashboard') }}">Overview</a>
        <a class="nav active" href="{{ route('rph.weekly') }}">Weekly RPH</a>
        <a class="nav" href="{{ route('timetable.index') }}">My Timetable (OCR)</a>
        <a class="nav" href="{{ route('rph.create') }}">New RPH</a>
        <a class="nav" href="{{ route('dskp.index') }}">DSKP Bank</a>
        <a class="nav" href="{{ route('teacher.profile.edit') }}">Teacher record</a>
    </aside>
    <main class="main">
        <div class="heading">
            <div>
                <span class="eyebrow">Week {{ $weekStart->isoWeek() }} · {{ $weekStart->format('d M Y') }} – {{ $weekEnd->format('d M Y') }}</span>
                <h1>Weekly RPH Planner</h1>
                <p class="muted">Clone last week's timetable into drafts, submit the whole week in one click, or print your KPM weekly approval packet.</p>
            </div>
            <div class="actions">
                <a class="btn secondary" href="{{ route('rph.weekly.print', ['week_start' => $weekStart->toDateString()]) }}" target="_blank" rel="noopener">Print Weekly Packet</a>
                <a class="btn" href="{{ route('rph.create') }}">New RPH</a>
            </div>
        </div>

        @if(session('status'))
            <div class="alert" role="status">{{ session('status') }}</div>
        @endif

        <section class="week-bar">
            <div class="actions">
                <a class="btn secondary" href="{{ route('rph.weekly', ['week_start' => $prevWeekStart->toDateString()]) }}">&larr; Prev Week</a>
                <form method="get" action="{{ route('rph.weekly') }}" style="display:flex;gap:8px;align-items:center">
                    <input type="date" name="week_start" value="{{ $weekStart->toDateString() }}" style="min-height:40px;padding:0 10px;border:1px solid var(--line);border-radius:8px;font:inherit">
                    <button class="btn secondary" type="submit">Go</button>
                </form>
                <a class="btn secondary" href="{{ route('rph.weekly', ['week_start' => $nextWeekStart->toDateString()]) }}">Next Week &rarr;</a>
            </div>

            <div class="actions">
                <form method="post" action="{{ route('rph.weekly.generate') }}">
                    @csrf
                    <input type="hidden" name="week_start" value="{{ $weekStart->toDateString() }}">
                    <button class="btn secondary" type="submit" @disabled(($timetableCount ?? 0) === 0)>
                        Generate from Timetable ({{ $timetableCount ?? 0 }})
                    </button>
                </form>

                <form method="post" action="{{ route('rph.weekly.clone') }}">
                    @csrf
                    <input type="hidden" name="source_week_start" value="{{ $prevWeekStart->toDateString() }}">
                    <input type="hidden" name="target_week_start" value="{{ $weekStart->toDateString() }}">
                    <button class="btn secondary" type="submit" @disabled($prevWeekCount === 0)>
                        Clone Previous Week ({{ $prevWeekCount }})
                    </button>
                </form>

                <form method="post" action="{{ route('rph.weekly.submit') }}">
                    @csrf
                    <input type="hidden" name="week_start" value="{{ $weekStart->toDateString() }}">
                    <button class="btn" type="submit" @disabled($submittableCount === 0)>
                        Batch Submit Week ({{ $submittableCount }})
                    </button>
                </form>
            </div>
        </section>

        <section class="stats">
            <div class="stat"><span>This Week Total</span><strong>{{ $counts['total'] }}</strong></div>
            <div class="stat"><span>Draft</span><strong>{{ $counts['draft'] }}</strong></div>
            <div class="stat"><span>Returned</span><strong>{{ $counts['returned'] }}</strong></div>
            <div class="stat"><span>Submitted</span><strong>{{ $counts['submitted'] }}</strong></div>
            <div class="stat"><span>Approved</span><strong>{{ $counts['approved'] }}</strong></div>
        </section>

        <section class="panel">
            <h2 style="margin:0 0 6px;font-size:19px">Lesson Plans ({{ $weekStart->format('d M') }} – {{ $weekEnd->format('d M Y') }})</h2>
            @if($plans->isEmpty())
                <p class="muted" style="margin-top:12px">
                    No lesson plans scheduled for this week yet.
                    @if($prevWeekCount > 0)
                        Use <strong>Clone Previous Week ({{ $prevWeekCount }})</strong> above to copy last week's plans into drafts.
                    @else
                        Click <strong>New RPH</strong> to create your first lesson plan.
                    @endif
                </p>
            @else
                <table>
                    <thead>
                        <tr>
                            <th>Date / Time</th>
                            <th>Subject &amp; Class</th>
                            <th>Title / Topic</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($plans as $plan)
                            @php
                                $ver = $plan->versions->firstWhere('version', $plan->current_version) ?? $plan->versions->sortByDesc('version')->first();
                                $content = is_array($ver?->content) ? $ver->content : [];
                            @endphp
                            <tr>
                                <td>
                                    <strong>{{ $plan->lesson_date->format('D, d M Y') }}</strong>
                                    @if(!empty($content['start_time']) || !empty($content['end_time']))
                                        <div class="muted">{{ $content['start_time'] ?? '' }} – {{ $content['end_time'] ?? '' }}</div>
                                    @endif
                                </td>
                                <td>
                                    <strong>{{ $plan->subject }}</strong>
                                    <div class="muted">{{ $plan->class_name }}</div>
                                </td>
                                <td>
                                    {{ $content['title'] ?? 'Untitled RPH' }}
                                    @if(!empty($content['topic']))
                                        <div class="muted">{{ $content['topic'] }}</div>
                                    @endif
                                </td>
                                <td><span class="badge {{ $plan->status }}">{{ ucfirst($plan->status) }}</span></td>
                                <td class="row-actions">
                                    @if(!in_array($plan->status, ['approved', 'archived'], true))
                                        <a href="{{ route('rph.edit', $plan) }}">Edit</a>
                                    @endif
                                    <a href="{{ route('rph.print', $plan) }}" target="_blank" rel="noopener">Print</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    </main>
</div>
</body>
</html>
