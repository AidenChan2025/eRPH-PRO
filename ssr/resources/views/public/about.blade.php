@extends('public.layout')
@section('title', 'About · eRPH Pro')
@section('content')
<style>
    .about-wrap{--ink:#0f172a;--muted:#475569;--line:#e2e8f0;--soft:#f0fdfa;--brand:#0f766e;--brand-dark:#115e59}
    .about-hero{display:grid;grid-template-columns:1.15fr .85fr;gap:42px;align-items:center;padding:68px 0 48px;border-bottom:1px solid var(--line)}
    .about-hero h1{margin:12px 0 16px;font-size:clamp(34px,4.6vw,56px);line-height:1.06;letter-spacing:-.04em;color:var(--ink)}
    .about-hero p{margin:0;color:var(--muted);font-size:17px;line-height:1.65}
    .about-card{padding:26px;border:1px solid #99f6e4;border-radius:18px;background:var(--soft)}
    .about-card strong{display:block;font-size:15px;color:var(--brand-dark);margin-bottom:8px}
    .about-card p{margin:0 0 16px;font-size:14px;color:var(--muted)}
    .about-pills{display:grid;gap:10px}
    .about-pill{display:flex;justify-content:space-between;align-items:center;padding:10px 14px;border-radius:10px;background:#fff;border:1px solid #ccfbf1;font-size:13px;font-weight:700;color:var(--ink)}
    .about-pill b{color:var(--brand)}
    .about-section{padding:64px 0}
    .about-section h2{margin:8px 0 12px;font-size:clamp(26px,3.4vw,40px);letter-spacing:-.035em;color:var(--ink)}
    .ownership-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:18px;margin-top:28px}
    .own-box{padding:26px;border:1px solid var(--line);border-radius:18px;background:#fff}
    .own-box h3{margin:10px 0 8px;font-size:20px;color:var(--ink)}
    .own-box p{margin:0 0 14px;color:var(--muted);font-size:14px;line-height:1.6}
    .own-box ul{margin:0;padding-left:18px;color:var(--muted);font-size:13.5px;display:grid;gap:7px}
    .principles-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:16px;margin-top:26px}
    .principle{padding:22px;border:1px solid var(--line);border-radius:16px;background:#fff}
    .principle b{color:var(--brand);font-size:11px;letter-spacing:.1em;text-transform:uppercase}
    .principle h3{margin:8px 0 6px;font-size:18px;color:var(--ink)}
    .principle p{margin:0;color:var(--muted);font-size:13.5px;line-height:1.6}
    @media(max-width:860px){.about-hero,.ownership-grid,.principles-grid{grid-template-columns:1fr}}
</style>
<main class="about-wrap">
    <section class="about-hero">
        <div>
            <span class="eyebrow">About eRPH Pro</span>
            <h1>Built for the real rhythm of Malaysian schools.</h1>
            <p>eRPH Pro replaces fragmented Excel sheets, WhatsApp PDFs, and brittle shared folders with one calm, server-rendered school operations platform—designed from day one for SK, SJKC, SJKT, and SMK teams.</p>
        </div>
        <aside class="about-card">
            <strong>Our operating commitment</strong>
            <p>Every feature is judged by one test: does it save a teacher time on Sunday night while giving school leaders cleaner, inspection-ready records on Monday morning?</p>
            <div class="about-pills">
                <span class="about-pill"><span>Zero-AI &amp; Optional Vision OCR</span><b>01</b></span>
                <span class="about-pill"><span>Strict School Tenant Isolation</span><b>02</b></span>
                <span class="about-pill"><span>Human-in-the-Loop Decisions</span><b>03</b></span>
            </div>
        </aside>
    </section>

    <section class="about-section" style="border-bottom:1px solid var(--line)">
        <span class="eyebrow">Data Ownership &amp; Portability</span>
        <h2>Teachers keep their craft. Schools keep their official records.</h2>
        <p style="max-width:660px;color:var(--muted);font-size:15.5px;margin:0">In Malaysian schools, teachers transfer between schools throughout their careers. eRPH Pro separates personal teaching assets from official school archives by design.</p>
        <div class="ownership-grid">
            <article class="own-box">
                <span class="eyebrow">For Teachers</span>
                <h3>Personal teaching assets travel with you</h3>
                <p>Your platform identity is never locked to a single school. When you transfer to a new school, you keep your account and can export or reuse your personal templates.</p>
                <ul>
                    <li>One Google Workspace / DELIMa (`@moe-dl.edu.my`) identity across schools</li>
                    <li>Exportable personal lesson plan templates and teaching history</li>
                    <li>Former school cannot access your new school's drafts</li>
                </ul>
            </article>
            <article class="own-box">
                <span class="eyebrow">For Schools &amp; Principals</span>
                <h3>Official compliance archives stay with the school</h3>
                <p>Every approved RPH, weekly submission record, and review decision created during a teacher's service remains archived under the school's own subdomain.</p>
                <ul>
                    <li>Host-isolated school subdomain (`schoolcode.erphpro.com`)</li>
                    <li>Immutable audit trail for approvals, returns, and inspector access</li>
                    <li>Time-limited, read-only PPD / JPN inspector accounts</li>
                </ul>
            </article>
        </div>
    </section>

    <section class="about-section">
        <span class="eyebrow">Engineering Principles</span>
        <h2>Useful before impressive.</h2>
        <div class="principles-grid">
            <article class="principle"><b>01 / Workflow</b><h3>Make the next action obvious</h3><p>Timetable upload, weekly RPH generation, submission, and Principal review read as one connected flow—never buried across five separate tools.</p></article>
            <article class="principle"><b>02 / Security</b><h3>Keep school boundaries visible</h3><p>Authentication, tenant scoping, and permissions are enforced server-side on every request. No school can ever read another school's records.</p></article>
            <article class="principle"><b>03 / Governance</b><h3>Reserve judgement for people</h3><p>Automation assists with timetable parsing and ticket routing, while approvals, access grants, billing, and security decisions stay with authorised humans.</p></article>
            <article class="principle"><b>04 / Longevity</b><h3>Fast, durable server-rendered architecture</h3><p>Built on Laravel SSR and relational SQL so schools get instant page loads, clean KPM print output, and reliable long-term backups.</p></article>
        </div>
    </section>
</main>
@endsection
