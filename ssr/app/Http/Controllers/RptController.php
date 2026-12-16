<?php

namespace App\Http\Controllers;

use App\Services\RptCalendar2027Service;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RptController extends Controller
{
    public function index(Request $request, RptCalendar2027Service $rptService): View
    {
        return view('rpt.index', $this->buildViewData($request, $rptService));
    }

    public function print(Request $request, RptCalendar2027Service $rptService): View
    {
        return view('rpt.print', $this->buildViewData($request, $rptService));
    }

    private function buildViewData(Request $request, RptCalendar2027Service $rptService): array
    {
        $school = $request->attributes->get('school');
        $subjects = $rptService->availableSubjects($school);
        $subject = trim((string) $request->query('subject', $subjects[0] ?? 'Bahasa Melayu'));
        $yearLevel = max(1, min(6, (int) $request->query('year_level', 1)));
        $group = strtoupper((string) $request->query('group', 'B')) === 'A' ? 'A' : 'B';

        $rows = $rptService->generateForSubject($school, $subject, $yearLevel, $group);
        $teachingWeeks = collect($rows)->where('type', 'teaching')->count();
        $holidayWeeks = collect($rows)->where('type', 'holiday')->count();

        return compact(
            'school',
            'subjects',
            'subject',
            'yearLevel',
            'group',
            'rows',
            'teachingWeeks',
            'holidayWeeks'
        );
    }
}
