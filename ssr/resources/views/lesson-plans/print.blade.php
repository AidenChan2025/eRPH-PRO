<!doctype html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>RPH · {{ $school->name }}</title>
    <link rel="stylesheet" href="{{ asset('css/erph-design-system.css') }}">
    <style>
        *{box-sizing:border-box}body{margin:0;background:#eef1f4;color:#182230;font:12px/1.4 Arial, sans-serif}.toolbar{position:sticky;top:0;z-index:2;display:flex;justify-content:space-between;align-items:center;padding:12px max(18px,calc((100vw - 980px)/2));background:#fff;border-bottom:1px solid #cbd2da}.toolbar strong{font-size:14px}.print-button{border:0;background:#1f4e78;color:#fff;padding:10px 16px;font-weight:700;cursor:pointer}.sheet{max-width:980px;margin:22px auto;padding:28px;background:#fff;border:1px solid #cbd2da}.masthead{text-align:center;padding:0 0 12px;border-bottom:2px solid #1f2937}.masthead h1{margin:0;font-size:19px;letter-spacing:.04em}.masthead p{margin:4px 0 0;font-weight:700}.masthead .school{font-size:14px}.meta{display:grid;grid-template-columns:repeat(6,1fr);margin-top:14px;border-top:1px solid #1f2937;border-left:1px solid #1f2937}.meta-cell{min-height:48px;padding:6px 8px;border-right:1px solid #1f2937;border-bottom:1px solid #1f2937}.meta-cell.wide{grid-column:span 2}.label{display:block;margin-bottom:3px;color:#475569;font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.04em}.meta-value{font-weight:600;min-height:16px}.section{margin-top:12px;border:1px solid #1f2937;break-inside:avoid}.section-title{margin:0;padding:6px 9px;background:#e9eef3;border-bottom:1px solid #1f2937;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.035em}.rows{display:grid;grid-template-columns:190px 1fr}.row{display:contents}.key,.value{min-height:32px;padding:7px 9px;border-bottom:1px solid #cbd2da}.key{background:#f7f8fa;border-right:1px solid #cbd2da;font-weight:700}.rows .row:last-child .key,.rows .row:last-child .value{border-bottom:0}.value{white-space:pre-wrap;overflow-wrap:anywhere}.value.tall{min-height:74px}.blank{color:#64748b}.assessment-grid{display:grid;grid-template-columns:repeat(3,1fr);border-left:1px solid #cbd2da}.assessment-cell{min-height:64px;padding:7px 9px;border-right:1px solid #cbd2da}.assessment-cell .value{border:0;padding:0;min-height:34px}.signoff{display:grid;grid-template-columns:1fr 1fr;gap:34px;margin-top:24px;break-inside:avoid}.sign{padding-top:42px;text-align:center}.sign-line{border-top:1px solid #1f2937;padding-top:5px}.footer{display:flex;justify-content:space-between;margin-top:14px;padding-top:7px;border-top:1px solid #cbd2da;color:#475569;font-size:10px}@page{size:A4 portrait;margin:12mm}@media print{body{background:#fff}.toolbar{display:none}.sheet{max-width:none;margin:0;padding:0;border:0}.section,.meta,.masthead,.signoff{break-inside:avoid}}@media(max-width:680px){.sheet{margin:10px;padding:12px}.meta{grid-template-columns:repeat(2,1fr)}.meta-cell.wide{grid-column:span 2}.rows{grid-template-columns:120px 1fr}.assessment-grid{grid-template-columns:1fr}.assessment-cell{border-bottom:1px solid #cbd2da}.signoff{gap:14px}}
    </style>
</head>
<body>
<div class="toolbar no-print"><strong>RPH · {{ $school->name }}</strong><button class="print-button" type="button" onclick="window.print()">Cetak RPH</button></div>
<main class="sheet">
    @php($content = $version->content ?? [])
    @php($lessonDay = $lessonPlan->lesson_date?->locale('ms')->translatedFormat('l') ?? '—')
    <header class="masthead"><p class="school">{{ $school->name }}</p><h1>RANCANGAN PENGAJARAN HARIAN</h1><p>KPM · REKOD PENGAJARAN DAN PEMBELAJARAN</p></header>
    <section class="meta" aria-label="Maklumat pengajaran">
        <div class="meta-cell"><span class="label">Minggu</span><div class="meta-value">{{ $content['week_no'] ?? '—' }}</div></div>
        <div class="meta-cell"><span class="label">Tarikh</span><div class="meta-value">{{ $lessonPlan->lesson_date?->format('d/m/Y') ?? '—' }}</div></div>
        <div class="meta-cell"><span class="label">Hari</span><div class="meta-value">{{ $lessonDay }}</div></div>
        <div class="meta-cell"><span class="label">Masa</span><div class="meta-value">{{ !empty($content['start_time']) ? substr($content['start_time'],0,5) : '—' }} – {{ !empty($content['end_time']) ? substr($content['end_time'],0,5) : '—' }}</div></div>
        <div class="meta-cell"><span class="label">Kelas</span><div class="meta-value">{{ $lessonPlan->class_name }}</div></div>
        <div class="meta-cell"><span class="label">Mata Pelajaran</span><div class="meta-value">{{ $lessonPlan->subject }}</div></div>
        <div class="meta-cell wide"><span class="label">Nama Guru</span><div class="meta-value">{{ $teacher->user->name }}</div></div>
        <div class="meta-cell wide"><span class="label">Semester / Tahun</span><div class="meta-value">{{ $content['semester'] ?? '—' }}</div></div>
    </section>
    @if($lessonPlan->is_relief)<section class="section"><h2 class="section-title">Hari Gantian / Relief Class</h2><div class="rows"><div class="row"><div class="key">Sebab</div><div class="value">{{ $lessonPlan->relief_reason ?: 'Kelas gantian' }}</div></div></div></section>@endif
    <section class="section"><h2 class="section-title">Perancangan Kurikulum</h2><div class="rows">
        <div class="row"><div class="key">Tema / Tajuk</div><div class="value">{{ $content['topic'] ?? $content['title'] ?? '—' }}{{ !empty($content['subtitle']) ? ' / '.$content['subtitle'] : '' }}</div></div>
        <div class="row"><div class="key">Standard Kandungan (SK)</div><div class="value">{{ $content['content_standard'] ?? '—' }}</div></div>
        <div class="row"><div class="key">Standard Pembelajaran / TP</div><div class="value">{{ $content['standards'] ?? '—' }}</div></div>
        <div class="row"><div class="key">Objektif Pembelajaran</div><div class="value">{{ $content['objectives'] ?? '—' }}</div></div>
        <div class="row"><div class="key">Kriteria Kejayaan</div><div class="value">{{ $content['learning_outcomes'] ?? '—' }}</div></div>
    </div></section>
    <section class="section"><h2 class="section-title">Aktiviti Pengajaran dan Pembelajaran (PdP)</h2><div class="rows">
        <div class="row"><div class="key">Set Induksi / Aktiviti</div><div class="value tall">{{ $content['activities'] ?? $content['activity_main'] ?? '—' }}</div></div>
        <div class="row"><div class="key">Aktiviti Utama</div><div class="value tall">{{ $content['activity_main'] ?? '—' }}</div></div>
        <div class="row"><div class="key">Penutup</div><div class="value">{{ $content['activity_closing'] ?? '—' }}</div></div>
        <div class="row"><div class="key">BBM / Sumber</div><div class="value">{{ $content['materials'] ?? '—' }}</div></div>
        <div class="row"><div class="key">EMK · PAK21 · KBAT</div><div class="value">{{ $content['emk'] ?? '—' }} · {{ $content['pak21'] ?? '—' }} · {{ $content['kbat'] ?? '—' }}</div></div>
    </div></section>
    <section class="section"><h2 class="section-title">Pentaksiran Bilik Darjah (PBD)</h2><div class="assessment-grid">
        <div class="assessment-cell"><span class="label">Kaedah / Instrumen</span><div class="value">{{ $content['assessment'] ?? '—' }}</div></div>
        <div class="assessment-cell"><span class="label">Bertulis / Lisan</span><div class="value">{{ $content['assessment_written'] ?? '—' }} / {{ $content['assessment_oral'] ?? '—' }}</div></div>
        <div class="assessment-cell"><span class="label">Pemerhatian / TP</span><div class="value">{{ $content['assessment_observation'] ?? $content['standards'] ?? '—' }}</div></div>
    </div><div class="rows"><div class="row"><div class="key">Nilai / Sivik</div><div class="value">{{ $content['moral_values'] ?? $content['civic_value'] ?? '—' }}{{ !empty($content['civic_topic']) ? ' · '.$content['civic_topic'] : '' }}</div></div><div class="row"><div class="key">Pengayaan / Pemulihan</div><div class="value">{{ $content['enrichment'] ?? '—' }} / {{ $content['remedial'] ?? '—' }}</div></div></div></section>
    <section class="section"><h2 class="section-title">Refleksi dan Impak</h2><div class="rows">
        <div class="row"><div class="key">Kehadiran</div><div class="value">{{ $content['attendance_present'] ?? '—' }} / {{ $content['attendance_total'] ?? '—' }} orang hadir</div></div>
        <div class="row"><div class="key">Refleksi / Impak</div><div class="value tall">{{ $content['reflection'] ?? '—' }}</div></div>
        <div class="row"><div class="key">Catatan / Intervensi</div><div class="value">{{ $content['intervention_reason'] ?? $content['notes'] ?? '—' }}</div></div>
    </div></section>
    <section class="signoff"><div class="sign"><div class="sign-line">Tandatangan Guru / Tarikh</div></div><div class="sign"><div class="sign-line">Semakan / Pengesahan Ketua Panitia atau Pentadbir / Tarikh</div></div></section>
    <footer class="footer"><span>Status: {{ ucfirst($lessonPlan->status) }} · Versi {{ $version->version }}</span><span>Rancangan Pengajaran Harian</span></footer>
</main>
</body>
</html>
