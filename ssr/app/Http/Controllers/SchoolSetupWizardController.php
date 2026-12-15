<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Models\SchoolInvitation;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SchoolSetupWizardController extends Controller
{
    /**
     * Owner 3-field quick invite: recipient_email, school_code, school_name.
     */
    public function quickInvite(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $data = $request->validate([
            'recipient_email' => ['required', 'email:rfc', 'max:255'],
            'school_code' => ['required', 'string', 'min:3', 'max:32', 'regex:/^[A-Za-z0-9\-]+$/'],
            'school_name' => ['required', 'string', 'min:3', 'max:180'],
        ]);

        $schoolCode = strtoupper(trim($data['school_code']));
        $subdomain = strtolower($schoolCode);

        $result = DB::transaction(function () use ($data, $schoolCode, $subdomain, $request) {
            $school = School::query()->updateOrCreate(
                ['subdomain' => $subdomain],
                [
                    'name' => trim($data['school_name']),
                    'slug' => Str::slug($schoolCode.'-'.$data['school_name']),
                    'school_code' => $schoolCode,
                    'pic_email' => strtolower(trim($data['recipient_email'])),
                    'is_active' => true,
                ]
            );

            $invitation = SchoolInvitation::create([
                'school_id' => $school->id,
                'token' => bin2hex(random_bytes(24)),
                'recipient_email' => strtolower(trim($data['recipient_email'])),
                'role' => 'school_admin',
                'status' => 'pending',
                'invited_by' => auth('platform')->id() ?? $request->user()?->id,
                'expires_at' => now()->addDays(14),
            ]);

            return [$school, $invitation];
        });

        [$school, $invitation] = $result;
        $base = config('app.school_base_domain', 'erphpro.com');
        $setupUrl = $request->getScheme().'://'.$school->subdomain.'.'.$base.'/setup/'.$invitation->token;

        $auditLogger->record('school.quick_invited', $school, SchoolInvitation::class, (string) $invitation->id, [
            'recipient_email' => $invitation->recipient_email,
            'school_code' => $school->school_code,
        ]);

        return redirect()
            ->back()
            ->with('status', "Invitation created for {$school->name} ({$school->school_code}).")
            ->with('invite_setup_url', $setupUrl);
    }

    public function show(Request $request, string $token): View|RedirectResponse
    {
        $school = $request->attributes->get('school');
        $invitation = SchoolInvitation::query()
            ->where('school_id', $school->id)
            ->where('token', $token)
            ->firstOrFail();

        if ($school->onboarding_completed_at !== null || $invitation->status === 'completed') {
            return redirect()->route('school.home')->with('status', 'School setup is already completed.');
        }

        abort_unless($invitation->isUsable(), 410, 'This setup invitation has expired.');

        $pendingInvites = SchoolInvitation::query()
            ->where('school_id', $school->id)
            ->where('id', '!=', $invitation->id)
            ->where('status', 'pending')
            ->orderBy('role')
            ->get();

        return view('school.setup-wizard', compact('school', 'invitation', 'pendingInvites'));
    }

    public function save(Request $request, string $token, AuditLogger $auditLogger): RedirectResponse
    {
        $school = $request->attributes->get('school');
        $invitation = SchoolInvitation::query()
            ->where('school_id', $school->id)
            ->where('token', $token)
            ->firstOrFail();

        abort_unless($invitation->isUsable(), 410, 'This setup invitation has expired.');

        $data = $request->validate([
            'school_type' => ['nullable', 'in:SK,SJKC,SJKT,SMK,SMJK,SABK,Other'],
            'ppd_state' => ['nullable', 'string', 'max:160'],
            'motto' => ['nullable', 'string', 'max:255'],
            'principal_name' => ['nullable', 'string', 'max:160'],
            'welcome_message' => ['nullable', 'string', 'max:2000'],
            'vision' => ['nullable', 'string', 'max:1000'],
            'mission' => ['nullable', 'string', 'max:1000'],
            'school_hours' => ['nullable', 'string', 'max:160'],
            'theme_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'principal_email' => ['nullable', 'email:rfc', 'max:255'],
            'vice_principal_emails' => ['nullable', 'string', 'max:4000'],
            'teacher_emails' => ['nullable', 'string', 'max:20000'],
            'action' => ['nullable', 'in:save_draft,complete'],
        ]);

        $invitedCount = 0;

        DB::transaction(function () use ($school, $invitation, $data, &$invitedCount) {
            $school->update([
                'school_type' => $data['school_type'] ?? $school->school_type,
                'ppd_state' => $data['ppd_state'] ?? $school->ppd_state,
                'motto' => $data['motto'] ?? $school->motto,
                'principal_name' => $data['principal_name'] ?? $school->principal_name,
                'welcome_message' => $data['welcome_message'] ?? $school->welcome_message,
                'vision' => $data['vision'] ?? $school->vision,
                'mission' => $data['mission'] ?? $school->mission,
                'school_hours' => $data['school_hours'] ?? $school->school_hours,
                'theme_color' => $data['theme_color'] ?? ($school->theme_color ?: '#0f766e'),
            ]);

            $roleBuckets = [
                'principal' => $this->extractEmails((string) ($data['principal_email'] ?? '')),
                'vice_principal' => $this->extractEmails((string) ($data['vice_principal_emails'] ?? '')),
                'teacher' => $this->extractEmails((string) ($data['teacher_emails'] ?? '')),
            ];

            foreach ($roleBuckets as $role => $emails) {
                foreach ($emails as $email) {
                    $exists = SchoolInvitation::query()
                        ->where('school_id', $school->id)
                        ->where('recipient_email', $email)
                        ->where('status', 'pending')
                        ->exists();
                    if ($exists) {
                        continue;
                    }
                    SchoolInvitation::create([
                        'school_id' => $school->id,
                        'token' => bin2hex(random_bytes(24)),
                        'recipient_email' => $email,
                        'role' => $role,
                        'status' => 'pending',
                        'expires_at' => now()->addDays(30),
                    ]);
                    $invitedCount++;
                }
            }

            if (($data['action'] ?? 'complete') === 'complete') {
                $school->update(['onboarding_completed_at' => now()]);
                $invitation->update(['status' => 'completed', 'completed_at' => now()]);
            }
        });

        if (($data['action'] ?? 'complete') === 'save_draft') {
            return redirect()
                ->route('school.setup.show', ['token' => $token])
                ->with('status', "Draft saved! ({$invitedCount} new staff invitation(s) queued). You can resume anytime.");
        }

        $auditLogger->record('school.onboarding_completed', $school, SchoolInvitation::class, (string) $invitation->id, [
            'invited_staff_count' => $invitedCount,
        ]);

        return redirect()
            ->route('school.home')
            ->with('status', "Welcome! {$school->name} official website is now live ({$invitedCount} staff invitations queued).");
    }

    /**
     * Extract unique valid emails (DELIMa @moe-dl.edu.my, Gmail, Workspace) from messy pasted text.
     *
     * @return array<int, string>
     */
    public function extractEmails(string $raw): array
    {
        if (trim($raw) === '') {
            return [];
        }

        preg_match_all('/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/', $raw, $matches);

        return collect($matches[0] ?? [])
            ->map(fn (string $e) => strtolower(trim($e)))
            ->filter(fn (string $e) => filter_var($e, FILTER_VALIDATE_EMAIL) !== false)
            ->unique()
            ->values()
            ->all();
    }
}
