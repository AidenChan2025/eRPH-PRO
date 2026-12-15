<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DemoSandboxService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SchoolHomeController extends Controller
{
    public function __invoke(Request $request): View
    {
        $school = $request->attributes->get('school');

        if (!$school && strtolower($request->getHost()) === strtolower((string) config('app.school_base_domain', 'erphpro.com'))) {
            return view('public-home');
        }

        return view('school-home', compact('school'));
    }

    public function demoEnter(Request $request, DemoSandboxService $demoSandbox): RedirectResponse
    {
        $school = $request->attributes->get('school');
        abort_unless($demoSandbox->isDemoSchool($school), 404);

        $role = in_array($request->input('role'), ['teacher', 'principal', 'school_admin'], true)
            ? (string) $request->input('role')
            : 'school_admin';

        $accountMap = [
            'school_admin' => ['email' => 'demo@erphpro.com', 'name' => 'Demo Administrator', 'position' => 'School Administrator / Guru ICT'],
            'principal' => ['email' => 'demo-principal@erphpro.com', 'name' => 'Guru Besar (Demo)', 'position' => 'Guru Besar / Principal'],
            'teacher' => ['email' => 'demo-teacher@erphpro.com', 'name' => 'Cikgu Aina (Demo)', 'position' => 'Guru Akademik'],
        ];
        $spec = $accountMap[$role];

        $demoUser = User::query()->updateOrCreate(
            ['email' => $spec['email']],
            ['name' => $spec['name'], 'password' => bcrypt('demo-only-password')]
        );
        $school->members()->syncWithoutDetaching([$demoUser->id => ['role' => $role, 'status' => 'active']]);
        \App\Models\TeacherProfile::withoutGlobalScopes()->updateOrCreate(
            ['school_id' => $school->id, 'user_id' => $demoUser->id],
            ['position' => $spec['position'], 'employment_status' => 'active']
        );

        Auth::login($demoUser);
        $request->session()->regenerate();
        $request->session()->put('auth.host_binding', strtolower($request->getHost()));

        return redirect()->route('workspace.dashboard')->with('status', "Signed in to Demo School as {$spec['name']} ({$role}).");
    }
}
