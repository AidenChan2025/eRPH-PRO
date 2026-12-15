@extends('public.layout')
@section('title', 'FAQ · eRPH Pro')
@section('content')
<style>
    .faq-wrap{--ink:#0f172a;--muted:#475569;--line:#e2e8f0;--soft:#f0fdfa;--brand:#0f766e;--brand-dark:#115e59}
    .faq-hero{display:grid;grid-template-columns:1.15fr .85fr;gap:36px;align-items:center;padding:64px 0 42px;border-bottom:1px solid var(--line)}
    .faq-hero h1{margin:12px 0 14px;font-size:clamp(32px,4.4vw,52px);line-height:1.06;letter-spacing:-.04em;color:var(--ink)}
    .faq-hero p{margin:0;color:var(--muted);font-size:16px;line-height:1.65}
    .faq-search{margin-top:20px;display:flex;gap:10px}
    .faq-search input{flex:1;min-height:44px;padding:0 14px;border:1px solid #cbd5e1;border-radius:10px;font:inherit}
    .faq-box{padding:24px;border:1px solid #99f6e4;border-radius:16px;background:var(--soft)}
    .faq-box strong{display:block;font-size:15px;color:var(--brand-dark);margin-bottom:6px}
    .faq-box p{margin:0 0 14px;font-size:13.5px;color:var(--muted)}
    .faq-cats{display:grid;gap:36px;padding:48px 0 72px}
    .faq-cat h2{margin:0 0 14px;font-size:21px;letter-spacing:-.02em;color:var(--ink)}
    .faq-items{display:grid;gap:10px}
    .faq-item{border:1px solid var(--line);border-radius:12px;background:#fff;padding:16px 20px}
    .faq-item summary{cursor:pointer;font-weight:700;font-size:15px;color:var(--ink);list-style:none;display:flex;justify-content:space-between;align-items:center;gap:12px}
    .faq-item summary::after{content:"+";color:var(--brand);font-size:18px;font-weight:800}
    .faq-item[open] summary::after{content:"−"}
    .faq-item p{margin:10px 0 0;color:var(--muted);font-size:14px;line-height:1.65}
    @media(max-width:860px){.faq-hero{grid-template-columns:1fr}}
</style>
<main class="faq-wrap">
    <section class="faq-hero">
        <div>
            <span class="eyebrow">Frequently Asked Questions</span>
            <h1>Clear answers for teachers, principals, and school admins.</h1>
            <p>Everything you need to know about school subdomains, DELIMa / Google Workspace sign-in, weekly RPH workflows, timetable OCR, and data security.</p>
            <div class="faq-search">
                <input id="faq-filter" type="search" placeholder="Search questions (e.g. DELIMa, OCR, KP2027, transfer, billing)...">
            </div>
        </div>
        <aside class="faq-box">
            <strong>Need a private answer?</strong>
            <p>Open a ticket in our support centre and follow the conversation through a secure private link—no account required.</p>
            <a class="button" href="https://support.erphpro.com/solutions">Open Support Centre</a>
        </aside>
    </section>

    <section class="faq-cats" id="faq-container">
        <div class="faq-cat">
            <h2>1. Teachers &amp; Daily RPH Workflow</h2>
            <div class="faq-items">
                <details class="faq-item" open>
                    <summary>How do I access my school workspace?</summary>
                    <p>Visit your school's dedicated subdomain (for example, <code>cbc7075.erphpro.com</code>) and sign in with your authorised Google Workspace or DELIMa (<code>@moe-dl.edu.my</code>) account. No separate password is required.</p>
                </details>
                <details class="faq-item" open>
                    <summary>How does Timetable Photo / CSV OCR work without AI?</summary>
                    <p>You can snap a photo of your Jadual Waktu or upload a CSV/TXT file. eRPH Pro archives the original file privately, extracts your weekly periods using offline local Tesseract OCR or deterministic CSV/text parsing (zero API cost), and lets you generate an entire week of draft RPHs in one click.</p>
                </details>
                <details class="faq-item">
                    <summary>Are KP2027 Tahun 1 and KSSR DSKP standards built in?</summary>
                    <p>Yes. Official BPK, M43 KSSR DSKP, and KP2027 Tahun 1 curriculum standards are pre-seeded so teachers can search and attach SK/SP directly inside their lesson plans.</p>
                </details>
                <details class="faq-item">
                    <summary>What happens to my RPH records if I transfer to another school?</summary>
                    <p>Your eRPH Pro identity stays with you. Your former school retains the official archived copy of approved RPHs created during your tenure, while you can export your personal templates and join your new school without creating a new account.</p>
                </details>
            </div>
        </div>

        <div class="faq-cat">
            <h2>2. Principals, Vice Principals &amp; School Onboarding</h2>
            <div class="faq-items">
                <details class="faq-item" open>
                    <summary>How fast can our school get set up?</summary>
                    <p>Once the Platform Owner sends an invitation to your school administrator's email, clicking the link launches an interactive 4-step setup wizard: configure your school's official website, add your Principal and Vice Principals, and paste or upload your teachers' emails in bulk.</p>
                </details>
                <details class="faq-item">
                    <summary>Can a Principal or Vice Principal who also teaches use one workspace?</summary>
                    <p>Yes. Our role-adaptive workspace separates Personal Teaching (write &amp; submit your own RPH) and School Management (review teachers' RPHs, view reports) in one unified sidebar—no logging out or switching accounts.</p>
                </details>
                <details class="faq-item">
                    <summary>How do PPD or JPN inspectors view our RPH records?</summary>
                    <p>School administrators can issue time-limited, read-only Inspector accounts scoped strictly to your school. Access expires automatically and every view is recorded in the school audit log.</p>
                </details>
            </div>
        </div>

        <div class="faq-cat">
            <h2>3. Security, Privacy &amp; Support</h2>
            <div class="faq-items">
                <details class="faq-item">
                    <summary>Is our school's data isolated from other schools?</summary>
                    <p>Yes. Every school runs on its own host-bound subdomain with strict server-side <code>school_id</code> tenant scoping, host-isolated session cookies, and no-store cache headers on sensitive prints and archived files.</p>
                </details>
                <details class="faq-item">
                    <summary>Will AI make account, approval, or security decisions?</summary>
                    <p>No. AI assistance is strictly optional (for drafting or ticket classification). Security, billing, identity, access, deletion, and RPH approval decisions always remain with authorised humans.</p>
                </details>
            </div>
        </div>
    </section>
</main>
<script>
document.getElementById('faq-filter')?.addEventListener('input', function (e) {
    var q = (e.target.value || '').toLowerCase().trim();
    document.querySelectorAll('.faq-item').forEach(function (item) {
        var text = item.textContent.toLowerCase();
        var match = !q || text.includes(q);
        item.style.display = match ? '' : 'none';
        if (q && match) item.open = true;
    });
});
</script>
@endsection
