@extends('layouts.workspace')

@section('title', 'JPN / PPD Inspector View · '.$school->name)

@push('styles')
<style>
    @media print{.ws-top,.ws-aside,#erph-demo-banner,.no-print{display:none !important}.ws-shell{display:block !important}.ws-main{padding:0 !important}body{background:#fff !important}}
</style>
@endpush

@section('content')
<div class="ws-heading">
    <div>
        <span class="ws-eyebrow">Read-only compliance view · {{ $school->name }}</span>
        <h1>JPN / PPD Inspector View</h1>
        <p class="ws-muted">Submission compliance by teacher and teaching week. No lesson-plan content or editing controls are exposed.</p>
    </div>
    <div class="no-print" style="display:flex;gap:8px">
        <button class="ws-btn secondary" type="button" onclick="window.print()">Print Compliance Report</button>
    </div>
</div>

<section class="ws-panel">
    <div class="ws-table-wrap">
        <table>
            <thead>
                <tr><th>Teacher</th><th>Week starting</th><th>Total plans</th><th>Compliant</th><th>Drafts</th><th>Returned</th><th>Rate</th></tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>
                        <td>{{ $row->teacherProfile?->user?->name ?? 'Unknown teacher' }}</td>
                        <td>{{ $row->week_start }}</td>
                        <td>{{ $row->total }}</td>
                        <td>{{ $row->compliant }}</td>
                        <td>{{ $row->drafts }}</td>
                        <td>{{ $row->returned }}</td>
                        <td>{{ $row->total ? round(($row->compliant / $row->total) * 100) : 0 }}%</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="ws-muted">No RPH submissions found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
