@php
    $helpRoute = (string) (\Illuminate\Support\Facades\Route::currentRouteName() ?? 'public.home');
    $helpSchool = $school ?? request()->attributes->get('school');
    $helpIsDemo = $helpSchool && ($helpSchool->subdomain === 'demo' || (bool) $helpSchool->is_demo);
    $helpSchoolCode = $helpSchool ? strtoupper((string) ($helpSchool->school_code ?: $helpSchool->subdomain)) : 'PUBLIC';

    $helpContext = match (true) {
        $helpRoute === 'rph.create' || $helpRoute === 'rph.edit' => 'rph',
        str_starts_with($helpRoute, 'rph.weekly') => 'weekly',
        str_starts_with($helpRoute, 'timetable.') => 'timetable',
        str_starts_with($helpRoute, 'rpt.') => 'rpt',
        str_starts_with($helpRoute, 'school.') => 'management',
        default => 'demo',
    };

    $allKb = config('erph_help_kb', []);
    $currentSection = $allKb[$helpContext] ?? ($allKb['demo'] ?? ['title' => 'eRPH Copilot', 'items' => []]);
    $flatKb = [];
    foreach ($allKb as $ctxKey => $sec) {
        foreach (($sec['items'] ?? []) as $it) {
            $flatKb[] = array_merge($it, ['ctx' => $ctxKey]);
        }
    }
@endphp

