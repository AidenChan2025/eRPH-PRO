@extends('layouts.workspace')

@section('title', 'RPH Submission Reports · '.$school->name)

@push('styles')
<style>
    .filters{display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;margin-bottom:18px}
    .filters label{display:grid;gap:5px;color:var(--muted);font-size:12px;font-weight:700}
    .filters input,.filters select{min-height:38px;padding:6px 10px;border:1px solid #cbd5e1;border-radius:8px;color:var(--ink);background:#fff;font:inherit}
    .stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;margin-bottom:18px}
    .stat{border:1px solid var(--line);border-radius:14px;background:#fff;padding:16px}
    .stat span{color:var(--muted);font-size:12px;font-weight:600}
    .stat strong{display:block;margin-top:6px;font-size:26px;letter-spacing:-.04em}
    .good{color:#16845a}
    .warn{color:#c2410c}
    .rep-grid{display:grid;grid-template-columns:minmax(0,1.1fr) minmax(0,.9fr);gap:16px;margin-bottom:18px}
    .progress{height:10px;overflow:hidden;border-radius:99px;background:#e2e8f0;margin-top:8px}
    .progress i{display:block;height:100%;background:var(--brand)}
    .legend{display:flex;justify-content:space-between;margin-top:10px;color:var(--muted);font-size:12.5px}
    .pill{display:inline-flex;padding:3px 9px;border-radius:999px;font-size:11.5px;font-weight:700;background:#d1fae5;color:#065f46}
    .pill.warn{background:#ffedd5;color:#c2410c}
    @media(max-width:860px){.rep-grid{grid-template-columns:1fr}}
</style>
@endpush

@section('content')
<div class="ws-heading">
    <div>
        <span class="ws-eyebrow">{{ $school->subdomain }} / reports</span>
        <h1>Submission overview</h1>
        <p class="ws-muted">School-wide RPH activity for the selected period.</p>
    </div>
</div>

<form class="ws-panel filters" method="get">
    <label>From<input type="date" name="from" value="{{ $start->toDateString() }}"></label>
    <label>To<input type="date" name="to" value="{{ $end->toDateString() }}"></label>
    <label>Status
        <select name="status">
            <option value="">All statuses</option>
            <option value="on_time" @selected($status === 'on_time')>On time</option>
            <option value="late" @selected($status === 'late')>Late</option>
        </select>
    </label>
    <button class="ws-btn" type="submit">Apply filters</button>
</form>

<section class="stats">
    <div class="stat"><span>Active teachers</span><strong>{{ $activeTeachers }}</strong></div>
    <div class="stat"><span>Teachers submitted</span><strong class="good">{{ $submittedTeachers }}</strong></div>
    <div class="stat"><span>Pending teachers</span><strong class="warn">{{ $pendingTeachers }}</strong></div>
    <div class="stat"><span>On time</span><strong>{{ $onTime }}</strong></div>
</section>

<div class="rep-grid">
    <section class="ws-panel">
        <h2 style="margin:0 0 8px;font-size:17px">Selected period</h2>
        <div class="progress"><i style="width:{{ $completionRate }}%"></i></div>
        <div class="legend"><span>{{ $submittedTeachers }} of {{ $activeTeachers }} teachers submitted</span><span>{{ $completionRate }}%</span></div>
        <p class="ws-muted" style="margin-top:10px">{{ $submittedRecords }} total submission records; {{ $matchedRecords }} match the selected status filter. Late records in this period: <strong>{{ $late }}</strong>.</p>
    </section>
    <section class="ws-panel">
        <h2 style="margin:0 0 8px;font-size:17px">Audit interpretation</h2>
        <p class="ws-muted">This report is computed from school-owned submission records and can be filtered by period and status.</p>
    </section>
</div>

<section class="ws-panel">
    <h2 style="margin:0 0 10px;font-size:17px">Recent submissions</h2>
    <div class="ws-table-wrap">
        <table>
            <thead><tr><th>Teacher</th><th>Week</th><th>Submitted</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($recent as $item)
                    <tr>
                        <td>{{ $item->teacherProfile->user->name }}</td>
                        <td>M{{ $item->week_no }}</td>
                        <td>{{ $item->submitted_at->format('d M Y H:i') }}</td>
                        <td><span class="pill {{ $item->status === 'on_time' ? 'good' : 'warn' }}">{{ $item->status === 'on_time' ? 'On time' : 'Late' }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="ws-muted">No submissions recorded in this period.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
