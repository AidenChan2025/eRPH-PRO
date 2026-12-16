<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>RPT 2027 · {{ $school->name }} · {{ $subject }} Tahun {{ $yearLevel }}</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;padding:24px;background:#f8fafc;color:#0f172a;font:12.5px/1.45 Inter,ui-sans-serif,system-ui,sans-serif}
        .toolbar{max-width:980px;margin:0 auto 16px;display:flex;justify-content:space-between;align-items:center}
        .btn{padding:8px 14px;border-radius:8px;border:1px solid #cbd5e1;background:#0f766e;color:#fff;text-decoration:none;font-weight:700;cursor:pointer}
        .btn.secondary{background:#fff;color:#0f172a}
        .sheet{max-width:980px;margin:0 auto;background:#fff;border:1px solid #cbd5e1;padding:28px 32px;border-radius:8px}
        .letterhead{display:flex;align-items:center;justify-content:space-between;gap:16px;border-bottom:2px solid #0f172a;padding-bottom:14px;margin-bottom:18px}
        .crest{display:flex;align-items:center;gap:14px}
        .crest-box{width:54px;height:54px;border-radius:12px;background:#0f766e;color:#fff;display:grid;place-items:center;font:800 22px/1 inherit}
        .letterhead h1{margin:0;font-size:19px}
        .meta{display:grid;grid-template-columns:repeat(2,1fr);gap:6px 20px;margin-bottom:16px;padding:12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px}
        table{width:100%;border-collapse:collapse}
        th,td{border:1px solid #94a3b8;padding:6px 8px;text-align:left;vertical-align:top}
        th{background:#f1f5f9;font-weight:700}
        .holiday{background:#fef3c7;color:#92400e;font-weight:700}
        .sigs{display:grid;grid-template-columns:repeat(2,1fr);gap:36px;margin-top:36px}
        .sig{border-top:1px solid #475569;padding-top:8px}
        @media print{body{background:#fff;padding:0}.toolbar{display:none}.sheet{border:0;margin:0;padding:10px 0;max-width:none}}
    </style>
</head>
<body>
@php
    $schoolCode = strtoupper((string) ($school->school_code ?: $school->subdomain));
    $ppdLabel = $school->ppd_state ?: trim(implode(', ', array_filter([$school->ppd, $school->state]))) ?: 'Kementerian Pendidikan Malaysia';
@endphp
<div class="toolbar">
    <a class="btn secondary" href="{{ route('rpt.index', ['subject' => $subject, 'year_level' => $yearLevel, 'group' => $group]) }}">&larr; Back to RPT 2027</a>
    <button class="btn" type="button" onclick="window.print()">Print / Save Official PDF</button>
</div>
<section class="sheet">
    <div class="letterhead">
        <div class="crest">
            <div class="crest-box">{{ strtoupper(substr($school->name, 0, 1)) }}</div>
            <div>
                <h1>{{ $school->name }}</h1>
                <div>Kod Sekolah: <strong>{{ $schoolCode }}</strong> · {{ $ppdLabel }}</div>
                @if($school->motto)<div><em>“{{ $school->motto }}”</em></div>@endif
            </div>
        </div>
        <div style="text-align:right">
            <strong>RANCANGAN PENGAJARAN TAHUNAN (RPT)</strong><br>
            <span>Sesi Akademik 2027 (Kumpulan {{ $group }})</span>
        </div>
    </div>

    <div class="meta">
        <div><strong>Mata Pelajaran:</strong> {{ $subject }}</div>
        <div><strong>Tahun:</strong> Tahun {{ $yearLevel }}</div>
        <div><strong>Guru Mata Pelajaran:</strong> {{ auth()->user()->name }}</div>
        <div><strong>Jumlah Minggu:</strong> {{ $teachingWeeks }} Minggu PdPc ({{ $holidayWeeks }} Minggu Cuti)</div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:11%">Minggu</th>
                <th style="width:17%">Tarikh (2027)</th>
                <th style="width:20%">Tema / Tajuk</th>
                <th style="width:26%">Standard Kandungan (SK)</th>
                <th style="width:26%">Standard Pembelajaran (SP)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $row)
                @if($row['type'] === 'holiday')
                    <tr class="holiday">
                        <td>CUTI</td>
                        <td>{{ $row['start'] }} – {{ $row['end'] }}</td>
                        <td colspan="3">{{ $row['label'] }}</td>
                    </tr>
                @else
                    <tr>
                        <td><strong>{{ $row['label'] }}</strong></td>
                        <td>{{ $row['start'] }} – {{ $row['end'] }}</td>
                        <td>{{ $row['items']->pluck('theme')->filter()->unique()->implode('; ') ?: 'Ulangkaji / PBD' }}</td>
                        <td>{!! nl2br(e($row['items']->map(fn($it) => trim(($it->sk_code ? $it->sk_code.' ' : '').$it->title))->implode("\n"))) ?: '—' !!}</td>
                        <td>{!! nl2br(e($row['items']->map(fn($it) => trim(($it->sp_code ? $it->sp_code.' ' : '').($it->description ?: $it->title)))->implode("\n"))) ?: '—' !!}</td>
                    </tr>
                @endif
            @endforeach
        </tbody>
    </table>

    <div class="sigs">
        <div class="sig">
            <strong>Disediakan oleh (Guru Mata Pelajaran)</strong><br>
            {{ auth()->user()->name }}<br>
            Tarikh: ______________________
        </div>
        <div class="sig">
            <strong>Disemak &amp; Disahkan oleh (Guru Besar / Pengetua)</strong><br>
            {{ $school->principal_name ?: $school->name }}<br>
            Tarikh: ______________________
        </div>
    </div>
</section>
</body>
</html>
