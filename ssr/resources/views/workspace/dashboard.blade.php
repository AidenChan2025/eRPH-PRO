@extends('layouts.workspace')

@section('title', 'Workspace · '.$school->name)

@push('styles')
<style>
    .stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin-bottom:18px}
    .stat{border:1px solid var(--line);border-radius:14px;background:#fff;padding:16px;box-shadow:0 6px 20px rgba(15,23,42,.035)}
    .stat span{color:var(--muted);font-size:12px;font-weight:600}
    .stat strong{display:block;margin-top:6px;font-size:26px;letter-spacing:-.05em}
    .stat.highlight{border-top:3px solid var(--brand)}
    .stat.orange{border-top:3px solid var(--amber)}
    .dash-grid{display:grid;grid-template-columns:minmax(0,1.2fr) minmax(0,.8fr);gap:16px}
    .status{font-weight:750}
    .status.draft{color:var(--amber)}
    .status.submitted{color:#2563eb}
    .status.returned{color:#c2410c}
    .status.approved{color:#16845a}
    .quick-links{display:grid;gap:8px;margin-top:12px}
    .quick-link{display:flex;justify-content:space-between;align-items:center;padding:10px 13px;border:1px solid var(--line);border-radius:10px;text-decoration:none;color:var(--ink);font-weight:650;font-size:13px}
    .quick-link:hover{border-color:#99f6e4;background:var(--soft);color:var(--brand-dark)}
    @media(max-width:860px){.dash-grid{grid-template-columns:1fr}}
</style>
@endpush

@section('content')
<div class="ws-heading">
    <div>
        <span class="ws-eyebrow">{{ $school->subdomain }} · Adaptive Workspace</span>
        <h1>Good to see you, {{ Str::of(auth()->user()->name)->before(' ') }}.</h1>
        <p class="ws-muted">Your personal teaching tools{{ ($isManager ?? false) ? ' and school management controls' : '' }} in one unified workspace.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        @if(!($isInspector ?? false))
            <a class="ws-btn" href="{{ route('rph.create') }}">Write Weekly RPH</a>
            <a class="ws-btn secondary" href="{{ route('rph.weekly') }}">Weekly Overview</a>
        @endif
        @if($isManager ?? false)
            <a class="ws-btn secondary" href="{{ route('school.reports') }}">School Reports</a>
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

<div class="dash-grid">
    <section class="ws-panel" id="lesson-plans">
        <span class="ws-eyebrow">My Recent RPH</span>
        <h2 style="margin:4px 0 8px;font-size:18px">Lesson Plans</h2>
        @if($recentPlans->isEmpty())
            <p class="ws-muted">No lesson plans yet. Open Write Weekly RPH or upload your timetable to begin.</p>
        @else
            <div class="ws-table-wrap">
                <table>
                    <thead><tr><th>Date</th><th>Subject / Class</th><th>Status</th></tr></thead>
                    <tbody>
                        @foreach($recentPlans as $plan)
                            <tr>
                                <td>{{ $plan->lesson_date->format('d M Y') }}</td>
                                <td><strong>{{ $plan->subject }}</strong><div class="ws-muted">{{ $plan->class_name }}</div></td>
                                <td class="status {{ $plan->status }}">{{ ucfirst($plan->status) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="ws-panel">
        <span class="ws-eyebrow">Role-Adaptive Shortcuts</span>
        <h2 style="margin:4px 0 8px;font-size:18px">Quick Actions</h2>
        <div class="quick-links">
            @if(!($isInspector ?? false))
                <a class="quick-link" href="{{ route('rph.create') }}"><span>Write Weekly RPH (Mon–Fri Tabs)</span><span>&rarr;</span></a>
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
@endsection
