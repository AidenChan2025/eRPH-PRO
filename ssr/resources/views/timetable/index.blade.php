<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Timetable (OCR) · {{ $school->name }}</title>
    <link rel="stylesheet" href="{{ asset('css/erph-design-system.css') }}">
    <style>
        :root{--ink:#172033;--muted:#667085;--line:#e5eaf2;--canvas:#f5f7fb;--brand:#0f766e;--brand-dark:#115e59;--soft:#e7f7f3}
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
        .grid{display:grid;grid-template-columns:1.1fr .9fr;gap:18px;margin-bottom:18px}
        .panel{border:1px solid var(--line);border-radius:16px;background:#fff;padding:22px;box-shadow:0 10px 28px rgba(15,23,42,.045)}
        .btn{display:inline-flex;align-items:center;justify-content:center;min-height:42px;padding:0 16px;border-radius:9px;border:1px solid transparent;background:var(--brand);color:#fff;text-decoration:none;font:600 14px/1 inherit;cursor:pointer}
        .btn:hover{background:var(--brand-dark)}
        .btn.secondary{background:#fff;color:var(--ink);border-color:var(--line)}
        .alert{padding:12px 16px;border-radius:10px;background:var(--soft);color:var(--brand-dark);border:1px solid #99f6e4;margin-bottom:18px;font-weight:600}
        .upload-box{border:2px dashed #cbd5e1;border-radius:12px;padding:20px;background:#f8fafc;margin-top:12px}
        table{width:100%;border-collapse:collapse;margin-top:14px}
        th,td{text-align:left;padding:10px 8px;border-bottom:1px solid var(--line);font-size:13px}
        th{color:var(--muted);font-size:11px;text-transform:uppercase;letter-spacing:.08em}
        .badge{display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:700;background:#e2e8f0;color:#334155}
        .badge.completed{background:#d1fae5;color:#065f46}
        .badge.manual_required{background:#fef3c7;color:#92400e}
        .badge.failed{background:#fee2e2;color:#991b1b}
        @media(max-width:900px){.grid{grid-template-columns:1fr}.layout{display:block}aside{display:flex;gap:4px;overflow:auto;padding:10px}.nav{white-space:nowrap}}
    </style>
</head>
<body>
@include('partials.demo-sandbox-banner')
<header class="top">
    <div class="brand"><span class="mark" aria-hidden="true">e</span><span>My Timetable (OCR)</span></div>
    <div class="user">{{ auth()->user()->name }} · {{ $school->name }}</div>
</header>
<div class="layout">
    <aside>
        <a class="nav" href="{{ route('workspace.dashboard') }}">Overview</a>
        <a class="nav" href="{{ route('rph.weekly') }}">Weekly RPH</a>
        <a class="nav active" href="{{ route('timetable.index') }}">My Timetable (OCR)</a>
        <a class="nav" href="{{ route('rph.create') }}">New RPH</a>
        <a class="nav" href="{{ route('dskp.index') }}">DSKP Bank</a>
    </aside>
    <main class="main">
        <div class="heading">
            <div>
                <span class="eyebrow">Photo Archive &amp; Auto-Setup</span>
                <h1>Jadual Waktu (Timetable OCR)</h1>
                <p class="muted">Snap a photo or upload your school timetable. We archive the original image privately, run Vision OCR, and let you apply it to auto-generate weekly RPH drafts.</p>
            </div>
            <a class="btn secondary" href="{{ route('rph.weekly') }}">Go to Weekly RPH &rarr;</a>
        </div>

        @if(session('status'))
            <div class="alert" role="status">{{ session('status') }}</div>
        @endif

        @if($errors->any())
            <div class="alert" style="background:#fee2e2;color:#991b1b;border-color:#fecaca">{{ $errors->first() }}</div>
        @endif

        <div class="grid">
            <section class="panel">
                <span class="eyebrow">Step 1 · Snap or Upload</span>
                <h2 style="margin:4px 0 8px">Upload Timetable Photo</h2>
                <p class="muted">Supports Photo (JPG, PNG, WebP) for offline/Vision OCR, or zero-AI CSV/TXT timetable files (max 8 MB). On mobile, tap to open your camera directly.</p>
                <form method="post" action="{{ route('timetable.upload') }}" enctype="multipart/form-data" class="upload-box">
                    @csrf
                    <label for="timetable_image" style="display:block;font-weight:700;margin-bottom:8px">Timetable Photo / CSV / TXT</label>
                    <input id="timetable_image" type="file" name="timetable_image" accept="image/*,.csv,.txt" capture="environment" required style="display:block;margin-bottom:14px;width:100%">
                    <button class="btn" type="submit">Upload, Archive &amp; Extract</button>
                </form>
            </section>

            <section class="panel">
                <span class="eyebrow">Archived Uploads</span>
                <h2 style="margin:4px 0 8px">Photo Archive</h2>
                @if($uploads->isEmpty())
                    <p class="muted">No timetable photos archived yet.</p>
                @else
                    <table>
                        <thead>
                            <tr><th>File</th><th>OCR</th><th>Status</th><th>Action</th></tr>
                        </thead>
                        <tbody>
                            @foreach($uploads as $up)
                                <tr>
                                    <td>
                                        <strong>{{ Str::limit($up->original_filename, 28) }}</strong>
                                        <div class="muted">{{ $up->created_at->format('d M Y, H:i') }}</div>
                                    </td>
                                    <td><span class="badge {{ $up->ocr_status }}">{{ $up->ocr_status }}</span></td>
                                    <td>{{ $up->applied_at ? 'Applied' : 'Draft' }}</td>
                                    <td><a href="{{ route('timetable.show', $up) }}" style="color:var(--brand);font-weight:600;text-decoration:none">Review</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>
        </div>

        <section class="panel">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px">
                <div>
                    <span class="eyebrow">Active Weekly Schedule</span>
                    <h2 style="margin:4px 0 0">Configured Teaching Periods ({{ $entries->count() }})</h2>
                </div>
                @if($entries->isNotEmpty())
                    <form method="post" action="{{ route('rph.weekly.generate') }}">
                        @csrf
                        <input type="hidden" name="week_start" value="{{ now()->startOfWeek(\Carbon\Carbon::MONDAY)->toDateString() }}">
                        <button class="btn" type="submit">Generate This Week's RPH Drafts</button>
                    </form>
                @endif
            </div>

            @if($entries->isEmpty())
                <p class="muted" style="margin-top:12px">No active timetable periods yet. Upload a timetable photo above and click Apply.</p>
            @else
                <table>
                    <thead>
                        <tr><th>Day</th><th>Time</th><th>Subject</th><th>Class</th><th>Room</th></tr>
                    </thead>
                    <tbody>
                        @foreach($entries as $entry)
                            <tr>
                                <td><strong>{{ $entry->dayLabel() }}</strong></td>
                                <td>{{ $entry->start_time }} – {{ $entry->end_time }}</td>
                                <td>{{ $entry->subject }}</td>
                                <td>{{ $entry->class_name }}</td>
                                <td>{{ $entry->room ?? '—' }}</td>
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
