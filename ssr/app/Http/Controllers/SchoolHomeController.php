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

        $demoUser = User::query()->where('email', 'demo@erphpro.com')->firstOrFail();

        Auth::login($demoUser);
        $request->session()->regenerate();
        $request->session()->put('auth_bound_host', strtolower($request->getHost()));

        return redirect()->route('workspace.dashboard')->with('status', 'Signed in to the interactive Demo School workspace.');
    }
}
