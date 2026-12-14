<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Review OCR Timetable · {{ $school->name }}</title>
    <link rel="stylesheet" href="{{ asset('css/erph-design-system.css') }}">
    <style>
        :root{--ink:#172033;--muted:#667085;--line:#e5eaf2;--canvas:#f5f7fb;--brand:#0f766e;--brand-dark:#115e59;--soft:#e7f7f3}
        *{box-sizing:border-box}
        body{margin:0;background:var(--canvas);color:var(--ink);font:14px/1.5 Inter,ui-sans-serif,system-ui,sans-serif}
        .top{height:70px;padding:0 28px;display:flex;align-items:center;justify-content:space-between;background:#fff;border-bottom:1px solid var(--line)}
        .main{max-width:1440px;margin:24px auto;padding:0 20px 60px}
        .alert{padding:12px 16px;border-radius:10px;background:var(--soft);color:var(--brand-dark);border:1px solid #99f6e4;margin-bottom:16px;font-weight:600}
        .split{display:grid;grid-template-columns:1fr 1.35fr;gap:18px;align-items:start}
        .panel{border:1px solid var(--line);border-radius:14px;background:#fff;padding:18px}
        .preview-img{width:100%;height:auto;border-radius:8px;border:1px solid var(--line)}
        .btn{display:inline-flex;align-items:center;justify-content:center;min-height:38px;padding:0 14px;border-radius:8px;border:1px solid transparent;background:var(--brand);color:#fff;text-decoration:none;font:600 13px/1 inherit;cursor:pointer}
        .btn.secondary{background:#fff;color:var(--ink);border-color:var(--line)}
        table{width:100%;border-collapse:collapse;margin-top:10px}
        th,td{padding:6px 4px;border-bottom:1px solid var(--line)}
        th{text-align:left;font-size:11px;color:var(--muted);text-transform:uppercase}
        input,select{width:100%;padding:6px 8px;border:1px solid #cbd5e1;border-radius:6px;font:inherit}
        @media(max-width:960px){.split{grid-template-columns:1fr}}
    </style>
</head>
<body>
<header class="top">
    <strong>Review &amp; Apply Timetable OCR · {{ $upload->original_filename }}</strong>
    <a class="btn secondary" href="{{ route('timetable.index') }}">&larr; Back to Timetable</a>
</header>
<main class="main">
    @if(session('status'))
        <div class="alert">{{ session('status') }}</div>
    @endif
    @if($upload->error_message)
        <div class="alert" style="background:#fef3c7;color:#92400e;border-color:#fde68a">{{ $upload->error_message }}</div>
    @endif

    <div class="split">
        <section class="panel">
            <h2 style="margin:0 0 10px;font-size:16px">Archived Source File</h2>
            @if(str_starts_with((string) $upload->mime_type, 'image/'))
                <img class="preview-img" src="{{ route('timetable.image', $upload) }}" alt="Archived timetable photo">
            @else
                <div style="padding:18px;border:1px solid var(--line);border-radius:8px;background:#f8fafc">
                    <strong>{{ $upload->original_filename }}</strong>
                    <div style="color:var(--muted);font-size:12px;margin-top:4px">{{ $upload->mime_type }} · {{ number_format($upload->file_size) }} bytes</div>
                </div>
            @endif
            <p style="color:var(--muted);font-size:12px;margin-top:8px">
                SHA-256: <code>{{ substr($upload->sha256, 0, 16) }}…</code> · Engine: <strong>{{ $upload->ocr_provider ?? 'manual' }}</strong> ({{ $upload->ocr_status }})
            </p>
        </section>

        <section class="panel">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
                <h2 style="margin:0;font-size:16px">Extracted Periods (Verify &amp; Edit)</h2>
                <button class="btn secondary" type="button" onclick="addRow()">+ Add Period</button>
            </div>

            <form method="post" action="{{ route('timetable.apply', $upload) }}">
                @csrf
                <table>
                    <thead>
                        <tr>
                            <th style="width:15%">Day</th>
                            <th style="width:14%">Start</th>
                            <th style="width:14%">End</th>
                            <th style="width:24%">Subject</th>
                            <th style="width:18%">Class</th>
                            <th style="width:11%">Room</th>
                            <th style="width:4%"></th>
                        </tr>
                    </thead>
                    <tbody id="rows-body">
                        @foreach($rows as $i => $row)
                            <tr>
                                <td>
                                    <select name="entries[{{ $i }}][day_of_week]">
                                        @foreach([1=>'Mon',2=>'Tue',3=>'Wed',4=>'Thu',5=>'Fri',6=>'Sat',7=>'Sun'] as $d => $label)
                                            <option value="{{ $d }}" @selected((int)($row['day_of_week'] ?? 1) === $d)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td><input type="time" name="entries[{{ $i }}][start_time]" value="{{ $row['start_time'] ?? '07:40' }}" required></td>
                                <td><input type="time" name="entries[{{ $i }}][end_time]" value="{{ $row['end_time'] ?? '08:10' }}" required></td>
                                <td><input type="text" name="entries[{{ $i }}][subject]" value="{{ $row['subject'] ?? '' }}" placeholder="Bahasa Melayu" required></td>
                                <td><input type="text" name="entries[{{ $i }}][class_name]" value="{{ $row['class_name'] ?? '' }}" placeholder="5 Bestari" required></td>
                                <td><input type="text" name="entries[{{ $i }}][room]" value="{{ $row['room'] ?? '' }}" placeholder="Room"></td>
                                <td><button type="button" onclick="this.closest('tr').remove()" style="border:0;background:none;color:#dc2626;cursor:pointer;font-weight:700">&times;</button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div style="margin-top:16px;display:flex;justify-content:flex-end;gap:10px">
                    <button class="btn" type="submit">Apply &amp; Activate Timetable</button>
                </div>
            </form>
        </section>
    </div>
</main>
<script>
let nextIndex = {{ count($rows) }};
function addRow() {
    const tbody = document.getElementById('rows-body');
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td><select name="entries[${nextIndex}][day_of_week]">
            <option value="1">Mon</option><option value="2">Tue</option><option value="3">Wed</option>
            <option value="4">Thu</option><option value="5">Fri</option><option value="6">Sat</option><option value="7">Sun</option>
        </select></td>
        <td><input type="time" name="entries[${nextIndex}][start_time]" value="08:10" required></td>
        <td><input type="time" name="entries[${nextIndex}][end_time]" value="08:40" required></td>
        <td><input type="text" name="entries[${nextIndex}][subject]" placeholder="Subject" required></td>
        <td><input type="text" name="entries[${nextIndex}][class_name]" placeholder="Class" required></td>
        <td><input type="text" name="entries[${nextIndex}][room]" placeholder="Room"></td>
        <td><button type="button" onclick="this.closest('tr').remove()" style="border:0;background:none;color:#dc2626;cursor:pointer;font-weight:700">&times;</button></td>
    `;
    tbody.appendChild(tr);
    nextIndex++;
}
</script>
</body>
</html>