<style>
    .cp-fab{position:fixed;right:22px;bottom:22px;z-index:45;display:inline-flex;align-items:center;gap:8px;height:44px;padding:0 17px;border-radius:999px;border:0;background:linear-gradient(135deg,#303F9F 0%,#4f46e5 100%) !important;color:#fff !important;font:700 13px/1 Inter,ui-sans-serif,system-ui,sans-serif;box-shadow:0 10px 28px rgba(48,63,159,.36);cursor:pointer;transition:transform .16s ease,box-shadow .16s ease}
    .cp-fab:hover{transform:translateY(-2px);box-shadow:0 14px 34px rgba(48,63,159,.48)}
    .cp-popover{position:fixed;right:22px;bottom:78px;z-index:46;width:min(400px,calc(100vw - 32px));max-height:min(560px,calc(100vh - 110px));background:rgba(255,255,255,.98);backdrop-filter:blur(10px);color:#0f172a;border:1px solid rgba(48,63,159,.16);border-top:3px solid #303F9F;border-radius:16px;box-shadow:0 22px 55px rgba(15,23,42,.22),0 4px 14px rgba(48,63,159,.1);display:none;flex-direction:column;overflow:hidden;font:13px/1.55 Inter,ui-sans-serif,system-ui,sans-serif;animation:cpPop .16s ease-out}
    .cp-popover.is-open{display:flex}
    @keyframes cpPop{from{opacity:0;transform:translateY(8px) scale(.98)}to{opacity:1;transform:translateY(0) scale(1)}}
    .cp-head{padding:13px 16px;border-bottom:1px solid #e2e8f0;display:flex;align-items:center;justify-content:space-between;gap:10px;background:#f8fafc}
    .cp-head strong{font-size:14px;color:#0f172a;display:flex;align-items:center;gap:6px}
    .cp-head small{display:block;font-size:11px;color:#64748b}
    .cp-close{border:0;background:transparent !important;color:#64748b !important;font-size:20px;line-height:1;cursor:pointer;padding:2px 6px}
    .cp-search-wrap{padding:10px 14px;border-bottom:1px solid #e2e8f0;background:#fff;display:flex;gap:6px;align-items:center}
    .cp-search{flex:1;min-height:34px;padding:0 11px;border:1px solid #cbd5e1;border-radius:8px;font:12.5px/1 inherit;background:#f8fafc;color:#0f172a}
    .cp-search:focus{outline:2px solid rgba(48,63,159,.2);border-color:#303F9F;background:#fff}
    .cp-tabs{display:flex;gap:6px;padding:8px 14px 0;background:#fff}
    .cp-tab{padding:6px 10px;border:0;border-bottom:2px solid transparent;background:transparent !important;color:#64748b !important;font:700 12px/1 inherit;cursor:pointer}
    .cp-tab.active{color:#303F9F !important;border-bottom-color:#303F9F}
    .cp-body{flex:1;overflow-y:auto;padding:12px 14px;display:grid;gap:10px;align-content:start}
    .cp-qa{border:1px solid #e2e8f0;border-radius:11px;background:#fff;padding:10px 12px}
    .cp-qa summary{cursor:pointer;font-weight:700;font-size:13px;color:#0f172a;list-style:none;display:flex;justify-content:space-between;gap:8px}
    .cp-qa summary::after{content:"+";color:#303F9F;font-weight:800}
    .cp-qa[open] summary::after{content:"−"}
    .cp-qa p{margin:8px 0 0;color:#475569;font-size:12.5px}
    .cp-mod{display:inline-block;margin-bottom:4px;padding:1px 7px;border-radius:999px;background:#eef2ff;color:#303F9F;font-size:10px;font-weight:800;text-transform:uppercase}
    .cp-chips{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}
    .cp-chip{padding:5px 9px;border-radius:999px;border:1px solid #c7d2fe;background:#eef2ff !important;color:#303F9F !important;font:600 11.5px/1.2 inherit;cursor:pointer}
    .cp-chip:hover{background:#e0e7ff !important}
    .cp-foot{padding:10px 14px;border-top:1px solid #e2e8f0;background:#f8fafc;display:flex;justify-content:space-between;align-items:center;gap:8px;font-size:11.5px}
    .cp-foot button,.cp-foot a{color:#303F9F !important;background:transparent !important;border:0;font:700 12px/1 inherit;cursor:pointer;text-decoration:none;padding:0}
    .cp-spot-ring{outline:3px solid #303F9F !important;outline-offset:4px;border-radius:10px;transition:outline .15s ease}
    @media print{.cp-fab,.cp-popover{display:none !important}}
</style>

<button type="button" id="cp-fab-btn" class="cp-fab" aria-label="Open eRPH Copilot" title="eRPH Copilot (Shift + ?)">
    <span aria-hidden="true">✦</span>
    <span>eRPH 助手</span>
</button>

<section id="cp-popover" class="cp-popover" role="dialog" aria-modal="false" aria-label="eRPH Copilot">
    <header class="cp-head">
        <div>
            <strong><span style="color:#303F9F">✦</span> {{ $currentSection['title'] }}</strong>
            <small>{{ $helpSchoolCode }} · {{ $helpRoute }} · Shift+?</small>
        </div>
        <button type="button" id="cp-close-btn" class="cp-close" aria-label="Close">&times;</button>
    </header>

    <div class="cp-search-wrap">
        <input type="search" id="cp-search" class="cp-search" placeholder="搜全站问题（如：PDF、DELIMa、平行班、OCR）...">
    </div>

    @if($helpContext === 'rph')
        <div class="cp-tabs">
            <button type="button" class="cp-tab active" data-cp-tab="qa">本页 Q&amp;A</button>
            <button type="button" class="cp-tab" data-cp-tab="phrases">常用词库 / 反思模板</button>
        </div>
    @endif

    <div class="cp-body" id="cp-qa-pane"></div>

    @if($helpContext === 'rph')
        <div class="cp-body" id="cp-phrases-pane" style="display:none">
            <div class="cp-qa">
                <span class="cp-mod">一键插入 / 复制</span>
                <p style="margin-top:4px">点击下方词条直接插入当前聚焦的输入框（或自动复制到剪贴板）：</p>
                <div class="cp-chips">
                    <button type="button" class="cp-chip" data-cp-insert="Murid dapat mengenal pasti dan menghuraikan">BM: Mengenal pasti</button>
                    <button type="button" class="cp-chip" data-cp-insert="Aktiviti PAK-21: Gallery Walk & Think-Pair-Share">PAK-21: Gallery Walk</button>
                    <button type="button" class="cp-chip" data-cp-insert="PBD: Pemerhatian, Lisan & Lembaran Kerja (TP 4)">PBD: TP 4</button>
                    <button type="button" class="cp-chip" data-cp-insert="Pupils will be able to analyse and explain">EN: Analyse &amp; Explain</button>
                    <button type="button" class="cp-chip" data-cp-insert="__/30 位学生达标，__ 位学生进行课后辅导。">中文: 达标反思</button>
                    <button type="button" class="cp-chip" data-cp-insert="21世纪教学活动：分组讨论与成果展示">中文: 分组展示</button>
                </div>
            </div>
        </div>
    @endif

    <footer class="cp-foot">
        <button type="button" id="cp-tour-btn">✨ 带我走一遍当前页面</button>
        <a href="mailto:hello@erphpro.com?subject={{ rawurlencode('eRPH Pro Support ['.$helpSchoolCode.' · '.$helpRoute.']') }}">联系支援 &rarr;</a>
    </footer>
</section>

@php
    $cpPayload = [
        'context' => $helpContext,
        'all' => $flatKb,
    ];
@endphp
<script>
(function () {
    const DATA = @json($cpPayload);
    const fab = document.getElementById('cp-fab-btn');
    const pop = document.getElementById('cp-popover');
    const closeBtn = document.getElementById('cp-close-btn');
    const search = document.getElementById('cp-search');
    const qaPane = document.getElementById('cp-qa-pane');
    const phrasesPane = document.getElementById('cp-phrases-pane');
    const tourBtn = document.getElementById('cp-tour-btn');
    if (!fab || !pop || !qaPane) return;

    let lastEditable = null;
    document.addEventListener('focusin', (e) => {
        if (e.target && (e.target.tagName === 'TEXTAREA' || (e.target.tagName === 'INPUT' && e.target.type === 'text'))) {
            if (!pop.contains(e.target)) lastEditable = e.target;
        }
    });

    function renderQa(query) {
        const q = (query || '').toLowerCase().trim();
        const list = q
            ? DATA.all.filter(it => (it.q + ' ' + it.a + ' ' + it.module).toLowerCase().includes(q))
            : DATA.all.filter(it => it.ctx === DATA.context);

        if (!list.length) {
            qaPane.innerHTML = '<p style="color:#64748b;margin:8px 0">没有找到匹配条目，可点击右下角「联系支援」反馈。</p>';
            return;
        }
        qaPane.innerHTML = '';
        list.forEach((it, i) => {
            const d = document.createElement('details');
            d.className = 'cp-qa';
            if (i === 0 && !q) d.open = true;
            d.innerHTML = (q ? '<span class="cp-mod">' + it.module + '</span>' : '') +
                '<summary>' + it.q + '</summary><p>' + it.a + '</p>';
            qaPane.appendChild(d);
        });
    }

    renderQa('');
    search?.addEventListener('input', (e) => renderQa(e.target.value));

    const togglePop = () => pop.classList.toggle('is-open');
    const closePop = () => pop.classList.remove('is-open');

    fab.addEventListener('click', togglePop);
    closeBtn?.addEventListener('click', closePop);
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && pop.classList.contains('is-open')) closePop();
        if (e.shiftKey && e.key === '?' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName || '')) {
            e.preventDefault();
            togglePop();
        }
    });

    document.querySelectorAll('[data-cp-tab]').forEach(btn => {
        btn.addEventListener('click', () => {
            const t = btn.getAttribute('data-cp-tab');
            document.querySelectorAll('[data-cp-tab]').forEach(b => b.classList.toggle('active', b === btn));
            if (qaPane) qaPane.style.display = t === 'qa' ? 'grid' : 'none';
            if (phrasesPane) phrasesPane.style.display = t === 'phrases' ? 'grid' : 'none';
        });
    });

    document.querySelectorAll('[data-cp-insert]').forEach(chip => {
        chip.addEventListener('click', () => {
            const text = chip.getAttribute('data-cp-insert') || '';
            if (lastEditable) {
                lastEditable.value = lastEditable.value ? lastEditable.value + '\n' + text : text;
                lastEditable.dispatchEvent(new Event('input', { bubbles: true }));
                chip.textContent = '已插入 ✓';
            } else if (navigator.clipboard) {
                navigator.clipboard.writeText(text);
                chip.textContent = '已复制 ✓';
            }
        });
    });

    tourBtn?.addEventListener('click', () => {
        closePop();
        const targets = ['.day-tabs', '.period-card:not(.is-collapsed)', '.ws-heading .ws-btn', '.ws-aside']
            .map(sel => document.querySelector(sel)).filter(Boolean);
        let idx = 0;
        const step = () => {
            document.querySelectorAll('.cp-spot-ring').forEach(el => el.classList.remove('cp-spot-ring'));
            if (idx >= targets.length) return;
            const el = targets[idx++];
            el.classList.add('cp-spot-ring');
            el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            setTimeout(step, 1400);
        };
        step();
    });
})();
</script>
