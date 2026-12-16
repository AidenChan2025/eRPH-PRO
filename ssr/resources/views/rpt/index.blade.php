@extends('layouts.workspace')

@section('title', 'RPT 2027 (Annual Plan) · '.$school->name)

@push('styles')
<style>
    .rpt-bar{display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;padding:16px 18px;border:1px solid var(--line);border-radius:14px;background:#fff;margin-bottom:16px}
    .rpt-bar label{display:grid;gap:5px;font-size:12px;font-weight:700;color:#334155}
    .rpt-bar select{min-height:38px;padding:0 12px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;color:var(--ink);font:600 13.5px/1 inherit}
    .rpt-banner{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;padding:18px 22px;border:1px solid #99f6e4;border-radius:14px;background:var(--soft);margin-bottom:16px}
    .rpt-crest{display:flex;align-items:center;gap:14px}
    .rpt-badge{width:46px;height:46px;border-radius:12px;background:var(--brand);color:#fff;display:grid;place-items:center;font:800 19px/1 inherit}
    .holiday-row{background:#fef3c7 !important;color:#92400e;font-weight:700}
    .holiday-row td{border-color:#fde68a}
    .sk-item{margin-bottom:6px}
    .sk-item:last-child{margin-bottom:0}
</style>
@endpush

@section('content')
@php
    $schoolCode = strtoupper((string) ($school->school_code ?: $school->subdomain));
    $ppdLabel = $school->ppd_state ?: trim(implode(', ', array_filter([$school->ppd, $school->state]))) ?: 'Kementerian Pendidikan Malaysia';
@endphp

<div class="ws-heading">
    <div>
        <span class="ws-eyebrow">Built-In 2027 Academic Calendar · Auto-Branded Per School</span>
        <h1>Rancangan Pengajaran Tahunan (RPT 2027)</h1>
        <p class="ws-muted">Automatically aligned to Malaysia's 2027 KPM school holidays (Kumpulan {{ $group }}), populated from DSKP / KP2027, and branded for {{ $school->name }}.</p>
    </div>
    <a class="ws-btn" href="{{ route('rpt.print', ['subject' => $subject, 'year_level' => $yearLevel, 'group' => $group]) }}" target="_blank" rel="noopener">Print Official RPT 2027 PDF</a>
</div>

<form class="rpt-bar" method="get" action="{{ route('rpt.index') }}">
    <label>Subject (Mata Pelajaran)
        <select name="subject">
            @foreach($subjects as $subj)
                <option value="{{ $subj }}" @selected($subj === $subject)>{{ $subj }}</option>
            @endforeach
        </select>
    </label>
    <label>Year (Tahun)
        <select name="year_level">
            @for($y = 1; $y <= 6; $y++)
                <option value="{{ $y }}" @selected($y === $yearLevel)>Tahun {{ $y }}</option>
            @endfor
        </select>
    </label>
    <label>2027 Calendar Group
        <select name="group">
            <option value="B" @selected($group === 'B')>Kumpulan B (Mon–Fri)</option>
            <option value="A" @selected($group === 'A')>Kumpulan A (Sun–Thu)</option>
        </select>
    </label>
    <button class="ws-btn" type="submit">Generate School RPT</button>
</form>

<section class="rpt-banner">
    <div class="rpt-crest">
        <span class="rpt-badge">{{ strtoupper(substr($school->name, 0, 1)) }}</span>
        <div>
            <strong style="font-size:17px;display:block">{{ $school->name }} ({{ $schoolCode }})</strong>
            <span class="ws-muted">{{ $ppdLabel }} · RPT {{ $subject }} · Tahun {{ $yearLevel }} · Sesi Akademik 2027</span>
        </div>
    </div>
    <div style="text-align:right;font-size:12.5px;color:#115e59;font-weight:700">
        <div>{{ $teachingWeeks }} Teaching Weeks · {{ $holidayWeeks }} Holiday Weeks</div>
        <div>Kumpulan {{ $group }} · Auto-Synced</div>
    </div>
</section>

<section class="ws-panel">
    <div class="ws-table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="width:12%">Minggu</th>
                    <th style="width:18%">Tarikh (2027)</th>
                    <th style="width:22%">Tema / Tajuk</th>
                    <th style="width:24%">Standard Kandungan (SK)</th>
                    <th style="width:24%">Standard Pembelajaran (SP)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $row)
                    @if($row['type'] === 'holiday')
                        <tr class="holiday-row">
                            <td>CUTI</td>
                            <td>{{ $row['start'] }} – {{ $row['end'] }}</td>
                            <td colspan="3">🗓 {{ $row['label'] }}</td>
                        </tr>
                    @else
                        <tr>
                            <td><strong>{{ $row['label'] }}</strong></td>
                            <td>{{ $row['start'] }}<br><span class="ws-muted">– {{ $row['end'] }}</span></td>
                            <td>
                                @forelse($row['items']->pluck('theme')->filter()->unique() as $t)
                                    <div class="sk-item"><strong>{{ $t }}</strong></div>
                                @empty
                                    <span class="ws-muted">Ulangkaji / Pentaksiran PBD</span>
                                @endforelse
                            </td>
                            <td>
                                @forelse($row['items'] as $it)
                                    <div class="sk-item">{{ trim(($it->sk_code ? $it->sk_code.' ' : '').$it->title) }}</div>
                                @empty
                                    <span class="ws-muted">—</span>
                                @endforelse
                            </td>
                            <td>
                                @forelse($row['items'] as $it)
                                    <div class="sk-item">{{ trim(($it->sp_code ? $it->sp_code.' ' : '').($it->description ?: $it->title)) }}</div>
                                @empty
                                    <span class="ws-muted">—</span>
                                @endforelse
                            </td>
                        </tr>
                    @endif
                @endforeach
            </tbody>
        </table>
    </div>
</section>
@endsection
