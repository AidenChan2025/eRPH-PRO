@if(isset($school) && ($school->subdomain === 'demo' || $school->is_demo))
<div id="erph-demo-banner" style="position:sticky;top:0;z-index:999;background:#0f172a;color:#f8fafc;padding:9px 20px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;font:600 12.5px/1.4 Inter,ui-sans-serif,system-ui,sans-serif;border-bottom:2px solid #14b8a6">
    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
        <span style="display:inline-flex;align-items:center;gap:6px;padding:3px 9px;border-radius:999px;background:#115e59;color:#ccfbf1;font-size:11px;font-weight:800;letter-spacing:.04em">GHOST DEMO SANDBOX</span>
        <span>All edits stay in your browser cache only — server data is never modified.</span>
    </div>
    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap">
        <span style="color:#94a3b8;font-size:11px">Switch role:</span>
        @foreach(['teacher' => 'Teacher', 'principal' => 'Principal', 'school_admin' => 'School Admin'] as $rKey => $rLabel)
            <form method="post" action="{{ route('school.demo.enter') }}" style="display:inline;margin:0" data-demo-bypass="1">
                @csrf
                <input type="hidden" name="role" value="{{ $rKey }}">
                <button type="submit" style="padding:4px 9px;border-radius:6px;border:1px solid #334155;background:#1e293b;color:#e2e8f0;font:600 11.5px/1 inherit;cursor:pointer">{{ $rLabel }}</button>
            </form>
        @endforeach
        <button type="button" id="erph-demo-reset" style="padding:4px 10px;border-radius:6px;border:1px solid #f43f5e;background:transparent;color:#fda4af;font:700 11.5px/1 inherit;cursor:pointer">Reset Demo</button>
    </div>
</div>
<script>
(function () {
    const STORAGE_KEY = 'erph_demo_plans_v1';
    const loadPlans = () => {
        try { return JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]'); } catch { return []; }
    };
    const savePlans = (plans) => {
        try { localStorage.setItem(STORAGE_KEY, JSON.stringify(plans)); } catch {}
    };

    const resetBtn = document.getElementById('erph-demo-reset');
    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            localStorage.removeItem(STORAGE_KEY);
            localStorage.removeItem('erph_demo_ai_used');
            window.location.reload();
        });
    }

    // Intercept mutating forms in Demo Sandbox so changes stay in browser cache only
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!form || form.hasAttribute('data-demo-bypass')) return;
        const method = (form.getAttribute('method') || 'get').toLowerCase();
        if (method === 'get') return;
        const action = form.getAttribute('action') || '';
        if (action.includes('/demo/enter') || action.includes('/logout')) return;

        e.preventDefault();
        const fd = new FormData(form);
        const plans = loadPlans();

        if (action.endsWith('/rph') || action.includes('/rph/weekly/generate') || action.includes('/rph/weekly/clone')) {
            plans.unshift({
                date: fd.get('lesson_date') || new Date().toISOString().slice(0, 10),
                subject: fd.get('subject') || 'Bahasa Melayu (Demo)',
                class_name: fd.get('class_name') || '5 Bestari',
                title: fd.get('title') || 'Browser Sandbox RPH Draft',
                status: 'Draft (Local Cache)'
            });
            savePlans(plans);
        } else if (action.includes('/rph/weekly/submit')) {
            plans.forEach(p => { if (String(p.status).startsWith('Draft')) p.status = 'Submitted (Local Cache)'; });
            savePlans(plans);
        }

        const toast = document.createElement('div');
        toast.textContent = 'Saved in your browser demo cache (server database unchanged).';
        toast.style.cssText = 'position:fixed;bottom:20px;right:20px;z-index:9999;background:#0f766e;color:#fff;padding:12px 18px;border-radius:10px;font:600 13px/1.4 Inter,sans-serif;box-shadow:0 12px 30px rgba(15,23,42,.25)';
        document.body.appendChild(toast);
        setTimeout(() => {
            if (action.endsWith('/rph')) {
                window.location.href = '{{ route("rph.weekly") }}';
            } else {
                window.location.reload();
            }
        }, 700);
    }, true);

    // Hydrate browser-cached demo plans into SSR tables on refresh
    document.addEventListener('DOMContentLoaded', function () {
        const plans = loadPlans();
        if (!plans.length) return;
        const tbody = document.querySelector('#lesson-plans table tbody, .panel table tbody');
        if (!tbody) return;
        plans.forEach(function (p) {
            const tr = document.createElement('tr');
            tr.style.background = '#f0fdfa';
            tr.innerHTML = '<td><strong>' + p.date + '</strong></td>' +
                '<td><strong>' + p.subject + '</strong><div class="muted">' + p.class_name + '</div></td>' +
                '<td><span style="color:#0f766e;font-weight:700">' + p.status + '</span></td>';
            tbody.prepend(tr);
        });
    });
})();
</script>
@endif
