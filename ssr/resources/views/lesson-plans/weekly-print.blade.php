<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Weekly RPH Packet · {{ $teacher->user?->name ?? 'Teacher' }} · {{ $weekStart->format('d M Y') }}</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;padding:24px;background:#f8fafc;color:#0f172a;font:13px/1.5 "Inter",ui-sans-serif,system-ui,sans-serif}
        .toolbar{max-width:900px;margin:0 auto 16px;display:flex;justify-content:space-between;align-items:center;gap:12px}
        .btn{display:inline-flex;align-items:center;padding:8px 14px;border-radius:8px;border:1px solid #cbd5e1;background:#0f766e;color:#fff;text-decoration:none;font-weight:600;cursor:pointer}
        .btn.secondary{background:#fff;color:#0f172a}
        .sheet{max-width:900px;margin:0 auto 24px;background:#fff;border:1px solid #cbd5e1;padding:28px 32px;border-radius:8px}
        .header{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid #0f172a;padding-bottom:12px;margin-bottom:18px}
        .header h1{margin:0;font-size:20px;letter-spacing:-.02em}
        .meta-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px 20px;margin-bottom:18px}
        .meta-item strong{display:inline-block;min-width:120px}
        table{width:100%;border-collapse:collapse;margin:12px 0}
        th,td{border:1px solid #94a3b8;padding:7px 9px;text-align:left;vertical-align:top}
        th{background:#f1f5f9;font-weight:700}
        .sig-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:32px;margin-top:36px}
        .sig-box{border-top:1px solid #475569;padding-top:8px}
        .lesson-break{page-break-before:always;break-before:page}
        .section-label{font-weight:700;background:#f8fafc;width:28%}
        @media print{
            body{background:#fff;padding:0}
            .toolbar{display:none}
            .sheet{border:0;border-radius:0;margin:0;padding:16px 0;max-width:none}
        }
    </style>
</head>
<body>
<div class="toolbar">
    <a class="btn secondary" href="{{ route('rph.weekly', ['week_start' => $weekStart->toDateString()]) }}">&larr; Back to Weekly Planner</a>
    <button class="btn" type="button" onclick="window.print()">Print / Save PDF</button>
</div>

<section class="sheet">
    <div class="header">
        <div>
            <h1>REKOD PENGAJARAN HARIAN (RPH) — WEEKLY PACKET</h1>
            <div>{{ $school->name }}</div>
        </div>
        <div style="text-align:right">
            <strong>Week {{ $weekStart->isoWeek() }}</strong><br>
            <span>{{ $weekStart->format('d M Y') }} – {{ $weekEnd->format('d M Y') }}</span>
        </div>
    </div>

    <div class="meta-grid">
        <div class="meta-item"><strong>Teacher:</strong> {{ $teacher->user?->name ?? 'N/A' }}</div>
        <div class="meta-item"><strong>Position:</strong> {{ $teacher->position ?? 'Guru' }}</div>
        <div class="meta-item"><strong>Total Lessons:</strong> {{ $plans->count() }}</div>
        <div class="meta-item"><strong>Generated:</strong> {{ now()->format('d M Y, H:i') }}</div>
    </div>

    @if($plans->isEmpty())
        <p>No lesson plans recorded for this week.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Date &amp; Time</th>
                    <th>Subject</th>
                    <th>Class</th>
                    <th>Title / Topic</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($plans as $index => $plan)
                    @php $content = is_array($plan->latestVersion?->content) ? $plan->latestVersion->content : []; @endphp
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>
                            {{ $plan->lesson_date->format('D, d M Y') }}
                            @if(!empty($content['start_time']))
                                <br>{{ $content['start_time'] }}–{{ $content['end_time'] ?? '' }}
                            @endif
                        </td>
                        <td>{{ $plan->subject }}</td>
                        <td>{{ $plan->class_name }}</td>
                        <td>{{ $content['title'] ?? 'Untitled RPH' }}</td>
                        <td>{{ ucfirst($plan->status) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="sig-grid">
        <div class="sig-box">
            <strong>Prepared by (Teacher)</strong><br>
            {{ $teacher->user?->name ?? '' }}<br>
            Date: ______________________
        </div>
        <div class="sig-box">
            <strong>Verified by (Principal / Guru Besar)</strong><br>
            {{ $school->name }}<br>
            Date: ______________________
        </div>
    </div>
</section>

@foreach($plans as $index => $plan)
    @php $content = is_array($plan->latestVersion?->content) ? $plan->latestVersion->content : []; @endphp
    <section class="sheet lesson-break">
        <div class="header">
            <div>
                <h1>RPH #{{ $index + 1 }} · {{ $plan->subject }} ({{ $plan->class_name }})</h1>
                <div>{{ $school->name }} · {{ $teacher->user?->name ?? '' }}</div>
            </div>
            <div style="text-align:right">
                <strong>{{ $plan->lesson_date->format('D, d M Y') }}</strong><br>
                <span>{{ $content['start_time'] ?? '' }} {{ !empty($content['end_time']) ? '– '.$content['end_time'] : '' }}</span>
            </div>
        </div>

        <table>
            <tbody>
                <tr><td class="section-label">Title / Topic</td><td>{{ $content['title'] ?? 'Untitled RPH' }} @if(!empty($content['topic'])) — {{ $content['topic'] }} @endif</td></tr>
                <tr><td class="section-label">Content / Learning Standards</td><td>{!! nl2br(e(trim(($content['content_standard'] ?? '')."\n".($content['standards'] ?? '')))) ?: '—' !!}</td></tr>
                <tr><td class="section-label">Learning Objectives</td><td>{!! nl2br(e($content['objectives'] ?? '')) ?: '—' !!}</td></tr>
                <tr><td class="section-label">Activities</td><td>{!! nl2br(e(trim(($content['activities'] ?? '')."\n".($content['activity_main'] ?? '')."\n".($content['activity_closing'] ?? '')))) ?: '—' !!}</td></tr>
                <tr><td class="section-label">Assessment / PBD</td><td>{!! nl2br(e($content['assessment'] ?? '')) ?: '—' !!}</td></tr>
                <tr><td class="section-label">Materials / EMK / PAK21</td><td>{!! nl2br(e(trim(($content['materials'] ?? '')."\n".($content['emk'] ?? '')."\n".($content['pak21'] ?? '')))) ?: '—' !!}</td></tr>
                <tr><td class="section-label">Reflection / Impact</td><td>{!! nl2br(e($content['reflection'] ?? '')) ?: '—' !!}</td></tr>
                <tr><td class="section-label">Status</td><td>{{ ucfirst($plan->status) }}</td></tr>
            </tbody>
        </table>
    </section>
@endforeach
</body>
</html>
