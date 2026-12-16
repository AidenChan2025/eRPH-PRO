@php
    $helpRoute = (string) (\Illuminate\Support\Facades\Route::currentRouteName() ?? 'public.home');
    $helpSchool = $school ?? request()->attributes->get('school');
    $helpIsDemo = $helpSchool && ($helpSchool->subdomain === 'demo' || (bool) $helpSchool->is_demo);
    $helpSchoolCode = $helpSchool ? strtoupper((string) ($helpSchool->school_code ?: $helpSchool->subdomain)) : 'PUBLIC';

    $helpContext = match (true) {
        str_starts_with($helpRoute, 'rph.') => 'rph',
        str_starts_with($helpRoute, 'timetable.') => 'timetable',
        str_starts_with($helpRoute, 'school.') => 'management',
        default => 'demo',
    };
@endphp

<style>
    .sh-fab{position:fixed;right:24px;bottom:24px;z-index:40;display:inline-flex;align-items:center;gap:7px;height:44px;padding:0 16px;border-radius:999px;border:0;background:#303F9F !important;color:#fff !important;font:700 13px/1 Inter,ui-sans-serif,system-ui,sans-serif;box-shadow:0 10px 28px rgba(48,63,159,.35);cursor:pointer;transition:transform .16s ease,box-shadow .16s ease}
    .sh-fab:hover{transform:translateY(-2px);box-shadow:0 14px 32px rgba(48,63,159,.45)}
    .sh-fab-dot{width:8px;height:8px;border-radius:50%;background:#38bdf8;display:inline-block}
    .sh-backdrop{position:fixed;inset:0;z-index:50;background:rgba(15,23,42,.35);backdrop-filter:blur(2px);display:none}
    .sh-backdrop.is-open{display:block}
    .sh-drawer{position:fixed;top:0;right:0;bottom:0;z-index:51;width:min(380px,100vw);background:#fff;color:#0f172a;box-shadow:-12px 0 36px rgba(15,23,42,.18);display:flex;flex-direction:column;transform:translateX(100%);transition:transform .2s ease;font:13.5px/1.5 Inter,ui-sans-serif,system-ui,sans-serif}
    .sh-drawer.is-open{transform:translateX(0)}
    .sh-head{padding:16px 18px;border-bottom:1px solid #e2e8f0;display:flex;align-items:center;justify-content:space-between;background:#f8fafc}
    .sh-head strong{font-size:15px;color:#0f172a}
    .sh-head small{display:block;font-size:11px;color:#64748b}
    .sh-close{border:0;background:transparent !important;color:#64748b !important;font-size:22px;line-height:1;cursor:pointer;padding:2px 6px}
    .sh-body{flex:1;overflow-y:auto;padding:16px 18px;display:grid;gap:14px;align-content:start}
    .sh-card{padding:13px 14px;border:1px solid #e2e8f0;border-radius:12px;background:#fff}
    .sh-card h4{margin:0 0 6px;font-size:13px;color:#303F9F;text-transform:uppercase;letter-spacing:.05em}
    .sh-card p,.sh-card li{margin:0;color:#475569;font-size:13px}
    .sh-card ol,.sh-card ul{margin:6px 0 0;padding-left:18px;display:grid;gap:5px}
    .sh-chips{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}
    .sh-chip{padding:5px 9px;border-radius:999px;border:1px solid #c7d2fe;background:#eef2ff !important;color:#303F9F !important;font:600 11.5px/1.2 inherit;cursor:pointer}
    .sh-chip:hover{background:#e0e7ff !important}
    .sh-foot{padding:12px 16px;border-top:1px solid #e2e8f0;background:#f8fafc;display:grid;gap:8px}
    .sh-search{width:100%;min-height:36px;padding:0 11px;border:1px solid #cbd5e1;border-radius:8px;font:13px/1 inherit;background:#fff;color:#0f172a}
    .sh-support{display:flex;justify-content:space-between;align-items:center;font-size:12px;color:#64748b}
    .sh-support a{color:#303F9F;font-weight:700;text-decoration:none}
    @media print{.sh-fab,.sh-backdrop,.sh-drawer{display:none !important}}
</style>

<button type="button" id="sh-fab-btn" class="sh-fab" aria-label="Open smart help assistant" title="Help Assistant (Shift + ?)">
    <span class="sh-fab-dot" id="sh-fab-dot"></span>
    <span>? Help</span>
</button>

<div id="sh-backdrop" class="sh-backdrop"></div>
<aside id="sh-drawer" class="sh-drawer" role="dialog" aria-modal="true" aria-label="Smart Context Help">
    <div class="sh-head">
        <div>
            <strong>eRPH Pro Smart Assistant</strong>
            <small>Context: {{ $helpRoute }} · {{ $helpSchoolCode }} (Shift + ?)</small>
        </div>
        <button type="button" id="sh-close-btn" class="sh-close" aria-label="Close">&times;</button>
    </div>

    <div class="sh-body" id="sh-items">
        @if($helpContext === 'rph')
            <section class="sh-card" data-sh-item>
                <h4>Weekly RPH 3-Step Guide</h4>
                <ol>
                    <li>Switch <strong>Mon–Fri Tabs</strong> to view Period 1 to the last period.</li>
                    <li>Pick <strong>Theme → SK → SP</strong> in the DSKP bar; labels auto-switch to BM / EN / 中文 / தமிழ்.</li>
                    <li>Click <strong>Batch Submit Week</strong> or <strong>Print Weekly PDF</strong> when done.</li>
                </ol>
            </section>
            <section class="sh-card" data-sh-item>
                <h4>1-Click Teaching Phrases (Bloom · PAK-21 · PBD)</h4>
                <p>Click any chip to insert into your active field (or copy):</p>
                <div class="sh-chips">
                    <button type="button" class="sh-chip" data-sh-insert="Murid dapat mengenal pasti dan menghuraikan">BM: Mengenal pasti</button>
                    <button type="button" class="sh-chip" data-sh-insert="Aktiviti PAK-21: Gallery Walk & Think-Pair-Share">PAK-21: Gallery Walk</button>
                    <button type="button" class="sh-chip" data-sh-insert="PBD: Pemerhatian, Lisan & Lembaran Kerja (TP 4)">PBD: TP 4</button>
                    <button type="button" class="sh-chip" data-sh-insert="Pupils will be able to analyse and explain">EN: Analyse &amp; Explain</button>
                    <button type="button" class="sh-chip" data-sh-insert="学生能够正确理解并运用本课词汇造句。">中文: 理解与造句</button>
                    <button type="button" class="sh-chip" data-sh-insert="21世纪教学活动：分组讨论与成果展示">中文: 分组展示</button>
                </div>
            </section>
            <section class="sh-card" data-sh-item>
                <h4>Troubleshooting · 平行班 / 课表缺失</h4>
                <p>Missing a period? Check <strong>My Timetable (OCR)</strong> to confirm your active slots. Teaching parallel classes (e.g. 5A/5B)? Use <strong>⧉ Copy Class</strong> inside the card (reflection auto-clears).</p>
            </section>
        @elseif($helpContext === 'timetable')
            <section class="sh-card" data-sh-item>
                <h4>Timetable Photo &amp; Zero-AI CSV OCR</h4>
                <ol>
                    <li>Snap a clear photo of your Jadual Waktu or upload a <code>.csv</code> / <code>.txt</code> file.</li>
                    <li>Original photo is archived privately (SHA-256).</li>
                    <li>Review double periods if needed, then click <strong>Apply &amp; Activate</strong> to auto-fill Weekly RPH.</li>
                </ol>
            </section>
        @elseif($helpContext === 'management')
            <section class="sh-card" data-sh-item>
                <h4>School Leader &amp; Admin Guide</h4>
                <ul>
                    <li><strong>DELIMa Bulk Invite</strong>: Paste <code>@moe-dl.edu.my</code> lists freely; names and duplicates are cleaned automatically.</li>
                    <li><strong>Weekly Review</strong>: Check RPH Submission Reports for on-time rates and print weekly packets.</li>
                    <li><strong>Official Website</strong>: Configure school motto, Principal message, and PPD in setup/settings.</li>
                </ul>
            </section>
        @else
            <section class="sh-card" data-sh-item>
                <h4>{{ $helpIsDemo ? 'Ghost Demo 1-Minute Guided Tour' : 'Getting Started with eRPH Pro' }}</h4>
                <ol>
                    <li>Enter as <strong>Teacher</strong> and draft a lesson in <strong>Write RPH (Weekly)</strong>.</li>
                    <li>Use the top Ghost Sandbox bar to switch to <strong>Principal</strong>.</li>
                    <li>Open <strong>RPH Submission Reports</strong> or <strong>Annual Plan (RPT 2027)</strong>.</li>
                </ol>
            </section>
        @endif

        <section class="sh-card" data-sh-item>
            <h4>Quick Reference · 打印 / RPT 2027 / DELIMa</h4>
            <p>All prints (Single RPH, Weekly Packet, RPT 2027) format cleanly for A4 PDF via browser Print. Teachers sign in with Google Workspace or DELIMa (<code>@moe-dl.edu.my</code>).</p>
        </section>
    </div>

    <div class="sh-foot">
        <input type="search" id="sh-search" class="sh-search" placeholder="Filter help (e.g. 打印, 平行班, DELIMa, OCR, RPT)...">
        <div class="sh-support">
            <span>Can't find an answer?</span>
            <a href="mailto:hello@erphpro.com?subject={{ rawurlencode('eRPH Pro Support ['.$helpSchoolCode.' · '.$helpRoute.']') }}">Contact Support &rarr;</a>
        </div>
    </div>
</aside>

<script>
(function () {
    const fab = document.getElementById('sh-fab-btn');
    const dot = document.getElementById('sh-fab-dot');
    const drawer = document.getElementById('sh-drawer');
    const backdrop = document.getElementById('sh-backdrop');
    const closeBtn = document.getElementById('sh-close-btn');
    const search = document.getElementById('sh-search');
    if (!fab || !drawer || !backdrop) return;

    if (localStorage.getItem('erph_help_seen') === '1' && dot) dot.style.display = 'none';

    let lastEditable = null;
    document.addEventListener('focusin', (e) => {
        if (e.target && (e.target.tagName === 'TEXTAREA' || (e.target.tagName === 'INPUT' && e.target.type === 'text'))) {
            if (!drawer.contains(e.target)) lastEditable = e.target;
        }
    });

    const openDrawer = () => {
        drawer.classList.add('is-open');
        backdrop.classList.add('is-open');
        localStorage.setItem('erph_help_seen', '1');
        if (dot) dot.style.display = 'none';
    };
    const closeDrawer = () => {
        drawer.classList.remove('is-open');
        backdrop.classList.remove('is-open');
    };

    fab.addEventListener('click', openDrawer);
    closeBtn?.addEventListener('click', closeDrawer);
    backdrop.addEventListener('click', closeDrawer);

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && drawer.classList.contains('is-open')) closeDrawer();
        if (e.shiftKey && e.key === '?' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName || '')) {
            e.preventDefault();
            drawer.classList.contains('is-open') ? closeDrawer() : openDrawer();
        }
    });

    document.querySelectorAll('[data-sh-insert]').forEach((chip) => {
        chip.addEventListener('click', () => {
            const text = chip.getAttribute('data-sh-insert') || '';
            if (lastEditable) {
                lastEditable.value = lastEditable.value ? lastEditable.value + '\n' + text : text;
                lastEditable.dispatchEvent(new Event('input', { bubbles: true }));
                chip.textContent = 'Inserted ✓';
                setTimeout(() => closeDrawer(), 350);
            } else if (navigator.clipboard) {
                navigator.clipboard.writeText(text);
                chip.textContent = 'Copied ✓';
            }
        });
    });

    search?.addEventListener('input', (e) => {
        const q = (e.target.value || '').toLowerCase().trim();
        document.querySelectorAll('[data-sh-item]').forEach((item) => {
            item.style.display = !q || item.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
    });
})();
</script>
