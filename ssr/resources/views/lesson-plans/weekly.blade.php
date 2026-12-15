@extends('layouts.workspace')

@section('title', 'Weekly RPH Planner · '.$school->name)

@push('styles')
<style>
    .week-bar{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:14px 18px;border:1px solid var(--line);border-radius:14px;background:#fff;margin-bottom:16px}
    .stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:10px;margin-bottom:16px}
    .stat{border:1px solid var(--line);border-radius:14px;background:#fff;padding:15px}
    .stat span{color:var(--muted);font-size:12px}
    .stat strong{display:block;margin-top:4px;font-size:24px;letter-spacing:-.04em}
    .badge{display:inline-block;padding:3px 9px;border-radius:999px;font-size:11.5px;font-weight:700}
    .badge.draft{background:#fef3c7;color:#92400e}
    .badge.submitted{background:#dbeafe;color:#1d4ed8}
    .badge.returned{background:#ffedd5;color:#c2410c}
    .badge.approved{background:#d1fae5;color:#065f46}
    .row-actions{display:flex;gap:10px;flex-wrap:wrap}
    .row-actions a{color:var(--brand);font-weight:600;text-decoration:none}
</style>
@endpush

@section('content')
<div class="ws-heading">
    <div>
        <span class="ws-eyebrow">Week {{ $weekStart->isoWeek() }} · {{ $weekStart->format('d M Y') }} – {{ $weekEnd->format('d M Y') }}</span>
        <h1>Weekly RPH Planner</h1>
        <p class="ws-muted">Generate from timetable, clone last week into drafts, batch submit, or print your KPM weekly approval packet.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a class="ws-btn secondary" href="{{ route('rph.weekly.print', ['week_start' => $weekStart->toDateString()]) }}" target="_blank" rel="noopener">Print Weekly Packet</a>
        <a class="ws-btn" href="{{ route('rph.create', ['week_start' => $weekStart->toDateString()]) }}">Write Weekly RPH</a>
    </div>
</div>

<section class="week-bar">
    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
        <a class="ws-btn secondary" href="{{ route('rph.weekly', ['week_start' => $prevWeekStart->toDateString()]) }}">&larr; Prev</a>
        <form method="get" action="{{ route('rph.weekly') }}" style="display:flex;gap:6px;align-items:center;margin:0">
            <input type="date" name="week_start" value="{{ $weekStart->toDateString() }}" style="min-height:36px;padding:0 10px;border:1px solid var(--line);border-radius:8px;font:inherit">
            <button class="ws-btn secondary" type="submit">Go</button>
        </form>
        <a class="ws-btn secondary" href="{{ route('rph.weekly', ['week_start' => $nextWeekStart->toDateString()]) }}">Next &rarr;</a>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <form method="post" action="{{ route('rph.weekly.generate') }}" style="margin:0">
            @csrf
            <input type="hidden" name="week_start" value="{{ $weekStart->toDateString() }}">
            <button class="ws-btn secondary" type="submit" @disabled(($timetableCount ?? 0) === 0)>Generate from Timetable ({{ $timetableCount ?? 0 }})</button>
        </form>
        <form method="post" action="{{ route('rph.weekly.clone') }}" style="margin:0">
            @csrf
            <input type="hidden" name="source_week_start" value="{{ $prevWeekStart->toDateString() }}">
            <input type="hidden" name="target_week_start" value="{{ $weekStart->toDateString() }}">
            <button class="ws-btn secondary" type="submit" @disabled($prevWeekCount === 0)>Clone Previous Week ({{ $prevWeekCount }})</button>
        </form>
        <form method="post" action="{{ route('rph.weekly.submit') }}" style="margin:0">
            @csrf
            <input type="hidden" name="week_start" value="{{ $weekStart->toDateString() }}">
            <button class="ws-btn" type="submit" @disabled($submittableCount === 0)>Batch Submit Week ({{ $submittableCount }})</button>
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

<section class="ws-panel">
    <h2 style="margin:0 0 8px;font-size:18px">Lesson Plans ({{ $weekStart->format('d M') }} – {{ $weekEnd->format('d M Y') }})</h2>
    @if($plans->isEmpty())
        <p class="ws-muted">No lesson plans scheduled for this week yet.</p>
    @else
        <div class="ws-table-wrap">
            <table>
                <thead><tr><th>Date / Time</th><th>Subject &amp; Class</th><th>Title / Topic</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    @foreach($plans as $plan)
                        @php
                            $ver = $plan->versions->firstWhere('version', $plan->current_version) ?? $plan->versions->sortByDesc('version')->first();
                            $content = is_array($ver?->content) ? $ver->content : [];
                        @endphp
                        <tr>
                            <td><strong>{{ $plan->lesson_date->format('D, d M Y') }}</strong>@if(!empty($content['start_time']))<div class="ws-muted">{{ $content['start_time'] }} – {{ $content['end_time'] ?? '' }}</div>@endif</td>
                            <td><strong>{{ $plan->subject }}</strong><div class="ws-muted">{{ $plan->class_name }}</div></td>
                            <td>{{ $content['title'] ?? 'Untitled RPH' }}</td>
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
        </div>
    @endif
</section>
@endsection
