@extends('layouts.workspace')

@section('title', 'My Timetable (OCR) · '.$school->name)

@push('styles')
<style>
    .tt-grid{display:grid;grid-template-columns:minmax(0,1.05fr) minmax(0,.95fr);gap:16px;margin-bottom:16px}
    .upload-box{border:2px dashed #cbd5e1;border-radius:12px;padding:18px;background:#f8fafc;margin-top:10px}
    .badge{display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:700;background:#e2e8f0;color:#334155}
    .badge.completed{background:#d1fae5;color:#065f46}
    .badge.manual_required{background:#fef3c7;color:#92400e}
    .badge.failed{background:#fee2e2;color:#991b1b}
    @media(max-width:860px){.tt-grid{grid-template-columns:1fr}}
</style>
@endpush

@section('content')
<div class="ws-heading">
    <div>
        <span class="ws-eyebrow">Photo Archive &amp; Auto-Setup</span>
        <h1>Jadual Waktu (Timetable OCR)</h1>
        <p class="ws-muted">Snap a photo or upload a CSV/TXT timetable. We archive the original file privately, extract periods (zero-AI or Vision), and auto-populate your Weekly RPH Studio.</p>
    </div>
    <a class="ws-btn secondary" href="{{ route('rph.create') }}">Open Weekly RPH Studio &rarr;</a>
</div>

@if($errors->any())
    <div class="ws-alert" style="background:#fee2e2;color:#991b1b;border-color:#fecaca">{{ $errors->first() }}</div>
@endif

<div class="tt-grid">
    <section class="ws-panel">
        <span class="ws-eyebrow">Step 1 · Snap or Upload</span>
        <h2 style="margin:4px 0 6px;font-size:18px">Upload Timetable Photo / CSV</h2>
        <p class="ws-muted">Supports Photo (JPG, PNG, WebP) for offline/Vision OCR, or zero-AI CSV/TXT timetable files (max 8 MB).</p>
        <form method="post" action="{{ route('timetable.upload') }}" enctype="multipart/form-data" class="upload-box">
            @csrf
            <label for="timetable_image" style="display:block;font-weight:700;margin-bottom:8px;font-size:13px">Timetable Photo / CSV / TXT</label>
            <input id="timetable_image" type="file" name="timetable_image" accept="image/*,.csv,.txt" capture="environment" required style="display:block;margin-bottom:14px;width:100%">
            <button class="ws-btn" type="submit">Upload, Archive &amp; Extract</button>
        </form>
    </section>

    <section class="ws-panel">
        <span class="ws-eyebrow">Archived Uploads</span>
        <h2 style="margin:4px 0 6px;font-size:18px">Photo Archive</h2>
        @if($uploads->isEmpty())
            <p class="ws-muted" style="margin-top:10px">No timetable photos archived yet.</p>
        @else
            <div class="ws-table-wrap">
                <table>
                    <thead><tr><th>File</th><th>OCR</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                        @foreach($uploads as $up)
                            <tr>
                                <td><strong>{{ Str::limit($up->original_filename, 26) }}</strong><div class="ws-muted">{{ $up->created_at->format('d M Y, H:i') }}</div></td>
                                <td><span class="badge {{ $up->ocr_status }}">{{ $up->ocr_status }}</span></td>
                                <td>{{ $up->applied_at ? 'Applied' : 'Draft' }}</td>
                                <td><a href="{{ route('timetable.show', $up) }}" style="color:var(--brand);font-weight:700;text-decoration:none">Review</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>

<section class="ws-panel">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:10px">
        <div>
            <span class="ws-eyebrow">Active Weekly Schedule</span>
            <h2 style="margin:4px 0 0;font-size:19px">Configured Teaching Periods ({{ $entries->count() }})</h2>
        </div>
        @if($entries->isNotEmpty())
            <form method="post" action="{{ route('rph.weekly.generate') }}" style="margin:0">
                @csrf
                <input type="hidden" name="week_start" value="{{ now()->startOfWeek(\Carbon\Carbon::MONDAY)->toDateString() }}">
                <button class="ws-btn" type="submit">Generate This Week's RPH Drafts</button>
            </form>
        @endif
    </div>

    @if($entries->isEmpty())
        <p class="ws-muted">No active timetable periods yet. Upload a timetable above and click Apply.</p>
    @else
        <div class="ws-table-wrap">
            <table>
                <thead><tr><th>Day</th><th>Time</th><th>Subject</th><th>Class</th><th>Room</th></tr></thead>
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
        </div>
    @endif
</section>
@endsection
