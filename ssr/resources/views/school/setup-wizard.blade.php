<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Welcome · Setup {{ $school->name }}</title>
    <link rel="stylesheet" href="{{ asset('css/erph-design-system.css') }}">
    <style>
        :root{--ink:#0f172a;--muted:#475569;--line:#e2e8f0;--canvas:#f8fafc;--brand:#0f766e;--soft:#f0fdfa}
        *{box-sizing:border-box}
        body{margin:0;background:var(--canvas);color:var(--ink);font:15px/1.55 Inter,ui-sans-serif,system-ui,sans-serif}
        .wrap{max-width:860px;margin:36px auto;padding:0 20px 64px}
        .header{text-align:center;margin-bottom:28px}
        .pill{display:inline-block;padding:5px 12px;border-radius:999px;background:var(--soft);border:1px solid #99f6e4;color:#115e59;font-size:12px;font-weight:800;letter-spacing:.06em;text-transform:uppercase}
        h1{margin:12px 0 8px;font-size:clamp(26px,4vw,40px);letter-spacing:-.04em}
        .card{background:#fff;border:1px solid var(--line);border-radius:18px;padding:26px;margin-bottom:18px;box-shadow:0 10px 28px rgba(15,23,42,.04)}
        .card h2{margin:0 0 6px;font-size:19px}
        .muted{color:var(--muted);font-size:13.5px;margin:0 0 16px}
        .grid-2{display:grid;grid-template-columns:repeat(2,1fr);gap:14px}
        label{display:block;font-size:12.5px;font-weight:700;color:#334155;margin-bottom:12px}
        input,select,textarea{width:100%;margin-top:6px;padding:10px 12px;border:1px solid #cbd5e1;border-radius:9px;font:inherit}
        textarea{min-height:92px;resize:vertical}
        .actions{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:20px}
        .btn{min-height:44px;padding:0 20px;border-radius:10px;border:1px solid transparent;background:var(--brand);color:#fff;font:700 14px/1 inherit;cursor:pointer}
        .btn.secondary{background:#fff;color:var(--ink);border-color:#cbd5e1}
        .alert{padding:12px 16px;border-radius:10px;background:var(--soft);border:1px solid #99f6e4;color:#115e59;font-weight:600;margin-bottom:18px}
        @media(max-width:700px){.grid-2{grid-template-columns:1fr}}
    </style>
</head>
<body>
<div class="wrap">
    <div class="header">
        <span class="pill">Welcome · {{ strtoupper((string) ($school->school_code ?: $school->subdomain)) }}</span>
        <h1>Set up {{ $school->name }}</h1>
        <p class="muted">Answer a few quick questions to launch your official school website, add school leaders, and invite your teachers.</p>
    </div>

    @if(session('status'))
        <div class="alert">{{ session('status') }}</div>
    @endif

    <form method="post" action="{{ route('school.setup.save', ['token' => $invitation->token]) }}">
        @csrf

        <section class="card">
            <h2>Step 1 · Official School Website</h2>
            <p class="muted">These details appear on your public school portal at <strong>{{ $school->subdomain }}.{{ config('app.school_base_domain', 'erphpro.com') }}</strong>.</p>
            <div class="grid-2">
                <label>School Type
                    <select name="school_type">
                        @foreach(['SK','SJKC','SJKT','SMK','SMJK','SABK','Other'] as $t)
                            <option value="{{ $t }}" @selected($school->school_type === $t)>{{ $t }}</option>
                        @endforeach
                    </select>
                </label>
                <label>PPD &amp; State
                    <input type="text" name="ppd_state" value="{{ old('ppd_state', $school->ppd_state) }}" placeholder="e.g. PPD Temerloh, Pahang">
                </label>
                <label>School Motto (Cogan Kata)
                    <input type="text" name="motto" value="{{ old('motto', $school->motto) }}" placeholder="e.g. Ilmu · Disiplin · Berbakti">
                </label>
                <label>School Hours (Waktu Persekolahan)
                    <input type="text" name="school_hours" value="{{ old('school_hours', $school->school_hours) }}" placeholder="Sesi Pagi: 7:30 PG – 1:00 PTG">
                </label>
                <label>Principal / Guru Besar Name
                    <input type="text" name="principal_name" value="{{ old('principal_name', $school->principal_name) }}" placeholder="e.g. Pn. Lim Mei Hua">
                </label>
                <label>Website Theme Color
                    <input type="color" name="theme_color" value="{{ old('theme_color', $school->theme_color ?: '#0f766e') }}" style="height:42px;padding:4px">
                </label>
            </div>
            <label>Principal's Welcome Message (Perutusan)
                <textarea name="welcome_message" placeholder="Write a short welcome message for teachers, parents, and visitors...">{{ old('welcome_message', $school->welcome_message) }}</textarea>
            </label>
            <div class="grid-2">
                <label>Vision (Visi)
                    <textarea name="vision">{{ old('vision', $school->vision) }}</textarea>
                </label>
                <label>Mission (Misi)
                    <textarea name="mission">{{ old('mission', $school->mission) }}</textarea>
                </label>
            </div>
        </section>

        <section class="card">
            <h2>Step 2 · School Management Team</h2>
            <p class="muted">Invite your Principal (Guru Besar / Pengetua) and Vice Principals (GPK). They will automatically get both Teaching &amp; Management access.</p>
            <label>Principal Email (DELIMa / Google Workspace)
                <input type="email" name="principal_email" value="{{ old('principal_email') }}" placeholder="gurubesar@moe-dl.edu.my">
            </label>
            <label>Vice Principal (GPK) Emails (one per line or comma-separated)
                <textarea name="vice_principal_emails" placeholder="gpk1@moe-dl.edu.my&#10;gpkhem@moe-dl.edu.my">{{ old('vice_principal_emails') }}</textarea>
            </label>
        </section>

        <section class="card">
            <h2>Step 3 · Bulk Invite Teachers</h2>
            <p class="muted">Paste your school's teacher emails (supports DELIMa <code>@moe-dl.edu.my</code>, Gmail, or copied lists with names like <code>Tan Mei Ling &lt;tan@moe-dl.edu.my&gt;</code> — we extract and deduplicate automatically).</p>
            <label>Teacher Emails
                <textarea name="teacher_emails" style="min-height:130px" placeholder="cikgu.aina@moe-dl.edu.my&#10;Tan Mei Ling <tan@moe-dl.edu.my>&#10;cikgu.kumar@moe-dl.edu.my">{{ old('teacher_emails') }}</textarea>
            </label>
            @if($pendingInvites->isNotEmpty())
                <p class="muted" style="margin-top:8px">Already queued: <strong>{{ $pendingInvites->count() }}</strong> staff invitation(s).</p>
            @endif
        </section>

        <div class="actions">
            <button class="btn secondary" type="submit" name="action" value="save_draft">Save Draft &amp; Resume Later</button>
            <button class="btn" type="submit" name="action" value="complete">Complete Setup &amp; Launch School Website &rarr;</button>
        </div>
    </form>
</div>
</body>
</html>
