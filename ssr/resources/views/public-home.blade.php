@extends('public.layout')

@section('title', 'eRPH Pro · Modern KPM RPH & School Operations Platform for Malaysia')

@section('content')
<style>
    .home-wrap{--ink:#0f172a;--muted:#475569;--line:#e2e8f0;--surface:#ffffff;--soft:#f0fdfa;--brand:#0f766e;--brand-dark:#115e59;--navy:#0f172a}
    .home-hero{position:relative;display:grid;grid-template-columns:minmax(0,.92fr) minmax(460px,1.08fr);gap:52px;align-items:center;padding:72px 0 64px}
    .home-hero::before{content:"";position:absolute;inset:-40px -60px 0;background:radial-gradient(circle at 18% 20%,rgba(15,118,110,.09),transparent 45%),radial-gradient(circle at 82% 15%,rgba(14,165,233,.08),transparent 42%);pointer-events:none;z-index:-1}
    .hero-badge{display:inline-flex;align-items:center;gap:8px;padding:6px 12px;border-radius:999px;background:var(--soft);border:1px solid #99f6e4;color:var(--brand-dark);font-size:12px;font-weight:700;letter-spacing:.02em}
    .hero-badge i{width:7px;height:7px;border-radius:50%;background:var(--brand)}
    .home-hero h1{margin:16px 0 18px;font-size:clamp(40px,5.2vw,68px);line-height:1.03;letter-spacing:-.045em;color:var(--ink)}
    .home-hero h1 span{color:var(--brand)}
    .home-hero .lead{max-width:520px;margin:0;font-size:17px;line-height:1.65;color:var(--muted)}
    .hero-actions{display:flex;flex-wrap:wrap;gap:12px;margin-top:28px}
    .hero-actions .button{min-height:46px;padding:0 20px;border-radius:11px;font-weight:700}
    .hero-proof{display:flex;flex-wrap:wrap;gap:14px 20px;margin-top:26px;color:var(--muted);font-size:12.5px;font-weight:600}
    .hero-proof span{display:inline-flex;align-items:center;gap:7px}
    .hero-proof i{width:6px;height:6px;border-radius:50%;background:var(--brand)}

    /* Interactive Workspace Preview */
    .preview-card{border:1px solid #cbd5e1;border-radius:20px;background:#fff;box-shadow:0 28px 65px rgba(15,23,42,.12);overflow:hidden}
    .preview-bar{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 16px;background:#f8fafc;border-bottom:1px solid var(--line)}
    .preview-dots{display:flex;gap:6px}
    .preview-dots span{width:9px;height:9px;border-radius:50%;background:#cbd5e1}
    .preview-url{padding:4px 12px;border-radius:999px;background:#fff;border:1px solid var(--line);font-size:11px;font-weight:700;color:var(--muted)}
    .preview-tabs{display:flex;gap:6px;padding:10px 14px;background:#fff;border-bottom:1px solid var(--line)}
    .preview-tab{border:1px solid transparent;background:transparent;color:var(--muted);padding:7px 12px;border-radius:8px;font:700 12px/1 inherit;cursor:pointer;transition:.15s}
    .preview-tab.active{background:var(--soft);color:var(--brand-dark);border-color:#99f6e4}
    .preview-pane{display:none;padding:18px}
    .preview-pane.active{display:block}
    .kpi-strip{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:16px}
    .kpi-box{padding:12px;border:1px solid var(--line);border-radius:11px;background:#f8fafc}
    .kpi-box small{display:block;color:var(--muted);font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.06em}
    .kpi-box strong{display:block;margin-top:4px;font-size:22px;letter-spacing:-.04em;color:var(--ink)}
    .preview-list{display:grid;gap:8px}
    .preview-row{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:11px 12px;border:1px solid var(--line);border-radius:10px;background:#fff}
    .preview-row strong{display:block;font-size:13px;color:var(--ink)}
    .preview-row small{display:block;font-size:11px;color:var(--muted)}
    .pill{display:inline-block;padding:4px 9px;border-radius:999px;font-size:10.5px;font-weight:700}
    .pill.teal{background:#ccfbf1;color:#115e59}
    .pill.amber{background:#fef3c7;color:#92400e}
    .pill.blue{background:#dbeafe;color:#1d4ed8}

    /* Trust / Metrics Band */
    .metrics-band{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;padding:24px 0 12px;border-top:1px solid var(--line);border-bottom:1px solid var(--line)}
    .metric-item{padding:10px 14px}
    .metric-item b{display:block;color:var(--brand);font-size:11px;letter-spacing:.1em;text-transform:uppercase}
    .metric-item strong{display:block;margin-top:4px;font-size:16px;color:var(--ink)}
    .metric-item span{display:block;margin-top:3px;font-size:12.5px;color:var(--muted)}

    /* Bento Grid */
    .section{padding:76px 0}
    .section-head{max-width:680px;margin-bottom:36px}
    .section-head h2{margin:10px 0 10px;font-size:clamp(30px,4vw,46px);line-height:1.08;letter-spacing:-.04em;color:var(--ink)}
    .section-head p{margin:0;color:var(--muted);font-size:16px;line-height:1.6}
    .bento-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}
    .bento-card{padding:24px;border:1px solid var(--line);border-radius:18px;background:#fff;box-shadow:0 8px 24px rgba(15,23,42,.035);transition:transform .18s,box-shadow .18s}
    .bento-card:hover{transform:translateY(-2px);box-shadow:0 16px 36px rgba(15,23,42,.07)}
    .bento-tag{display:inline-block;padding:4px 10px;border-radius:999px;background:var(--soft);color:var(--brand-dark);font-size:11px;font-weight:700;margin-bottom:14px}
    .bento-card h3{margin:0 0 8px;font-size:19px;letter-spacing:-.02em;color:var(--ink)}
    .bento-card p{margin:0;font-size:13.5px;line-height:1.6;color:var(--muted)}

    /* Dark Workflow + Audit Section */
    .dark-band{margin:12px -28px;padding:72px 28px;border-radius:24px;background:linear-gradient(155deg,#0f172a 0%,#132a2e 100%);color:#fff}
    .dark-grid{display:grid;grid-template-columns:1.1fr .9fr;gap:42px;align-items:start}
    .dark-band h2{margin:10px 0 12px;font-size:clamp(28px,3.6vw,44px);line-height:1.1;letter-spacing:-.035em;color:#fff}
    .dark-band .lead-dark{color:#cbd5e1;font-size:15px;line-height:1.65;margin:0 0 28px}
    .steps-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:14px}
    .step-box{padding:18px;border-radius:14px;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.12)}
    .step-box b{color:#5eead4;font-size:11px;letter-spacing:.1em;text-transform:uppercase}
    .step-box h3{margin:8px 0 6px;font-size:17px;color:#fff}
    .step-box p{margin:0;font-size:13px;color:#cbd5e1;line-height:1.55}
    .audit-panel{padding:20px;border-radius:18px;background:rgba(15,23,42,.75);border:1px solid rgba(255,255,255,.14)}
    .audit-panel header{display:flex;justify-content:space-between;padding-bottom:12px;border-bottom:1px solid rgba(255,255,255,.12);font-size:11px;color:#94a3b8;font-weight:700;text-transform:uppercase;letter-spacing:.08em}
    .audit-row{display:grid;grid-template-columns:8px 1fr auto;gap:12px;align-items:center;padding:13px 0;border-bottom:1px solid rgba(255,255,255,.08)}
    .audit-row:last-child{border-bottom:0}
    .audit-row i{width:8px;height:8px;border-radius:50%;background:#2dd4bf}
    .audit-row strong{display:block;font-size:12.5px;color:#fff}
    .audit-row small{display:block;font-size:11px;color:#94a3b8;margin-top:2px}
    .audit-row time{font-size:11px;color:#94a3b8}

    /* Pricing / Deployment Tiers */
    .pricing-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}
    .price-card{padding:26px;border:1px solid var(--line);border-radius:18px;background:#fff;display:flex;flex-direction:column;justify-content:space-between}
    .price-card.featured{border:2px solid var(--brand);box-shadow:0 20px 45px rgba(15,118,110,.12)}
    .price-card h3{margin:6px 0;font-size:20px;color:var(--ink)}
    .price-val{font-size:32px;font-weight:800;letter-spacing:-.04em;color:var(--ink);margin:10px 0 4px}
    .price-val small{font-size:13px;font-weight:600;color:var(--muted)}
    .price-list{list-style:none;padding:0;margin:18px 0 24px;display:grid;gap:9px;font-size:13.5px;color:var(--muted)}
    .price-list li::before{content:"✓ ";color:var(--brand);font-weight:800}

    /* Final CTA */
    .cta-box{padding:52px 32px;border-radius:22px;background:var(--soft);border:1px solid #99f6e4;text-align:center;margin:20px 0 48px}
    .cta-box h2{margin:8px auto 12px;max-width:640px;font-size:clamp(28px,4vw,44px);line-height:1.1;letter-spacing:-.04em;color:var(--ink)}
    .cta-box p{margin:0 auto 24px;max-width:520px;color:var(--muted);font-size:15.5px}

    @media(max-width:960px){
        .home-hero,.dark-grid,.bento-grid,.pricing-grid{grid-template-columns:1fr}
        .metrics-band{grid-template-columns:repeat(2,1fr)}
        .dark-band{margin:12px -16px;padding:48px 18px;border-radius:16px}
    }
    @media(max-width:600px){
        .metrics-band,.steps-grid,.kpi-strip{grid-template-columns:1fr}
    }
</style>

<main class="home-wrap">
    <section class="home-hero">
        <div>
            <span class="hero-badge"><i></i>Built for Malaysian Schools · SK · SJKC · SJKT · SMK</span>
            <h1>Write a full week of <span>KPM RPH</span> in minutes, not Sunday nights.</h1>
            <p class="lead">eRPH Pro unifies Jadual Waktu OCR, official KP2027 &amp; KSSR DSKP standards, weekly RPH batch submission, and Principal approval packets inside your school's own secure subdomain.</p>
            <div class="hero-actions">
                <a class="button" href="mailto:hello@erphpro.com?subject=eRPH%20Pro%20School%20Pilot">Request School Subdomain</a>
                <a class="button secondary" href="{{ route('public.features') }}">Explore All Features</a>
            </div>
            <div class="hero-proof">
                <span><i></i>KP2027 Tahun 1 &amp; KSSR DSKP</span>
                <span><i></i>Photo / CSV Timetable OCR</span>
                <span><i></i>Google Workspace SSO</span>
            </div>
        </div>

        <div class="preview-card" aria-label="Interactive eRPH Pro workspace preview">
            <div class="preview-bar">
                <div class="preview-dots"><span></span><span></span><span></span></div>
                <div class="preview-url">cbc7075.erphpro.com</div>
                <span class="pill teal">Live SSR</span>
            </div>
            <div class="preview-tabs" role="tablist">
                <button class="preview-tab active" type="button" data-tab="weekly">Weekly RPH</button>
                <button class="preview-tab" type="button" data-tab="ocr">Timetable OCR</button>
                <button class="preview-tab" type="button" data-tab="review">Principal Review</button>
            </div>

            <div class="preview-pane active" data-pane="weekly">
                <div class="kpi-strip">
                    <div class="kpi-box"><small>Week 41 Plans</small><strong>18</strong></div>
                    <div class="kpi-box"><small>Submitted</small><strong>15</strong></div>
                    <div class="kpi-box"><small>Approved</small><strong>12</strong></div>
                </div>
                <div class="preview-list">
                    <div class="preview-row">
                        <div><strong>Bahasa Melayu · 5 Bestari</strong><small>Mon 07:40–08:40 · Kata Adjektif (DSKP 5.1.2)</small></div>
                        <span class="pill teal">Approved</span>
                    </div>
                    <div class="preview-row">
                        <div><strong>Matematik · 4 Arif</strong><small>Tue 09:10–10:10 · Pecahan &amp; Perpuluhan</small></div>
                        <span class="pill blue">Submitted</span>
                    </div>
                    <div class="preview-row">
                        <div><strong>Sains · 5 Bestari</strong><small>Wed 10:30–11:30 · Jirim &amp; Bahan (Auto-generated)</small></div>
                        <span class="pill amber">Draft</span>
                    </div>
                </div>
            </div>

            <div class="preview-pane" data-pane="ocr">
                <div class="kpi-strip">
                    <div class="kpi-box"><small>Source</small><strong>Photo / CSV</strong></div>
                    <div class="kpi-box"><small>Extracted</small><strong>24 Slots</strong></div>
                    <div class="kpi-box"><small>Archive</small><strong>SHA-256</strong></div>
                </div>
                <div class="preview-list">
                    <div class="preview-row">
                        <div><strong>Isnin · 07:40 – 08:10</strong><small>Bahasa Melayu · 5 Bestari · Bilik 5B</small></div>
                        <span class="pill teal">Matched</span>
                    </div>
                    <div class="preview-row">
                        <div><strong>Selasa · 08:40 – 09:40</strong><small>华文 · 3M · KP2027 Ready</small></div>
                        <span class="pill teal">Matched</span>
                    </div>
                    <div class="preview-row">
                        <div><strong>1-Click Action</strong><small>Generate entire week's RPH drafts from active timetable</small></div>
                        <span class="pill blue">Zero-AI Ready</span>
                    </div>
                </div>
            </div>

            <div class="preview-pane" data-pane="review">
                <div class="kpi-strip">
                    <div class="kpi-box"><small>On-Time Rate</small><strong>96%</strong></div>
                    <div class="kpi-box"><small>Pending Queue</small><strong>4</strong></div>
                    <div class="kpi-box"><small>Inspector Mode</small><strong>Scoped</strong></div>
                </div>
                <div class="preview-list">
                    <div class="preview-row">
                        <div><strong>Cikgu Aina · Week 41 Packet</strong><small>18 lessons · Ready for Guru Besar sign-off</small></div>
                        <span class="pill teal">Print PDF</span>
                    </div>
                    <div class="preview-row">
                        <div><strong>Cikgu Lim · Week 41 Packet</strong><small>Returned with feedback · Version 2 resubmitted</small></div>
                        <span class="pill blue">Review</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="metrics-band" aria-label="Platform highlights">
        <div class="metric-item"><b>01 / Curriculum</b><strong>KP2027 &amp; KSSR Built-In</strong><span>Official BPK &amp; M43 DSKP standards searchable inside every RPH.</span></div>
        <div class="metric-item"><b>02 / Timetable</b><strong>Snap Photo or Upload CSV</strong><span>Archive original Jadual Waktu &amp; auto-generate weekly RPH drafts.</span></div>
        <div class="metric-item"><b>03 / Isolation</b><strong>Dedicated Subdomain</strong><span>Strict tenant isolation with Google Workspace SSO per school.</span></div>
        <div class="metric-item"><b>04 / Compliance</b><strong>KPM Print &amp; Audit Trail</strong><span>Multi-page weekly approval packets with full immutable audit logs.</span></div>
    </section>

    <section class="section">
        <div class="section-head">
            <span class="eyebrow">Everything a Malaysian school needs</span>
            <h2>Designed for real classroom speed and real administrative control.</h2>
            <p>Stop chasing WhatsApp PDFs, broken Excel sheets, and scattered Google Docs. Every role works from one clean, server-rendered system.</p>
        </div>
        <div class="bento-grid">
            <article class="bento-card">
                <span class="bento-tag">Timetable OCR &amp; Archive</span>
                <h3>Snap your Jadual Waktu once</h3>
                <p>Upload a timetable photo or CSV. eRPH Pro archives the original file privately, extracts your weekly periods (offline Tesseract / CSV zero-AI or Vision AI), and populates your teaching schedule.</p>
            </article>
            <article class="bento-card">
                <span class="bento-tag">Weekly RPH Planner</span>
                <h3>1-click weekly generation &amp; batch submit</h3>
                <p>Generate an entire week of draft RPHs from your timetable, or clone last week's plans with reflections automatically cleared. Submit the whole week for review in one click.</p>
            </article>
            <article class="bento-card">
                <span class="bento-tag">KP2027 &amp; KSSR DSKP</span>
                <h3>Official standards at your fingertips</h3>
                <p>Search and attach Content Standards (SK), Learning Standards (SP), and KP2027 Tahun 1 curriculum items directly without flipping through 200-page PDFs.</p>
            </article>
            <article class="bento-card">
                <span class="bento-tag">KPM Approval Packet</span>
                <h3>Print-ready weekly sign-off</h3>
                <p>Export a single-lesson KPM RPH or a complete weekly packet with cover summary table and Teacher + Guru Besar / Principal verification signature blocks.</p>
            </article>
            <article class="bento-card">
                <span class="bento-tag">Multi-School Security</span>
                <h3>Your school, your subdomain</h3>
                <p>Every school operates on its own host-isolated subdomain with Google Workspace SSO, role-based permissions, and time-limited read-only inspector accounts.</p>
            </article>
            <article class="bento-card">
                <span class="bento-tag">Beyond RPH</span>
                <h3>Student Affairs, PBD &amp; Co-Teaching</h3>
                <p>Track student attendance, discipline, PBD mastery levels, co-teaching splits, and teacher transfers across academic years without losing historical records.</p>
            </article>
        </div>
    </section>

    <section class="dark-band">
        <div class="dark-grid">
            <div>
                <span class="eyebrow" style="color:#5eead4">How it works</span>
                <h2>From timetable photo to Principal sign-off in 4 steps.</h2>
                <p class="lead-dark">Every action is versioned, tenant-scoped, and attributable—so teachers save hours every week and school leaders always have inspection-ready records.</p>
                <div class="steps-grid">
                    <div class="step-box"><b>Step 01</b><h3>Upload Timetable</h3><p>Snap a photo or upload CSV to archive and activate your weekly schedule.</p></div>
                    <div class="step-box"><b>Step 02</b><h3>Generate Week</h3><p>Auto-create draft RPHs for every class slot or clone from last week.</p></div>
                    <div class="step-box"><b>Step 03</b><h3>Batch Submit</h3><p>Attach DSKP standards, complete reflections, and submit the whole week at once.</p></div>
                    <div class="step-box"><b>Step 04</b><h3>Approve &amp; Print</h3><p>Principals review on-time rates, approve or return, and print weekly KPM packets.</p></div>
                </div>
            </div>
            <div class="audit-panel">
                <header><span>Live Audit Trail</span><span>cbc7075.erphpro.com</span></header>
                <div class="audit-row"><i></i><div><strong>timetable.applied</strong><small>Cikgu Lim · 24 weekly periods activated</small></div><time>08:12</time></div>
                <div class="audit-row"><i></i><div><strong>lesson_plan.generated_from_timetable</strong><small>Week 41 · 18 draft RPHs created</small></div><time>08:14</time></div>
                <div class="audit-row"><i></i><div><strong>lesson_plan.batch_submitted</strong><small>18 plans submitted on time before Friday deadline</small></div><time>14:30</time></div>
                <div class="audit-row"><i></i><div><strong>lesson_plan.review_decided</strong><small>Approved by Guru Besar · Version 1 locked</small></div><time>16:05</time></div>
                <div class="audit-row"><i></i><div><strong>inspector.access_granted</strong><small>PPD Officer · Read-only 48h scope</small></div><time>Yesterday</time></div>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="section-head">
            <span class="eyebrow">Simple school plans</span>
            <h2>Start with a guided school pilot, scale across your whole staff.</h2>
            <p>No per-teacher setup headaches. We provision your school subdomain and onboard your administrators directly.</p>
        </div>
        <div class="pricing-grid">
            <div class="price-card">
                <div>
                    <span class="eyebrow">Pilot</span>
                    <h3>School Trial</h3>
                    <div class="price-val">Free <small>/ 30 days</small></div>
                    <ul class="price-list">
                        <li>Dedicated school subdomain</li>
                        <li>Google Workspace SSO</li>
                        <li>Weekly RPH &amp; Timetable OCR</li>
                        <li>KP2027 &amp; KSSR DSKP Bank</li>
                    </ul>
                </div>
                <a class="button secondary" href="mailto:hello@erphpro.com?subject=eRPH%20Pro%20School%20Trial">Start School Trial</a>
            </div>
            <div class="price-card featured">
                <div>
                    <span class="eyebrow">Most Popular</span>
                    <h3>School Pro</h3>
                    <div class="price-val">Whole School <small>/ annual</small></div>
                    <ul class="price-list">
                        <li>Unlimited teachers &amp; RPH archives</li>
                        <li>Principal review queue &amp; KPM packets</li>
                        <li>Student Affairs, PBD &amp; Co-teaching</li>
                        <li>Temporary PPD / Inspector access</li>
                        <li>Priority human support centre</li>
                    </ul>
                </div>
                <a class="button" href="mailto:hello@erphpro.com?subject=eRPH%20Pro%20School%20Pro">Request School Quote</a>
            </div>
            <div class="price-card">
                <div>
                    <span class="eyebrow">Multi-School</span>
                    <h3>PPD / Group</h3>
                    <div class="price-val">Custom <small>/ network</small></div>
                    <ul class="price-list">
                        <li>Multi-school onboarding &amp; training</li>
                        <li>Cross-school teacher transfer support</li>
                        <li>Custom curriculum &amp; reporting</li>
                        <li>Dedicated SLA &amp; rollout engineer</li>
                    </ul>
                </div>
                <a class="button secondary" href="https://support.erphpro.com/solutions">Contact Support</a>
            </div>
        </div>
    </section>

    <section class="cta-box">
        <span class="eyebrow">Ready to modernize your school's RPH?</span>
        <h2>Give your teachers back their weekends.</h2>
        <p>Request your school's dedicated subdomain or visit our support centre to see onboarding guides and live answers.</p>
        <div class="actions" style="justify-content:center">
            <a class="button" href="mailto:hello@erphpro.com?subject=eRPH%20Pro%20access">Request School Access</a>
            <a class="button secondary" href="https://support.erphpro.com/solutions">Open Support Centre</a>
        </div>
    </section>
</main>

<script>
document.querySelectorAll('.preview-tab').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var target = btn.getAttribute('data-tab');
        document.querySelectorAll('.preview-tab').forEach(function (b) { b.classList.toggle('active', b === btn); });
        document.querySelectorAll('.preview-pane').forEach(function (p) { p.classList.toggle('active', p.getAttribute('data-pane') === target); });
    });
});
</script>

@guest
<aside id="login-invite" class="login-invite" hidden role="dialog" aria-modal="false" aria-labelledby="login-invite-title"><button type="button" class="login-invite-close" aria-label="Dismiss">×</button><span class="eyebrow">School workspace</span><h2 id="login-invite-title">Ready to continue your school work?</h2><p>Sign in with your authorised Google Workspace account.</p><a class="button" href="{{ route('owner.auth.google.redirect') }}">Continue with Google</a></aside>
<style>.login-invite{position:fixed;right:22px;bottom:22px;z-index:20;width:min(360px,calc(100vw - 44px));padding:22px;border:1px solid var(--line);border-radius:18px;background:#fff;box-shadow:0 20px 55px #17203322}.login-invite[hidden]{display:none}.login-invite h2{margin:10px 0 6px;font-size:24px}.login-invite p{margin:0;color:var(--muted);font-size:14px}.login-invite .button{margin-top:18px;background:var(--accent);color:#fff}.login-invite-close{position:absolute;right:12px;top:8px;border:0;background:none;color:var(--muted);font-size:25px;cursor:pointer}</style>
<script>(()=>{const k='erphpro.login-invite.dismissed';const e=document.getElementById('login-invite');if(!e||sessionStorage.getItem(k))return;e.hidden=false;e.querySelector('button').addEventListener('click',()=>{sessionStorage.setItem(k,'1');e.hidden=true})})();</script>
@endguest
@endsection
