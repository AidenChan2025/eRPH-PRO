@extends('layouts.workspace')

@section('title', 'Write Weekly RPH · '.$school->name)

@push('styles')
<style>
    .rph-week-bar{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:14px 18px;border:1px solid var(--line);border-radius:14px;background:#fff;margin-bottom:16px}
    .day-tabs{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:8px;margin-bottom:16px}
    button.day-tab{padding:11px 12px;border:1px solid #cbd5e1;border-radius:12px;background:#ffffff !important;color:#0f172a !important;cursor:pointer;text-align:left;transition:.15s;font:inherit;box-shadow:0 2px 6px rgba(15,23,42,.04)}
    button.day-tab:hover{border-color:#0f766e;background:#f0fdfa !important;color:#0f172a !important}
    button.day-tab.active{border-color:#0f766e;background:#0f766e !important;color:#ffffff !important;box-shadow:0 6px 16px rgba(15,118,110,.22)}
    button.day-tab strong{display:block;font-size:13.5px;color:#0f172a}
    button.day-tab.active strong{color:#ffffff}
    button.day-tab small{display:flex;justify-content:space-between;align-items:center;margin-top:4px;font-size:11.5px;color:#64748b}
    button.day-tab.active small{color:#ccfbf1}
    .day-badge{padding:2px 8px;border-radius:999px;background:#e2e8f0;color:#334155;font-weight:700;font-size:10.5px}
    button.day-tab.active .day-badge{background:rgba(255,255,255,.22);color:#ffffff}
    .day-badge.done{background:#ccfbf1;color:#115e59}
    button.day-tab.active .day-badge.done{background:#ffffff;color:#0f766e}

    .day-pane{display:none;gap:14px;flex-direction:column}
    .day-pane.active{display:flex}

    .period-card{border:1px solid var(--line);border-radius:14px;background:#fff;overflow:hidden;box-shadow:0 4px 16px rgba(15,23,42,.035)}
    .period-head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:13px 16px;background:#f8fafc;border-bottom:1px solid var(--line);cursor:pointer}
    .period-head-left{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
    .period-num{padding:3px 9px;border-radius:7px;background:var(--brand);color:#fff;font-size:11.5px;font-weight:800}
    .period-meta{font-size:13.5px;font-weight:700;color:var(--ink)}
    .period-sub{font-size:12px;color:var(--muted)}
    .period-head-right{display:flex;align-items:center;gap:6px;flex-wrap:wrap}
    button.lang-pill{padding:5px 10px;border-radius:7px;border:1px solid #cbd5e1;background:#ffffff !important;color:#334155 !important;font:700 11.5px/1 inherit;cursor:pointer}
    button.lang-pill:hover{border-color:#0f766e;color:#0f766e !important}
    button.lang-pill.active{background:#0f766e !important;color:#ffffff !important;border-color:#0f766e}
    .period-body{padding:18px}
    .period-card.is-collapsed .period-body{display:none}
    .period-card.is-collapsed .period-head{border-bottom:0}

    .rph-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
    .rph-field{display:flex;flex-direction:column;gap:5px;min-width:0}
    .rph-field.full{grid-column:1 / -1}
    .rph-field label{font-size:12px;font-weight:700;color:#334155}
    .rph-field input,.rph-field select,.rph-field textarea{width:100%;padding:9px 11px;border:1px solid #cbd5e1;border-radius:8px;font:13.5px/1.45 inherit;background:#fff;color:var(--ink)}
    .rph-field textarea{min-height:76px;resize:vertical}
    .rph-field input:focus,.rph-field select:focus,.rph-field textarea:focus{outline:2px solid rgba(15,118,110,.2);border-color:var(--brand)}
    .pill-row{display:flex;gap:6px;flex-wrap:wrap;margin-top:4px}
    button.quick-pill{padding:5px 10px;border-radius:999px;border:1px solid #99f6e4;background:#f0fdfa !important;color:#115e59 !important;font:600 11.5px/1.2 inherit;cursor:pointer}
    button.quick-pill:hover{background:#ccfbf1 !important}
    .card-foot{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-top:14px;padding-top:12px;border-top:1px solid var(--line)}
    .autosave-tag{font-size:11.5px;color:var(--muted);font-weight:600}
    @media(max-width:760px){.day-tabs{grid-template-columns:repeat(2,minmax(0,1fr))}.rph-grid{grid-template-columns:1fr}.rph-field.full{grid-column:auto}}
</style>
@endpush

@section('content')
@php
    $prevWeek = $weekStart->copy()->subWeek();
    $nextWeek = $weekStart->copy()->addWeek();
    $schoolType = strtoupper((string) ($school->school_type ?? 'SK'));
    $days = [
        1 => ['en' => 'Monday', 'ms' => 'Isnin', 'zh' => '星期一', 'date' => $weekStart->copy()],
        2 => ['en' => 'Tuesday', 'ms' => 'Selasa', 'zh' => '星期二', 'date' => $weekStart->copy()->addDays(1)],
        3 => ['en' => 'Wednesday', 'ms' => 'Rabu', 'zh' => '星期三', 'date' => $weekStart->copy()->addDays(2)],
        4 => ['en' => 'Thursday', 'ms' => 'Khamis', 'zh' => '星期四', 'date' => $weekStart->copy()->addDays(3)],
        5 => ['en' => 'Friday', 'ms' => 'Jumaat', 'zh' => '星期五', 'date' => $weekStart->copy()->addDays(4)],
    ];
    $plansByDate = $weekPlans->groupBy(fn ($p) => $p->lesson_date->toDateString());
    $entriesByDay = $timetableEntries->groupBy('day_of_week');
@endphp

<div class="ws-heading">
    <div>
        <span class="ws-eyebrow">Week {{ $weekStart->isoWeek() }} · {{ $weekStart->format('d M Y') }} – {{ $weekEnd->format('d M Y') }}</span>
        <h1>Weekly RPH Studio</h1>
        <p class="ws-muted">Switch Mon–Fri tabs to write from Period 1 to the last period. Labels auto-adapt to BM, English, 中文, or தமிழ் based on subject &amp; school type ({{ $schoolType }}).</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a class="ws-btn secondary" href="{{ route('rph.weekly.print', ['week_start' => $weekStart->toDateString()]) }}" target="_blank" rel="noopener">Print Weekly PDF</a>
        <a class="ws-btn secondary" href="{{ route('rph.weekly', ['week_start' => $weekStart->toDateString()]) }}">Weekly Overview</a>
    </div>
</div>

<div class="rph-week-bar">
    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
        <a class="ws-btn secondary" href="{{ route('rph.create', ['week_start' => $prevWeek->toDateString()]) }}">&larr; Prev</a>
        @php
            $yearStartMonday = \Carbon\Carbon::create($weekStart->year, 1, 1)->startOfWeek(\Carbon\Carbon::MONDAY);
            if ($yearStartMonday->year < $weekStart->year) {
                $yearStartMonday->addWeek();
            }
            $currentWeekNo = $weekStart->isoWeek();
        @endphp
        <select aria-label="Select school week" onchange="window.location.href=this.value" style="min-height:38px;padding:0 12px;border:1px solid #cbd5e1;border-radius:9px;background:#fff;color:#0f172a;font:700 13px/1 inherit;cursor:pointer">
            @for($w = 1; $w <= 52; $w++)
                @php
                    $wStart = $yearStartMonday->copy()->addWeeks($w - 1);
                    $wEnd = $wStart->copy()->addDays(4);
                    $isSelected = $wStart->toDateString() === $weekStart->toDateString() || $w === $currentWeekNo;
                @endphp
                <option value="{{ route('rph.create', ['week_start' => $wStart->toDateString()]) }}" @selected($isSelected)>
                    Minggu {{ $w }} / 第 {{ $w }} 周 ({{ $wStart->format('d M') }} – {{ $wEnd->format('d M Y') }})
                </option>
            @endfor
        </select>
        <a class="ws-btn secondary" href="{{ route('rph.create', ['week_start' => $nextWeek->toDateString()]) }}">Next &rarr;</a>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <form method="post" action="{{ route('rph.weekly.clone') }}" style="margin:0">
            @csrf
            <input type="hidden" name="source_week_start" value="{{ $prevWeek->toDateString() }}">
            <input type="hidden" name="target_week_start" value="{{ $weekStart->toDateString() }}">
            <button class="ws-btn secondary" type="submit">Clone Previous Week</button>
        </form>
        <form method="post" action="{{ route('rph.weekly.submit') }}" style="margin:0">
            @csrf
            <input type="hidden" name="week_start" value="{{ $weekStart->toDateString() }}">
            <button class="ws-btn" type="submit">Batch Submit Week</button>
        </form>
    </div>
</div>

<div class="day-tabs" role="tablist" aria-label="Monday to Friday tabs">
    @foreach($days as $dayNum => $d)
        @php
            $dStr = $d['date']->toDateString();
            $dayPlans = $plansByDate->get($dStr, collect());
            $daySlots = $entriesByDay->get($dayNum, collect());
            $totalCount = max($dayPlans->count(), $daySlots->count(), 1);
            $doneCount = $dayPlans->count();
        @endphp
        <button type="button" class="day-tab {{ $dayNum === 1 ? 'active' : '' }}" data-day-tab="{{ $dayNum }}">
            <strong>{{ $d['ms'] }} · {{ $d['zh'] }}</strong>
            <small>
                <span>{{ $d['date']->format('d M') }}</span>
                <span class="day-badge {{ $doneCount >= $totalCount && $doneCount > 0 ? 'done' : '' }}" data-day-progress="{{ $dayNum }}">{{ $doneCount }}/{{ $totalCount }}</span>
            </small>
        </button>
    @endforeach
</div>

@foreach($days as $dayNum => $d)
    @php
        $dStr = $d['date']->toDateString();
        $dayPlans = $plansByDate->get($dStr, collect());
        $daySlots = $entriesByDay->get($dayNum, collect());
        $cards = collect();

        foreach ($dayPlans as $p) {
            $ver = $p->versions->firstWhere('version', $p->current_version) ?? $p->versions->sortByDesc('version')->first();
            $c = is_array($ver?->content) ? $ver->content : [];
            $cards->push([
                'saved' => true,
                'plan_id' => $p->id,
                'status' => $p->status,
                'subject' => $p->subject,
                'class_name' => $p->class_name,
                'start_time' => $c['start_time'] ?? '07:40',
                'end_time' => $c['end_time'] ?? '08:40',
                'title' => $c['title'] ?? '',
                'content_standard' => $c['content_standard'] ?? '',
                'standards' => $c['standards'] ?? '',
                'objectives' => $c['objectives'] ?? '',
                'activities' => $c['activities'] ?? '',
                'assessment' => $c['assessment'] ?? '',
                'reflection' => $c['reflection'] ?? '',
                'emk' => $c['emk'] ?? '',
                'pak21' => $c['pak21'] ?? '',
            ]);
        }

        foreach ($daySlots as $slot) {
            $already = $cards->first(fn ($x) => mb_strtolower($x['subject']) === mb_strtolower($slot->subject) && mb_strtolower($x['class_name']) === mb_strtolower($slot->class_name) && $x['start_time'] === $slot->start_time);
            if (! $already) {
                $cards->push([
                    'saved' => false,
                    'plan_id' => null,
                    'status' => 'new',
                    'subject' => $slot->subject,
                    'class_name' => $slot->class_name,
                    'start_time' => $slot->start_time,
                    'end_time' => $slot->end_time,
                    'title' => '',
                    'content_standard' => '',
                    'standards' => '',
                    'objectives' => '',
                    'activities' => '',
                    'assessment' => '',
                    'reflection' => '',
                    'emk' => '',
                    'pak21' => '',
                ]);
            }
        }

        if ($cards->isEmpty()) {
            $cards->push([
                'saved' => false, 'plan_id' => null, 'status' => 'new',
                'subject' => '', 'class_name' => '', 'start_time' => '07:40', 'end_time' => '08:40',
                'title' => '', 'content_standard' => '', 'standards' => '', 'objectives' => '',
                'activities' => '', 'assessment' => '', 'reflection' => '', 'emk' => '', 'pak21' => '',
            ]);
        }

        $cards = $cards->sortBy('start_time')->values();
        $firstUnfinishedIdx = $cards->search(fn ($c) => ! $c['saved']);
        if ($firstUnfinishedIdx === false) { $firstUnfinishedIdx = 0; }
    @endphp

    <section class="day-pane {{ $dayNum === 1 ? 'active' : '' }}" data-day-pane="{{ $dayNum }}" data-day-date="{{ $dStr }}">
        @foreach($cards as $idx => $card)
            @php $collapsed = $idx !== $firstUnfinishedIdx; @endphp
            <article class="period-card {{ $collapsed ? 'is-collapsed' : '' }}" data-period-card data-day="{{ $dayNum }}" data-school-type="{{ $schoolType }}">
                <div class="period-head" data-toggle-card>
                    <div class="period-head-left">
                        <span class="period-num">P{{ $idx + 1 }}</span>
                        <span class="period-meta">{{ $card['start_time'] }}–{{ $card['end_time'] }} · {{ $card['subject'] ?: 'New Subject' }} · {{ $card['class_name'] ?: 'Class' }}</span>
                        <span class="period-sub">{{ $card['saved'] ? 'Saved ('.ucfirst($card['status']).') ✓' : 'Draft / Unfilled' }}</span>
                    </div>
                    <div class="period-head-right" onclick="event.stopPropagation()">
                        <button type="button" class="lang-pill" data-lang-btn="ms">BM</button>
                        <button type="button" class="lang-pill" data-lang-btn="en">EN</button>
                        <button type="button" class="lang-pill" data-lang-btn="zh">中文</button>
                        <button type="button" class="lang-pill" data-lang-btn="ta">தமிழ்</button>
                        <button type="button" class="ws-btn secondary" style="min-height:28px;padding:0 10px;font-size:11.5px" data-copy-parallel>Copy to Parallel Class</button>
                    </div>
                </div>

                <div class="period-body">
                    <form method="post" action="{{ route('rph.store') }}" class="rph-card-form">
                        @csrf
                        <input type="hidden" name="lesson_date" value="{{ $dStr }}">
                        <input type="hidden" name="week_no" value="{{ $weekStart->isoWeek() }}">
                        <div class="rph-grid">
                            @if($assignments->isNotEmpty())
                                <div class="rph-field full">
                                    <label>Class &amp; Subject Assignment</label>
                                    <select name="assignment_id">
                                        <option value="">Choose your assignment</option>
                                        @foreach($assignments as $asg)
                                            <option value="{{ $asg->id }}">{{ $asg->subject }} · {{ $asg->schoolClass?->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                            <div class="rph-field">
                                <label data-i18n="subject">Subject</label>
                                <input type="text" name="subject" value="{{ $card['subject'] }}" placeholder="e.g. Bahasa Melayu / English / 华文 / Matematik" required data-subject-input>
                            </div>
                            <div class="rph-field">
                                <label data-i18n="class_name">Class / Year</label>
                                <input type="text" name="class_name" value="{{ $card['class_name'] }}" placeholder="e.g. 5 Bestari / 4A" required>
                            </div>
                            <div class="rph-field">
                                <label data-i18n="start_time">Start Time</label>
                                <input type="time" name="start_time" value="{{ $card['start_time'] }}">
                            </div>
                            <div class="rph-field">
                                <label data-i18n="end_time">End Time</label>
                                <input type="time" name="end_time" value="{{ $card['end_time'] }}">
                            </div>
                            <div class="rph-field full">
                                <label data-i18n="title">Lesson Title / Topic</label>
                                <input type="text" name="title" value="{{ $card['title'] }}" placeholder="Topic / Tajuk / 课题" required>
                            </div>
                            <div class="rph-field">
                                <label data-i18n="content_standard">Content Standard (SK)</label>
                                <textarea name="content_standard">{{ $card['content_standard'] }}</textarea>
                            </div>
                            <div class="rph-field">
                                <label data-i18n="standards">Learning Standard (SP)</label>
                                <textarea name="standards">{{ $card['standards'] }}</textarea>
                            </div>
                            <div class="rph-field full">
                                <label data-i18n="objectives">Learning Objectives</label>
                                <textarea name="objectives">{{ $card['objectives'] }}</textarea>
                            </div>
                            <div class="rph-field full">
                                <label data-i18n="activities">Teaching &amp; Learning Activities (PdPc)</label>
                                <textarea name="activities">{{ $card['activities'] }}</textarea>
                            </div>
                            <div class="rph-field">
                                <label data-i18n="assessment">Assessment / PBD</label>
                                <input type="text" name="assessment" value="{{ $card['assessment'] }}">
                            </div>
                            <div class="rph-field">
                                <label data-i18n="emk">EMK / PAK21</label>
                                <input type="text" name="emk" value="{{ $card['emk'] }}">
                            </div>
                            <div class="rph-field full">
                                <label data-i18n="reflection">Reflection / Impact</label>
                                <textarea name="reflection" data-reflection-input>{{ $card['reflection'] }}</textarea>
                                <div class="pill-row" data-reflection-pills></div>
                            </div>
                        </div>
                        <div class="card-foot">
                            <span class="autosave-tag" data-autosave-status>Auto-save ready (2s debounce)</span>
                            <div style="display:flex;gap:8px;flex-wrap:wrap">
                                @if($card['plan_id'])
                                    <a class="ws-btn secondary" href="{{ route('rph.print', $card['plan_id']) }}" target="_blank" rel="noopener">Print Single RPH</a>
                                @endif
                                <button class="ws-btn" type="submit" data-i18n="save_btn">Save Draft RPH</button>
                            </div>
                        </div>
                    </form>
                </div>
            </article>
        @endforeach
    </section>
@endforeach
@endsection

@push('scripts')
<script>
(function () {
    const I18N = {
        ms: {
            subject: 'Mata Pelajaran', class_name: 'Kelas / Tahun', start_time: 'Masa Mula', end_time: 'Masa Tamat',
            title: 'Tajuk / Tema', content_standard: 'Standard Kandungan (SK)', standards: 'Standard Pembelajaran (SP)',
            objectives: 'Objektif Pembelajaran', activities: 'Aktiviti PdPc', assessment: 'Pentaksiran Bilik Darjah (PBD)',
            emk: 'EMK / PAK21', reflection: 'Refleksi / Impak', save_btn: 'Simpan Draf RPH',
            pills: [
                '__/30 murid mencapai objektif PdPc. __ murid diberi bimbingan.',
                'PdPc ditangguhkan kerana aktiviti sekolah / cuti umum.',
                'Semua murid melibatkan diri secara aktif dalam aktiviti PAK21.'
            ]
        },
        en: {
            subject: 'Subject', class_name: 'Class / Year', start_time: 'Start Time', end_time: 'End Time',
            title: 'Lesson Title / Topic', content_standard: 'Content Standard (CS)', standards: 'Learning Standard (LS)',
            objectives: 'Learning Objectives', activities: 'Teaching & Learning Activities', assessment: 'Classroom Assessment (PBD)',
            emk: 'CCE / PAK21', reflection: 'Reflection / Impact', save_btn: 'Save Draft RPH',
            pills: [
                '__/30 pupils achieved the learning objectives. __ pupils given guidance.',
                'Lesson postponed due to school programme / public holiday.',
                'Pupils participated actively in group activities.'
            ]
        },
        zh: {
            subject: '科目', class_name: '班级 / 年级', start_time: '开始时间', end_time: '结束时间',
            title: '课题 / 单元', content_standard: '内容标准 (SK)', standards: '学习标准 (SP)',
            objectives: '学习目标', activities: '教学活动 (PdPc)', assessment: '课堂评估 (PBD)',
            emk: '跨课程元素 (EMK) / 21世纪教学', reflection: '教学反思', save_btn: '保存教案草稿',
            pills: [
                '__/30 位学生达标，__ 位学生进行课后辅导。',
                '因学校活动/公共假期，本堂课顺延。',
                '学生积极参与分组讨论与课堂互动。'
            ]
        },
        ta: {
            subject: 'பாடம்', class_name: 'வகுப்பு / ஆண்டு', start_time: 'தொடக்க நேரம்', end_time: 'முடிவு நேரம்',
            title: 'தலைப்பு', content_standard: 'உள்ளடக்கத் தரம்', standards: 'கற்றல் தரம்',
            objectives: 'கற்றல் நோக்கம்', activities: 'கற்றல் கற்பித்தல் நடவடிக்கைகள்', assessment: 'மதிப்பீடு (PBD)',
            emk: 'விரவி வரும் கூறுகள் / PAK21', reflection: 'சிந்தனை மீட்சி', save_btn: 'வரைவைச் சேமி',
            pills: [
                '__/30 மாணவர்கள் கற்றல் நோக்கத்தை அடைந்தனர். __ மாணவர்களுக்கு வழிகாட்டல் வழங்கப்பட்டது.',
                'பள்ளி நிகழ்வு காரணமாகப் பாடம் ஒத்திவைக்கப்பட்டது.'
            ]
        }
    };

    function inferLang(subject, schoolType) {
        const s = (subject || '').toLowerCase();
        if (/[\u4e00-\u9fff]|华文|中文|chinese|bc\b/.test(s)) return 'zh';
        if (/[\u0b80-\u0bff]|tamil|bt\b/.test(s)) return 'ta';
        if (/english|bi\b|dlp/.test(s)) return 'en';
        if (/bahasa melayu|bm\b|sejarah/.test(s)) return 'ms';
        if (schoolType === 'SJKC') return 'zh';
        if (schoolType === 'SJKT') return 'ta';
        return 'ms';
    }

    function applyLang(card, lang) {
        const dict = I18N[lang] || I18N.ms;
        card.setAttribute('data-active-lang', lang);
        card.querySelectorAll('[data-lang-btn]').forEach(b => b.classList.toggle('active', b.getAttribute('data-lang-btn') === lang));
        card.querySelectorAll('[data-i18n]').forEach(el => {
            const k = el.getAttribute('data-i18n');
            if (dict[k]) el.textContent = dict[k];
        });
        const pillBox = card.querySelector('[data-reflection-pills]');
        const refl = card.querySelector('[data-reflection-input]');
        if (pillBox && refl) {
            pillBox.innerHTML = '';
            dict.pills.forEach(text => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'quick-pill';
                btn.textContent = '+ ' + text;
                btn.addEventListener('click', () => {
                    refl.value = refl.value ? refl.value + '\n' + text : text;
                    refl.dispatchEvent(new Event('input', { bubbles: true }));
                });
                pillBox.appendChild(btn);
            });
        }
    }

    // Day tabs switching
    document.querySelectorAll('[data-day-tab]').forEach(tab => {
        tab.addEventListener('click', () => {
            const day = tab.getAttribute('data-day-tab');
            document.querySelectorAll('[data-day-tab]').forEach(t => t.classList.toggle('active', t === tab));
            document.querySelectorAll('[data-day-pane]').forEach(p => p.classList.toggle('active', p.getAttribute('data-day-pane') === day));
        });
    });

    function initCard(card) {
        const schoolType = card.getAttribute('data-school-type') || 'SK';
        const subjInput = card.querySelector('[data-subject-input]');
        applyLang(card, inferLang(subjInput ? subjInput.value : '', schoolType));

        if (subjInput) {
            subjInput.addEventListener('input', () => {
                applyLang(card, inferLang(subjInput.value, schoolType));
            });
        }

        card.querySelectorAll('[data-lang-btn]').forEach(btn => {
            btn.addEventListener('click', () => applyLang(card, btn.getAttribute('data-lang-btn')));
        });

        const head = card.querySelector('[data-toggle-card]');
        if (head) {
            head.addEventListener('click', () => card.classList.toggle('is-collapsed'));
        }

        // Copy to Parallel Class (inherits SK/SP/Objectives/Activities/Assessment, clears Reflection!)
        const copyBtn = card.querySelector('[data-copy-parallel]');
        if (copyBtn) {
            copyBtn.addEventListener('click', () => {
                const targetClass = prompt('Enter parallel class name (e.g. 5B / 4C):');
                if (!targetClass || !targetClass.trim()) return;
                const clone = card.cloneNode(true);
                clone.classList.remove('is-collapsed');
                const clsInput = clone.querySelector('input[name="class_name"]');
                if (clsInput) clsInput.value = targetClass.trim();
                const reflInput = clone.querySelector('textarea[name="reflection"]');
                if (reflInput) reflInput.value = ''; // Always clear reflection for parallel class!
                const meta = clone.querySelector('.period-meta');
                if (meta) meta.textContent = 'Parallel · ' + (clone.querySelector('input[name="subject"]')?.value || 'Subject') + ' · ' + targetClass.trim();
                const sub = clone.querySelector('.period-sub');
                if (sub) sub.textContent = 'Copied (Reflection cleared)';
                card.parentNode.insertBefore(clone, card.nextSibling);
                initCard(clone);
            });
        }

        // 2-second debounced auto-save draft to browser storage
        let timer = null;
        const statusEl = card.querySelector('[data-autosave-status]');
        card.addEventListener('input', () => {
            if (statusEl) statusEl.textContent = 'Editing...';
            clearTimeout(timer);
            timer = setTimeout(() => {
                const fd = new FormData(card.querySelector('form'));
                const key = 'erph_draft_' + (fd.get('lesson_date') || '') + '_' + (fd.get('subject') || '') + '_' + (fd.get('class_name') || '');
                try { localStorage.setItem(key, JSON.stringify(Object.fromEntries(fd.entries()))); } catch {}
                if (statusEl) statusEl.textContent = 'Draft auto-saved locally ✓';
            }, 2000);
        });
    }

    document.querySelectorAll('[data-period-card]').forEach(initCard);
})();
</script>
@endpush
