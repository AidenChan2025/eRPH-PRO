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

    .period-card{border:1px solid var(--line);border-left:4px solid var(--brand);border-radius:14px;background:#fff;overflow:hidden;box-shadow:0 3px 12px rgba(15,23,42,.035);transition:box-shadow .16s ease,transform .16s ease,border-color .16s ease}
    .period-card:hover{box-shadow:0 8px 22px rgba(15,23,42,.075)}
    .period-card.is-collapsed{border-left-color:#94a3b8}
    .period-head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:12px 16px;background:#f8fafc;border-bottom:1px solid var(--line);cursor:pointer;user-select:none;transition:background .15s ease}
    .period-head:hover{background:#f0fdfa}
    .period-chevron{display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:6px;background:#e2e8f0;color:#334155;font-size:12px;font-weight:800;transition:transform .18s ease,background .15s ease}
    .period-card:not(.is-collapsed) .period-chevron{transform:rotate(180deg);background:#ccfbf1;color:#115e59}
    .period-body{padding:18px;animation:rphFadeIn .16s ease-out}
    @keyframes rphFadeIn{from{opacity:0;transform:translateY(-4px)}to{opacity:1;transform:translateY(0)}}
    .period-head-left{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
    .period-num{padding:3px 9px;border-radius:7px;background:var(--brand);color:#fff;font-size:11.5px;font-weight:800}
    .period-meta{font-size:13.5px;font-weight:700;color:var(--ink)}
    .period-sub{font-size:12px;color:var(--muted)}
    .period-head-right{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
    select.lang-select{min-height:28px;padding:0 8px;border-radius:7px;border:1px solid #cbd5e1;background:#ffffff !important;color:#0f172a !important;font:700 11.5px/1 inherit;cursor:pointer}
    select.lang-select:focus{outline:2px solid rgba(15,118,110,.25);border-color:#0f766e}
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

<div class="ws-heading" style="margin-bottom:12px">
    <div>
        <span class="ws-eyebrow">Week {{ $weekStart->isoWeek() }} · {{ $weekStart->format('d M Y') }} – {{ $weekEnd->format('d M Y') }} · {{ $schoolType }}</span>
        <h1 style="margin:2px 0 0">Weekly RPH Studio</h1>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
        <a class="ws-btn secondary" href="{{ route('rph.weekly.print', ['week_start' => $weekStart->toDateString()]) }}" target="_blank" rel="noopener">Print Weekly PDF</a>
        <form method="post" action="{{ route('rph.weekly.submit') }}" style="margin:0">
            @csrf
            <input type="hidden" name="week_start" value="{{ $weekStart->toDateString() }}">
            <button class="ws-btn" type="submit">Batch Submit Week</button>
        </form>
    </div>
</div>

<div class="rph-week-bar" style="padding:10px 14px;margin-bottom:12px">
    <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center">
        <a class="ws-btn secondary" href="{{ route('rph.create', ['week_start' => $prevWeek->toDateString()]) }}">&larr;</a>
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
        <a class="ws-btn secondary" href="{{ route('rph.create', ['week_start' => $nextWeek->toDateString()]) }}">&rarr;</a>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <form method="post" action="{{ route('rph.weekly.clone') }}" style="margin:0">
            @csrf
            <input type="hidden" name="source_week_start" value="{{ $prevWeek->toDateString() }}">
            <input type="hidden" name="target_week_start" value="{{ $weekStart->toDateString() }}">
            <button class="ws-btn secondary" type="submit">Clone Previous Week</button>
        </form>
        <button class="ws-btn secondary" type="button" id="rph-toggle-all" data-expanded="0">Expand All</button>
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
                        <span class="period-chevron" aria-hidden="true">▾</span>
                        <span class="period-num">P{{ $idx + 1 }}</span>
                        <span class="period-meta">{{ $card['start_time'] }}–{{ $card['end_time'] }} · {{ $card['subject'] ?: 'New Subject' }} · {{ $card['class_name'] ?: 'Class' }}</span>
                        <span class="period-sub">{{ $card['saved'] ? 'Saved ('.ucfirst($card['status']).') ✓' : 'Draft / Unfilled' }}</span>
                    </div>
                    <div class="period-head-right" onclick="event.stopPropagation()">
                        <button type="button" class="ws-btn secondary" style="min-height:26px;padding:0 9px;font-size:11px;display:none" data-dlp-toggle>DLP: EN</button>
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
                                <input type="text" name="class_name" value="{{ $card['class_name'] }}" placeholder="e.g. 5 Bestari / 4A" required data-class-input>
                            </div>
                            <div class="rph-field">
                                <label data-i18n="start_time">Start Time</label>
                                <input type="time" name="start_time" value="{{ $card['start_time'] }}">
                            </div>
                            <div class="rph-field">
                                <label data-i18n="end_time">End Time</label>
                                <input type="time" name="end_time" value="{{ $card['end_time'] }}">
                            </div>
                            <div class="rph-field full" style="padding:12px;border:1px solid #99f6e4;border-radius:10px;background:#f0fdfa">
                                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:8px">
                                    <strong style="font-size:12px;color:#115e59;text-transform:uppercase;letter-spacing:.06em">DSKP / KP2027 Adaptive Picker &amp; Digital Textbook</strong>
                                    <a href="#" target="_blank" rel="noopener" data-textbook-link style="font-size:12px;font-weight:700;color:#0f766e;text-decoration:underline;display:none">📖 Open Buku Teks Digital</a>
                                </div>
                                <div class="rph-grid" style="gap:10px">
                                    <div class="rph-field">
                                        <label data-i18n="dskp_topic">Select Theme / Topic (DSKP)</label>
                                        <select data-dskp-topic><option value="">— Loading DSKP topics... —</option></select>
                                    </div>
                                    <div class="rph-field">
                                        <label data-i18n="dskp_sk">Select Content Standard (SK)</label>
                                        <select data-dskp-sk><option value="">— Select Topic first —</option></select>
                                    </div>
                                    <div class="rph-field">
                                        <label data-i18n="dskp_sp">Select Learning Standard (SP)</label>
                                        <select data-dskp-sp><option value="">— Select SK first —</option></select>
                                    </div>
                                    <div class="rph-field">
                                        <label data-i18n="textbook_ref">Digital Textbook Reference</label>
                                        <input type="text" name="textbook_reference" value="" placeholder="Auto-filled from DSKP / Buku Teks Digital" data-textbook-input>
                                    </div>
                                </div>
                                <div style="display:flex;justify-content:flex-end;align-items:center;gap:8px;margin-top:10px;flex-wrap:wrap">
                                    <button type="button" class="ws-btn secondary" style="min-height:32px;padding:0 10px;font-size:12px;display:none" data-undo-gen>↶ Undo</button>
                                    <button type="button" class="ws-btn" style="min-height:34px;padding:0 14px;font-size:12.5px;background:linear-gradient(135deg,#303F9F 0%,#4f46e5 100%) !important" data-auto-gen>✨ 一键生成教案</button>
                                </div>
                            </div>
                            <div class="rph-field full">
                                <label data-i18n="title">Lesson Title / Topic</label>
                                <input type="text" name="title" value="{{ $card['title'] }}" placeholder="Topic / Tajuk / 课题" required data-title-input>
                            </div>
                            <div class="rph-field">
                                <label data-i18n="content_standard">Content Standard (SK)</label>
                                <textarea name="content_standard" data-sk-input>{{ $card['content_standard'] }}</textarea>
                            </div>
                            <div class="rph-field">
                                <label data-i18n="standards">Learning Standard (SP)</label>
                                <textarea name="standards" data-sp-input>{{ $card['standards'] }}</textarea>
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
                                <button type="button" class="ws-btn secondary" data-copy-parallel title="Copy lesson plan to another class (reflection cleared)">⧉ Copy Class</button>
                                @if($card['plan_id'])
                                    <a class="ws-btn secondary" href="{{ route('rph.print', $card['plan_id']) }}" target="_blank" rel="noopener">Print RPH</a>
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

<div id="upgrade-modal" style="display:none;position:fixed;inset:0;z-index:100;background:rgba(15,23,42,.5);backdrop-filter:blur(3px);align-items:center;justify-content:center;padding:16px">
    <div style="width:min(480px,100%);background:#fff;border-radius:18px;padding:26px;box-shadow:0 24px 60px rgba(15,23,42,.28);border-top:4px solid #303F9F">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
            <span class="ws-eyebrow" style="color:#303F9F">Upgrade to eRPH Pro</span>
            <button type="button" id="upgrade-close" style="border:0;background:transparent !important;color:#64748b !important;font-size:22px;cursor:pointer">&times;</button>
        </div>
        <h2 style="margin:0 0 8px;font-size:21px">3 次免费体验已用完，解锁无限次一键生成</h2>
        <p class="ws-muted" style="margin-bottom:18px">升级后即可无限次根据 DSKP/KP2027 一键生成完整四语教案，并享整周审核版 PDF 与 2027 RPT 年度计划。</p>
        <div style="display:grid;gap:10px">
            <a class="ws-btn" style="background:#303F9F !important;min-height:44px" href="mailto:hello@erphpro.com?subject=eRPH%20Pro%20Personal%20Upgrade">个人快速开通 Pro（无限次生成）&rarr;</a>
            <button type="button" id="copy-principal-letter" class="ws-btn secondary" style="min-height:44px">📋 复制双语《致校长推荐信》（由校方统一开通）</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@php
    $rphI18n = [
        'ms' => trans('rph', [], 'ms'),
        'en' => trans('rph', [], 'en'),
        'zh' => trans('rph', [], 'zh'),
        'ta' => trans('rph', [], 'ta'),
    ];
    $dskpLookupUrl = route('dskp.lookup');
    $autoGenUrl = route('rph.auto-generate');
    $isDemoSchool = $school->subdomain === 'demo' || (bool) $school->is_demo;
    $quotaState = [
        'is_paid' => (bool) ($isPaidPlan ?? false),
        'used' => (int) ($freeGenerationsUsed ?? 0),
        'limit' => 3,
        'is_demo' => $isDemoSchool,
        'csrf' => csrf_token(),
    ];
@endphp
<script>
(function () {
    const I18N = @json($rphI18n);
    const DSKP_LOOKUP_URL = @json($dskpLookupUrl);
    const AUTO_GEN_URL = @json($autoGenUrl);
    const QUOTA = @json($quotaState);

    function getUsedCount() {
        if (QUOTA.is_demo) {
            return parseInt(localStorage.getItem('erph_demo_ai_used') || '0', 10) || 0;
        }
        return QUOTA.used;
    }
    function setUsedCount(n) {
        QUOTA.used = n;
        if (QUOTA.is_demo) {
            localStorage.setItem('erph_demo_ai_used', String(n));
        }
        refreshAllGenButtons();
    }
    function refreshAllGenButtons() {
        const used = getUsedCount();
        const rem = Math.max(0, QUOTA.limit - used);
        document.querySelectorAll('[data-auto-gen]').forEach(btn => {
            if (QUOTA.is_paid && !QUOTA.is_demo) {
                btn.textContent = '✨ 一键生成教案';
            } else if (rem > 0) {
                btn.textContent = '✨ 一键生成教案（免费体验剩余 ' + rem + '/' + QUOTA.limit + ' 次）';
            } else {
                btn.textContent = '🔒 一键生成（体验已用完 · 升级解锁）';
            }
        });
    }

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
        const langSel = card.querySelector('[data-lang-select]');
        if (langSel) langSel.value = lang;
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
        const classInput = card.querySelector('[data-class-input]');
        const topicSel = card.querySelector('[data-dskp-topic]');
        const skSel = card.querySelector('[data-dskp-sk]');
        const spSel = card.querySelector('[data-dskp-sp]');
        const titleInput = card.querySelector('[data-title-input]');
        const skInput = card.querySelector('[data-sk-input]');
        const spInput = card.querySelector('[data-sp-input]');
        const tbInput = card.querySelector('[data-textbook-input]');
        const tbLink = card.querySelector('[data-textbook-link]');
        let dskpItems = [];

        async function loadDskp() {
            const subject = (subjInput?.value || '').trim();
            const cls = (classInput?.value || '').trim();
            if (!topicSel) return;
            try {
                const url = DSKP_LOOKUP_URL + '?subject=' + encodeURIComponent(subject) + '&class_name=' + encodeURIComponent(cls);
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                dskpItems = Array.isArray(data.items) ? data.items : [];

                if (data.textbook && tbLink) {
                    tbLink.href = data.textbook.url;
                    tbLink.textContent = '📖 ' + data.textbook.label;
                    tbLink.style.display = 'inline';
                    if (tbInput && !tbInput.value) tbInput.value = data.textbook.label;
                }

                const themes = [...new Set(dskpItems.map(i => i.theme).filter(Boolean))];
                topicSel.innerHTML = '<option value="">— ' + (themes.length ? 'Select Theme / Topic (' + themes.length + ')' : 'No DSKP rows matched') + ' —</option>';
                themes.forEach(t => {
                    const opt = document.createElement('option');
                    opt.value = t;
                    opt.textContent = t;
                    topicSel.appendChild(opt);
                });
                populateSk('');
            } catch {}
        }

        function populateSk(theme) {
            if (!skSel) return;
            const filtered = theme ? dskpItems.filter(i => i.theme === theme) : dskpItems;
            const sks = [...new Set(filtered.map(i => (i.sk_code ? i.sk_code + ' ' : '') + i.title).filter(Boolean))];
            skSel.innerHTML = '<option value="">— Select SK (' + sks.length + ') —</option>';
            sks.forEach(sk => {
                const opt = document.createElement('option');
                opt.value = sk;
                opt.textContent = sk;
                skSel.appendChild(opt);
            });
            populateSp(theme, '');
        }

        function populateSp(theme, skLabel) {
            if (!spSel) return;
            const filtered = dskpItems.filter(i => {
                const matchTheme = !theme || i.theme === theme;
                const fullSk = (i.sk_code ? i.sk_code + ' ' : '') + i.title;
                const matchSk = !skLabel || fullSk === skLabel;
                return matchTheme && matchSk;
            });
            spSel.innerHTML = '<option value="">— Select SP (' + filtered.length + ') —</option>';
            filtered.forEach(i => {
                const opt = document.createElement('option');
                const label = (i.sp_code ? i.sp_code + ' ' : '') + (i.description || i.title);
                opt.value = label;
                opt.textContent = label.slice(0, 120);
                opt.dataset.textbookRef = i.textbook_ref || '';
                spSel.appendChild(opt);
            });
        }

        topicSel?.addEventListener('change', () => {
            const val = topicSel.value;
            if (val && titleInput) titleInput.value = val;
            populateSk(val);
        });
        skSel?.addEventListener('change', () => {
            const val = skSel.value;
            if (val && skInput) skInput.value = val;
            populateSp(topicSel?.value || '', val);
        });
        spSel?.addEventListener('change', () => {
            const val = spSel.value;
            if (val && spInput) spInput.value = val;
            const selectedOpt = spSel.options[spSel.selectedIndex];
            if (selectedOpt?.dataset?.textbookRef && tbInput) {
                tbInput.value = selectedOpt.dataset.textbookRef;
            }
        });

        const dlpBtn = card.querySelector('[data-dlp-toggle]');
        const updateDlpVisibility = () => {
            if (!dlpBtn) return;
            const s = (subjInput?.value || '').toLowerCase();
            const isMathSci = /matematik|math|sains|science|数学|科学/.test(s);
            const showDlp = isMathSci && (schoolType === 'SJKC' || schoolType === 'SJKT');
            dlpBtn.style.display = showDlp ? 'inline-flex' : 'none';
        };
        dlpBtn?.addEventListener('click', () => {
            const current = card.getAttribute('data-active-lang');
            const next = current === 'en' ? (schoolType === 'SJKT' ? 'ta' : 'zh') : 'en';
            applyLang(card, next);
            dlpBtn.textContent = next === 'en' ? 'DLP: EN' : (schoolType === 'SJKT' ? 'DLP: தமிழ்' : 'DLP: 中文');
        });

        applyLang(card, inferLang(subjInput ? subjInput.value : '', schoolType));
        updateDlpVisibility();

        const genBtn = card.querySelector('[data-auto-gen]');
        const undoBtn = card.querySelector('[data-undo-gen]');
        let prevSnapshot = null;

        undoBtn?.addEventListener('click', () => {
            if (!prevSnapshot) return;
            ['objectives', 'activities', 'assessment', 'emk', 'reflection'].forEach(k => {
                const el = card.querySelector('[name="' + k + '"]');
                if (el) el.value = prevSnapshot[k] || '';
            });
            undoBtn.style.display = 'none';
        });

        genBtn?.addEventListener('click', async () => {
            const used = getUsedCount();
            if ((!QUOTA.is_paid || QUOTA.is_demo) && used >= QUOTA.limit) {
                const modal = document.getElementById('upgrade-modal');
                if (modal) modal.style.display = 'flex';
                return;
            }
            const lang = card.getAttribute('data-active-lang') || 'ms';
            prevSnapshot = {};
            ['objectives', 'activities', 'assessment', 'emk', 'reflection'].forEach(k => {
                prevSnapshot[k] = card.querySelector('[name="' + k + '"]')?.value || '';
            });
            genBtn.disabled = true;
            genBtn.textContent = 'Generating...';
            try {
                const res = await fetch(AUTO_GEN_URL, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': QUOTA.csrf },
                    body: JSON.stringify({
                        subject: subjInput?.value || 'Bahasa Melayu',
                        class_name: classInput?.value || '',
                        title: titleInput?.value || '',
                        content_standard: skInput?.value || '',
                        standards: spInput?.value || '',
                        lang: lang,
                    }),
                });
                const json = await res.json();
                if (res.status === 402 || json.upgrade_required) {
                    setUsedCount(QUOTA.limit);
                    const modal = document.getElementById('upgrade-modal');
                    if (modal) modal.style.display = 'flex';
                    return;
                }
                if (json.data) {
                    ['objectives', 'activities', 'assessment', 'emk', 'reflection'].forEach(k => {
                        const el = card.querySelector('[name="' + k + '"]');
                        if (el && json.data[k]) el.value = json.data[k];
                    });
                    if (undoBtn) undoBtn.style.display = 'inline-flex';
                    setUsedCount(QUOTA.is_demo ? used + 1 : (json.used ?? used + 1));
                }
            } finally {
                genBtn.disabled = false;
                refreshAllGenButtons();
            }
        });
        let dskpLoaded = false;
        const ensureDskpLoaded = () => {
            if (!dskpLoaded) {
                dskpLoaded = true;
                loadDskp();
            }
        };
        if (!card.classList.contains('is-collapsed')) {
            ensureDskpLoaded();
        }

        let lookupTimer = null;
        const scheduleLookup = () => { clearTimeout(lookupTimer); lookupTimer = setTimeout(() => { dskpLoaded = true; loadDskp(); }, 300); };
        if (subjInput) {
            subjInput.addEventListener('input', () => {
                applyLang(card, inferLang(subjInput.value, schoolType));
                updateDlpVisibility();
                scheduleLookup();
            });
        }
        if (classInput) {
            classInput.addEventListener('input', scheduleLookup);
        }

        const langSel = card.querySelector('[data-lang-select]');
        if (langSel) {
            langSel.addEventListener('change', () => applyLang(card, langSel.value));
        }

        const head = card.querySelector('[data-toggle-card]');
        if (head) {
            head.addEventListener('click', () => {
                const nowCollapsed = card.classList.toggle('is-collapsed');
                if (!nowCollapsed) ensureDskpLoaded();
            });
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
    refreshAllGenButtons();

    document.getElementById('upgrade-close')?.addEventListener('click', () => {
        const m = document.getElementById('upgrade-modal');
        if (m) m.style.display = 'none';
    });
    document.getElementById('copy-principal-letter')?.addEventListener('click', (e) => {
        const letter = "Kepada Tuan/Puan Guru Besar,\n\nSaya ingin mencadangkan sekolah kita menggunakan eRPH Pro (erphpro.com) untuk memudahkan penyediaan RPH mingguan, RPT 2027 dan semakan pentadbir.\n\n敬爱的校长：推荐本校采用 eRPH Pro，支持 2027 RPT 年度计划、DSKP 课标自动关联与一键生成四语教案，可大幅减轻全校老师备课与行政审核负担。";
        navigator.clipboard?.writeText(letter);
        e.target.textContent = '已复制双语推荐信 ✓（可直接发 WhatsApp 给校长）';
    });

    const toggleAllBtn = document.getElementById('rph-toggle-all');
    if (toggleAllBtn) {
        toggleAllBtn.addEventListener('click', () => {
            const expanded = toggleAllBtn.getAttribute('data-expanded') === '1';
            const cards = document.querySelectorAll('.day-pane.active [data-period-card]');
            cards.forEach(c => {
                if (expanded) {
                    c.classList.add('is-collapsed');
                } else if (c.classList.contains('is-collapsed')) {
                    c.querySelector('[data-toggle-card]')?.click();
                }
            });
            toggleAllBtn.setAttribute('data-expanded', expanded ? '0' : '1');
            toggleAllBtn.textContent = expanded ? 'Expand All' : 'Collapse All';
        });
    }
})();
</script>
@endpush
