<?php

namespace App\Http\Controllers;

use App\Models\LessonPlan;
use App\Models\LessonPlanSubmission;
use App\Models\SchoolSetting;
use App\Models\TeacherClassAssignment;
use App\Models\TeacherProfile;
use App\Models\TeacherTimetableEntry;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WeeklyLessonPlanController extends Controller
{
    public function index(Request $request)
    {
        $school = $request->attributes->get('school');
        $profile = TeacherProfile::where('school_id', $school->id)
            ->where('user_id', $request->user()->id)
            ->first();

        $weekStart = $this->resolveWeekStart($request->query('week_start'));
        $weekEnd = $weekStart->copy()->addDays(6);
        $prevWeekStart = $weekStart->copy()->subWeek();
        $nextWeekStart = $weekStart->copy()->addWeek();

        $plans = $profile
            ? LessonPlan::query()
                ->where('school_id', $school->id)
                ->where('teacher_profile_id', $profile->id)
                ->whereBetween('lesson_date', [$weekStart->toDateString(), $weekEnd->toDateString()])
                ->with(['versions'])
                ->orderBy('lesson_date')
                ->orderBy('id')
                ->get()
            : collect();

        $prevWeekCount = $profile
            ? LessonPlan::query()
                ->where('school_id', $school->id)
                ->where('teacher_profile_id', $profile->id)
                ->whereBetween('lesson_date', [$prevWeekStart->toDateString(), $prevWeekStart->copy()->addDays(6)->toDateString()])
                ->count()
            : 0;

        $timetableCount = $profile
            ? TeacherTimetableEntry::query()
                ->where('school_id', $school->id)
                ->where('teacher_profile_id', $profile->id)
                ->where('is_active', true)
                ->count()
            : 0;

        $counts = [
            'total' => $plans->count(),
            'draft' => $plans->where('status', 'draft')->count(),
            'returned' => $plans->where('status', 'returned')->count(),
            'submitted' => $plans->where('status', 'submitted')->count(),
            'approved' => $plans->where('status', 'approved')->count(),
        ];
        $submittableCount = $counts['draft'] + $counts['returned'];

        return view('lesson-plans.weekly', compact(
            'school',
            'profile',
            'weekStart',
            'weekEnd',
            'prevWeekStart',
            'nextWeekStart',
            'plans',
            'prevWeekCount',
            'timetableCount',
            'counts',
            'submittableCount'
        ));
    }

    public function cloneWeek(Request $request, AuditLogger $auditLogger)
    {
        $school = $request->attributes->get('school');
        $profile = TeacherProfile::where('school_id', $school->id)
            ->where('user_id', $request->user()->id)
            ->first();
        abort_unless($profile, 422, 'A teacher profile is required before cloning lesson plans.');

        $data = $request->validate([
            'source_week_start' => ['required', 'date'],
            'target_week_start' => ['required', 'date', 'different:source_week_start'],
        ]);

        $sourceStart = Carbon::parse($data['source_week_start'])->startOfWeek(Carbon::MONDAY);
        $sourceEnd = $sourceStart->copy()->addDays(6);
        $targetStart = Carbon::parse($data['target_week_start'])->startOfWeek(Carbon::MONDAY);
        $targetEnd = $targetStart->copy()->addDays(6);
        $dayShift = (int) $sourceStart->diffInDays($targetStart, false);

        $sourcePlans = LessonPlan::query()
            ->where('school_id', $school->id)
            ->where('teacher_profile_id', $profile->id)
            ->whereBetween('lesson_date', [$sourceStart->toDateString(), $sourceEnd->toDateString()])
            ->with(['versions'])
            ->orderBy('lesson_date')
            ->orderBy('id')
            ->get();

        if ($sourcePlans->isEmpty()) {
            return redirect()
                ->route('rph.weekly', ['week_start' => $targetStart->toDateString()])
                ->with('status', 'No lesson plans found in the selected source week to clone.');
        }

        $activeAssignmentIds = TeacherClassAssignment::query()
            ->where('teacher_profile_id', $profile->id)
            ->where('is_active', true)
            ->pluck('id')
            ->all();

        $existingKeys = LessonPlan::query()
            ->where('school_id', $school->id)
            ->where('teacher_profile_id', $profile->id)
            ->whereBetween('lesson_date', [$targetStart->toDateString(), $targetEnd->toDateString()])
            ->with(['versions'])
            ->get()
            ->map(function (LessonPlan $plan): string {
                $latest = $plan->versions->sortByDesc('version')->first();
                $startTime = is_array($latest?->content) ? ($latest->content['start_time'] ?? '') : '';
                return implode('|', [
                    $plan->lesson_date->toDateString(),
                    mb_strtolower(trim($plan->subject)),
                    mb_strtolower(trim($plan->class_name)),
                    $startTime,
                ]);
            })
            ->flip();

        $createdCount = 0;
        $skippedCount = 0;

        DB::transaction(function () use (
            $sourcePlans,
            $dayShift,
            $school,
            $profile,
            $request,
            $activeAssignmentIds,
            &$existingKeys,
            &$createdCount,
            &$skippedCount
        ) {
            foreach ($sourcePlans as $sourcePlan) {
                $latestVersion = $sourcePlan->versions->sortByDesc('version')->first();
                $content = is_array($latestVersion?->content) ? $latestVersion->content : [];
                $newDate = $sourcePlan->lesson_date->copy()->addDays($dayShift);
                $startTime = $content['start_time'] ?? '';

                $dedupeKey = implode('|', [
                    $newDate->toDateString(),
                    mb_strtolower(trim($sourcePlan->subject)),
                    mb_strtolower(trim($sourcePlan->class_name)),
                    $startTime,
                ]);

                if ($existingKeys->has($dedupeKey)) {
                    $skippedCount++;
                    continue;
                }

                // Clear per-lesson execution fields so teachers enter fresh reflection & attendance
                unset(
                    $content['reflection'],
                    $content['attendance_present'],
                    $content['attendance_total'],
                    $content['intervention_reason']
                );
                $content['week_no'] = $newDate->isoWeek();

                $assignmentId = in_array($sourcePlan->teacher_class_assignment_id, $activeAssignmentIds, true)
                    ? $sourcePlan->teacher_class_assignment_id
                    : null;

                $cloned = LessonPlan::create([
                    'school_id' => $school->id,
                    'teacher_profile_id' => $profile->id,
                    'teacher_class_assignment_id' => $assignmentId,
                    'curriculum_item_id' => $sourcePlan->curriculum_item_id,
                    'lesson_date' => $newDate->toDateString(),
                    'subject' => $sourcePlan->subject,
                    'class_name' => $sourcePlan->class_name,
                    'teaching_mode' => $sourcePlan->teaching_mode ?? 'solo',
                    'is_relief' => false,
                    'relief_reason' => null,
                    'status' => 'draft',
                    'current_version' => 1,
                ]);

                $cloned->versions()->create([
                    'version' => 1,
                    'created_by' => $request->user()->id,
                    'source' => 'weekly_clone',
                    'content' => $content,
                ]);

                $existingKeys->put($dedupeKey, true);
                $createdCount++;
            }
        });

        $auditLogger->record('lesson_plan.week_cloned', $school, LessonPlan::class, (string) $profile->id, [
            'source_week_start' => $sourceStart->toDateString(),
            'target_week_start' => $targetStart->toDateString(),
            'created' => $createdCount,
            'skipped' => $skippedCount,
        ]);

        return redirect()
            ->route('rph.weekly', ['week_start' => $targetStart->toDateString()])
            ->with('status', "Cloned {$createdCount} lesson plan(s) to week of {$targetStart->format('d M Y')} ({$skippedCount} skipped as existing).");
    }

    public function generateFromTimetable(Request $request, AuditLogger $auditLogger)
    {
        $school = $request->attributes->get('school');
        $profile = TeacherProfile::where('school_id', $school->id)
            ->where('user_id', $request->user()->id)
            ->first();
        abort_unless($profile, 422, 'A teacher profile is required before generating lesson plans.');

        $data = $request->validate([
            'week_start' => ['required', 'date'],
        ]);

        $weekStart = Carbon::parse($data['week_start'])->startOfWeek(Carbon::MONDAY);
        $weekEnd = $weekStart->copy()->addDays(6);

        $entries = TeacherTimetableEntry::query()
            ->where('school_id', $school->id)
            ->where('teacher_profile_id', $profile->id)
            ->where('is_active', true)
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();

        if ($entries->isEmpty()) {
            return redirect()
                ->route('timetable.index')
                ->with('status', 'Upload and apply your timetable first to auto-generate weekly RPH drafts.');
        }

        $existingKeys = LessonPlan::query()
            ->where('school_id', $school->id)
            ->where('teacher_profile_id', $profile->id)
            ->whereBetween('lesson_date', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->with(['versions'])
            ->get()
            ->map(function (LessonPlan $plan): string {
                $latest = $plan->versions->sortByDesc('version')->first();
                $startTime = is_array($latest?->content) ? ($latest->content['start_time'] ?? '') : '';
                return implode('|', [
                    $plan->lesson_date->toDateString(),
                    mb_strtolower(trim($plan->subject)),
                    mb_strtolower(trim($plan->class_name)),
                    $startTime,
                ]);
            })
            ->flip();

        $createdCount = 0;
        $skippedCount = 0;

        DB::transaction(function () use (
            $entries,
            $weekStart,
            $school,
            $profile,
            $request,
            &$existingKeys,
            &$createdCount,
            &$skippedCount
        ) {
            foreach ($entries as $entry) {
                $lessonDate = $weekStart->copy()->addDays(max(0, $entry->day_of_week - 1));
                $dedupeKey = implode('|', [
                    $lessonDate->toDateString(),
                    mb_strtolower(trim($entry->subject)),
                    mb_strtolower(trim($entry->class_name)),
                    $entry->start_time,
                ]);

                if ($existingKeys->has($dedupeKey)) {
                    $skippedCount++;
                    continue;
                }

                $plan = LessonPlan::create([
                    'school_id' => $school->id,
                    'teacher_profile_id' => $profile->id,
                    'lesson_date' => $lessonDate->toDateString(),
                    'subject' => $entry->subject,
                    'class_name' => $entry->class_name,
                    'teaching_mode' => 'solo',
                    'is_relief' => false,
                    'status' => 'draft',
                    'current_version' => 1,
                ]);

                $plan->versions()->create([
                    'version' => 1,
                    'created_by' => $request->user()->id,
                    'source' => 'timetable_auto',
                    'content' => [
                        'title' => "{$entry->subject} ({$entry->class_name})",
                        'start_time' => $entry->start_time,
                        'end_time' => $entry->end_time,
                        'week_no' => $lessonDate->isoWeek(),
                        'notes' => $entry->room ? "Room: {$entry->room}" : null,
                    ],
                ]);

                $existingKeys->put($dedupeKey, true);
                $createdCount++;
            }
        });

        $auditLogger->record('lesson_plan.generated_from_timetable', $school, LessonPlan::class, (string) $profile->id, [
            'week_start' => $weekStart->toDateString(),
            'created' => $createdCount,
            'skipped' => $skippedCount,
        ]);

        return redirect()
            ->route('rph.weekly', ['week_start' => $weekStart->toDateString()])
            ->with('status', "Generated {$createdCount} draft RPH(s) from your timetable ({$skippedCount} skipped as existing).");
    }

    public function batchSubmit(Request $request, AuditLogger $auditLogger)
    {
        $school = $request->attributes->get('school');
        $profile = TeacherProfile::where('school_id', $school->id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $data = $request->validate([
            'week_start' => ['required', 'date'],
        ]);

        $weekStart = Carbon::parse($data['week_start'])->startOfWeek(Carbon::MONDAY);
        $weekEnd = $weekStart->copy()->addDays(6);

        $plans = LessonPlan::query()
            ->where('school_id', $school->id)
            ->where('teacher_profile_id', $profile->id)
            ->whereBetween('lesson_date', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->whereIn('status', ['draft', 'returned'])
            ->get();

        if ($plans->isEmpty()) {
            return redirect()
                ->route('rph.weekly', ['week_start' => $weekStart->toDateString()])
                ->with('status', 'No draft or returned lesson plans to submit for this week.');
        }

        $settings = SchoolSetting::firstOrCreate(['school_id' => $school->id]);
        $deadline = $settings->active_week_deadline;
        $submittedAt = now();
        $submissionStatus = $deadline && $submittedAt->copy()->startOfDay()->gt($deadline->copy()->startOfDay()) ? 'late' : 'on_time';

        DB::transaction(function () use ($plans, $settings, $school, $profile, $deadline, $submittedAt, $submissionStatus) {
            foreach ($plans as $plan) {
                LessonPlanSubmission::updateOrCreate(
                    ['lesson_plan_id' => $plan->id, 'week_no' => $settings->active_week],
                    [
                        'school_id' => $school->id,
                        'teacher_profile_id' => $profile->id,
                        'deadline' => $deadline,
                        'submitted_at' => $submittedAt,
                        'status' => $submissionStatus,
                    ]
                );
                $plan->update([
                    'status' => 'submitted',
                    'submitted_at' => $submittedAt,
                ]);
            }
        });

        $auditLogger->record('lesson_plan.batch_submitted', $school, LessonPlan::class, (string) $profile->id, [
            'week_start' => $weekStart->toDateString(),
            'week_no' => $settings->active_week,
            'count' => $plans->count(),
            'status' => $submissionStatus,
            'lesson_plan_ids' => $plans->pluck('id')->all(),
        ]);

        return redirect()
            ->route('rph.weekly', ['week_start' => $weekStart->toDateString()])
            ->with('status', "Submitted {$plans->count()} lesson plan(s) for review.");
    }

    public function printWeek(Request $request)
    {
        $school = $request->attributes->get('school');
        $membership = $request->attributes->get('membership');
        $isSchoolReviewer = in_array($membership?->role, ['school_admin', 'principal', 'vice_principal'], true);

        $requestedTeacherId = $request->query('teacher_profile_id');
        if ($requestedTeacherId !== null && $requestedTeacherId !== '') {
            $teacher = TeacherProfile::query()
                ->where('school_id', $school->id)
                ->with('user')
                ->findOrFail($requestedTeacherId);

            $isOwner = $teacher->user_id === $request->user()->id;
            abort_unless($isOwner || $isSchoolReviewer, 403);
        } else {
            $teacher = TeacherProfile::query()
                ->where('school_id', $school->id)
                ->where('user_id', $request->user()->id)
                ->with('user')
                ->firstOrFail();
        }

        $weekStart = $this->resolveWeekStart($request->query('week_start'));
        $weekEnd = $weekStart->copy()->addDays(6);

        $plans = LessonPlan::query()
            ->where('school_id', $school->id)
            ->where('teacher_profile_id', $teacher->id)
            ->whereBetween('lesson_date', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->with(['versions'])
            ->orderBy('lesson_date')
            ->orderBy('id')
            ->get()
            ->map(function (LessonPlan $plan) {
                $plan->setRelation('latestVersion', $plan->versions->firstWhere('version', $plan->current_version) ?? $plan->versions->sortByDesc('version')->first());
                return $plan;
            });

        return view('lesson-plans.weekly-print', compact(
            'school',
            'teacher',
            'weekStart',
            'weekEnd',
            'plans'
        ));
    }

    private function resolveWeekStart(?string $weekStart): Carbon
    {
        if ($weekStart) {
            try {
                return Carbon::parse($weekStart)->startOfWeek(Carbon::MONDAY);
            } catch (\Throwable) {
                // Fall back to current week
            }
        }

        return now()->startOfWeek(Carbon::MONDAY);
    }
}
