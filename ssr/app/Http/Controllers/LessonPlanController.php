<?php

namespace App\Http\Controllers;

use App\Models\LessonPlan;
use App\Models\TeacherProfile;
use App\Models\SchoolSetting;
use App\Models\LessonPlanSubmission;
use App\Models\SchoolTimetableSlot;
use App\Models\TeacherClassAssignment;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class LessonPlanController extends Controller
{
    public function create(Request $request)
    {
        $school = $request->attributes->get('school');
        $profile = TeacherProfile::where('school_id', $school->id)->where('user_id', $request->user()->id)->first();
        $assignments = $profile ? TeacherClassAssignment::query()->with(['schoolClass', 'academicYear'])->where('teacher_profile_id', $profile->id)->where('is_active', true)->orderBy('subject')->get() : collect();
        $weekStart = $request->query('week_start')
            ? \Carbon\Carbon::parse((string) $request->query('week_start'))->startOfWeek(\Carbon\Carbon::MONDAY)
            : now()->startOfWeek(\Carbon\Carbon::MONDAY);
        $weekEnd = $weekStart->copy()->addDays(6);

        $timetableEntries = $profile
            ? \App\Models\TeacherTimetableEntry::query()
                ->where('school_id', $school->id)
                ->where('teacher_profile_id', $profile->id)
                ->where('is_active', true)
                ->orderBy('day_of_week')
                ->orderBy('start_time')
                ->get()
            : collect();

        $weekPlans = $profile
            ? LessonPlan::query()
                ->where('school_id', $school->id)
                ->where('teacher_profile_id', $profile->id)
                ->whereBetween('lesson_date', [$weekStart->toDateString(), $weekEnd->toDateString()])
                ->with(['versions'])
                ->orderBy('lesson_date')
                ->orderBy('id')
                ->get()
            : collect();

        $user = $request->user();
        $isPaidPlan = (bool) ($user->is_pro ?? false)
            || \Illuminate\Support\Facades\DB::table('school_subscriptions')
                ->where('school_id', $school->id)
                ->whereIn('status', ['active', 'trialing'])
                ->exists();
        $freeGenerationsUsed = (int) ($user->free_ai_generations_used ?? 0);

        return view('lesson-plans.create', [
            'school' => $school,
            'assignments' => $assignments,
            'slots' => SchoolTimetableSlot::where('school_id', $school->id)->where('is_active', true)->orderBy('day_of_week')->orderBy('sort_order')->get(),
            'weekStart' => $weekStart,
            'weekEnd' => $weekEnd,
            'timetableEntries' => $timetableEntries,
            'weekPlans' => $weekPlans,
            'isPaidPlan' => $isPaidPlan,
            'freeGenerationsUsed' => $freeGenerationsUsed,
        ]);
    }

    public function autoGenerate(Request $request)
    {
        $school = $request->attributes->get('school');
        $user = $request->user();
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:120'],
            'class_name' => ['nullable', 'string', 'max:120'],
            'title' => ['nullable', 'string', 'max:240'],
            'content_standard' => ['nullable', 'string', 'max:2000'],
            'standards' => ['nullable', 'string', 'max:2000'],
            'lang' => ['nullable', 'in:ms,en,zh,ta'],
        ]);

        $isPaid = (bool) ($user->is_pro ?? false)
            || \Illuminate\Support\Facades\DB::table('school_subscriptions')
                ->where('school_id', $school->id)
                ->whereIn('status', ['active', 'trialing'])
                ->exists();

        $used = (int) (\Illuminate\Support\Facades\DB::table('users')->where('id', $user->id)->value('free_ai_generations_used') ?? 0);
        if (! $isPaid && $used >= 3) {
            return response()->json([
                'upgrade_required' => true,
                'is_paid' => false,
                'used' => $used,
                'limit' => 3,
                'remaining' => 0,
                'message' => 'Free trial limit (3/3) reached. Upgrade to unlock unlimited RPH generation.',
            ], 402);
        }

        if (! $isPaid) {
            $used++;
            \Illuminate\Support\Facades\DB::table('users')
                ->where('id', $user->id)
                ->update(['free_ai_generations_used' => $used]);
        }

        $lang = $data['lang'] ?? 'ms';
        $subject = trim($data['subject']);
        $topic = trim((string) (($data['title'] ?? '') ?: $subject));
        $sp = trim((string) (($data['standards'] ?? '') ?: (($data['content_standard'] ?? '') ?: $topic)));

        $generated = match ($lang) {
            'en' => [
                'objectives' => "By the end of the lesson, pupils will be able to:\n1. Identify and explain key concepts of {$topic} based on {$sp}.\n2. Complete guided group tasks and individual exercises accurately.",
                'activities' => "1. Induction Set (5 min): Teacher displays visual stimulus related to {$topic} and elicits prior knowledge.\n2. Development / PAK-21 (40 min): Pupils collaborate in groups (Think-Pair-Share / Gallery Walk) to explore {$sp} and present findings.\n3. Closure (15 min): Teacher summarizes key takeaways and conducts quick PBD formative check.",
                'assessment' => 'Observation, Oral Q&A, Written Worksheet (PBD TP 4)',
                'emk' => 'Language, Values, Creative Thinking · PAK-21: Gallery Walk',
                'reflection' => '__/30 pupils achieved the learning objectives. __ pupils were given guided support.',
            ],
            'zh' => [
                'objectives' => "本课结束前，学生能够：\n1. 根据「{$sp}」，正确理解并说出《{$topic}》的核心概念。\n2. 在小组合作与课堂练习中准确完成相关学习任务。",
                'activities' => "1. 导入（5分钟）：教师展示与《{$topic}》相关的情境图/提问，引发学生兴趣与旧有经验。\n2. 发展与21世纪教学（40分钟）：教师讲解重点，学生分组进行协作探究（Think-Pair-Share / 分组展示），落实「{$sp}」。\n3. 总结与评估（15分钟）：师生共同归纳要点，教师进行随堂口头与书面评估。",
                'assessment' => '课堂观察、口头问答、活页练习（PBD TP 4）',
                'emk' => '语言、道德价值、高层次思维（KBAT）· PAK-21：分组展示',
                'reflection' => '__/30 位学生达标，__ 位学生进行课后辅导。',
            ],
            'ta' => [
                'objectives' => "பாட இறுதியில் மாணவர்கள்:\n1. {$sp} அடிப்படையில் {$topic} பற்றிய முக்கியக் கருத்துகளை அடையாளம் காண்பர்.\n2. குழு மற்றும் தனிநபர் பயிற்சிகளைச் சரியாகச் செய்வர்.",
                'activities' => "1. பீடிகை (5 நிமிடம்): {$topic} தொடர்பான படங்கள் மூலம் மாணவர்களின் ஆர்வத்தைத் தூண்டுதல்.\n2. வளர்ச்சி / PAK-21 (40 நிமிடம்): குழு கலந்துரையாடல் மூலம் {$sp} பயிற்சி செய்தல்.\n3. முடிவு (15 நிமிடம்): பாடச் சுருக்கம் மற்றும் மதிப்பீடு.",
                'assessment' => 'உற்றுநோக்கல், வாய்மொழி, எழுத்துப் பயிற்சி (PBD TP 4)',
                'emk' => 'மொழி, நன்னெறி · PAK-21: குழு கலந்துரையாடல்',
                'reflection' => '__/30 மாணவர்கள் கற்றல் நோக்கத்தை அடைந்தனர். __ மாணவர்களுக்கு வழிகாட்டல் வழங்கப்பட்டது.',
            ],
            default => [
                'objectives' => "Pada akhir PdPc, murid dapat:\n1. Mengenal pasti dan menghuraikan isi utama {$topic} berdasarkan {$sp}.\n2. Menyelesaikan aktiviti kumpulan serta latihan pengukuhan dengan tepat.",
                'activities' => "1. Set Induksi (5 minit): Guru memaparkan bahan rangsangan berkaitan {$topic} dan bersoal jawab dengan murid.\n2. Perkembangan / PAK-21 (40 minit): Murid berbincang secara berkumpulan (Gallery Walk / Think-Pair-Share) bagi menguasai {$sp} dan membentangkan hasil.\n3. Penutup (15 minit): Guru merumuskan isi pelajaran dan menjalankan pentaksiran formatif.",
                'assessment' => 'Pemerhatian, Lisan & Lembaran Kerja (PBD TP 4)',
                'emk' => 'Bahasa, Nilai Murni, KBAT · PAK-21: Gallery Walk',
                'reflection' => '__/30 orang murid mencapai objektif PdPc. __ orang murid diberikan bimbingan susulan.',
            ],
        };

        return response()->json([
            'upgrade_required' => false,
            'is_paid' => $isPaid,
            'used' => $used,
            'limit' => 3,
            'remaining' => $isPaid ? null : max(0, 3 - $used),
            'data' => $generated,
        ]);
    }

    public function edit(Request $request, LessonPlan $lessonPlan)
    {
        $school = $request->attributes->get('school');
        $profile = TeacherProfile::where('school_id', $school->id)->where('user_id', $request->user()->id)->firstOrFail();
        abort_unless($lessonPlan->school_id === $school->id && $lessonPlan->teacher_profile_id === $profile->id, 403);
        abort_if(in_array($lessonPlan->status, ['approved', 'archived'], true), 422, 'Approved and archived lesson plans are read-only.');
        $version = $lessonPlan->versions()->latest('version')->firstOrFail();
        $assignments = TeacherClassAssignment::query()->with(['schoolClass', 'academicYear'])->where('teacher_profile_id', $profile->id)->where('is_active', true)->orderBy('subject')->get();

        $slots = SchoolTimetableSlot::query()->where('school_id', $school->id)->where('is_active', true)->orderBy('day_of_week')->orderBy('sort_order')->get();
        return view('lesson-plans.edit-v2', compact('school', 'lessonPlan', 'version', 'assignments', 'slots'));
    }

    public function print(Request $request, LessonPlan $lessonPlan)
    {
        $school = $request->attributes->get('school');
        abort_unless($lessonPlan->school_id === $school->id, 404);

        $membership = $request->attributes->get('membership');
        $isSchoolReviewer = in_array($membership?->role, ['school_admin', 'principal', 'vice_principal'], true);
        $isOwner = TeacherProfile::query()
            ->where('school_id', $school->id)
            ->where('user_id', $request->user()->id)
            ->whereKey($lessonPlan->teacher_profile_id)
            ->exists();
        abort_unless($isOwner || $isSchoolReviewer, 403);

        $lessonPlan->load([
            'versions' => fn ($query) => $query->where('version', $lessonPlan->current_version),
        ]);
        $version = $lessonPlan->versions->first();
        abort_unless($version, 404);
        $teacher = TeacherProfile::query()->with('user')->findOrFail($lessonPlan->teacher_profile_id);

        return view('lesson-plans.print', compact('school', 'lessonPlan', 'version', 'teacher'));
    }

    public function store(Request $request, AuditLogger $auditLogger)
    {
        $school = $request->attributes->get('school');
        $profile = TeacherProfile::where('school_id', $school->id)->where('user_id', $request->user()->id)->first();
        abort_unless($profile, 422, 'A teacher profile is required before creating a lesson plan.');

        $data = $request->validate([
            'lesson_date' => ['required', 'date'], 'teaching_mode' => ['nullable', 'in:solo,co_teaching'], 'week_no' => ['nullable', 'integer', 'min:1', 'max:53'], 'slot_id' => ['nullable', 'integer'],
            'assignment_id' => ['nullable', 'integer'],
            'subject' => ['required_without:assignment_id', 'string', 'max:120'],
            'class_name' => ['required_without:assignment_id', 'string', 'max:120'],
            'is_relief' => ['sometimes', 'boolean'], 'relief_reason' => ['nullable', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:240'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'after:start_time'],
            'civic_value' => ['nullable', 'string', 'max:160'], 'civic_topic' => ['nullable', 'string', 'max:240'],
            'semester' => ['nullable', 'string', 'max:80'], 'textbook_reference' => ['nullable', 'string', 'max:500'],
            'content_standard' => ['nullable', 'string', 'max:5000'], 'content_1' => ['nullable', 'string', 'max:5000'], 'content_2' => ['nullable', 'string', 'max:5000'], 'subtitle' => ['nullable', 'string', 'max:240'], 'learning_outcomes' => ['nullable', 'string', 'max:10000'],
            'activity_main' => ['nullable', 'string', 'max:10000'], 'activity_closing' => ['nullable', 'string', 'max:10000'], 'topic' => ['nullable', 'string', 'max:240'], 'skills' => ['nullable', 'string', 'max:5000'],
            'standards' => ['nullable', 'string', 'max:5000'], 'intervention_reason' => ['nullable', 'string', 'max:5000'],
            'objectives' => ['nullable', 'string', 'max:10000'],
            'activities' => ['nullable', 'string', 'max:20000'],
            'assessment' => ['nullable', 'string', 'max:10000'],
            'reflection' => ['nullable', 'string', 'max:10000'],
            'homework' => ['nullable', 'string', 'max:10000'],
            'materials' => ['nullable', 'string', 'max:10000'],
            'emk' => ['nullable', 'string', 'max:5000'], 'pak21' => ['nullable', 'string', 'max:5000'],
            'assessment_written' => ['nullable', 'string', 'max:3000'], 'assessment_oral' => ['nullable', 'string', 'max:3000'],
            'assessment_observation' => ['nullable', 'string', 'max:3000'], 'moral_values' => ['nullable', 'string', 'max:3000'],
            'student_count' => ['nullable', 'integer', 'min:0', 'max:500'], 'attendance_present' => ['nullable', 'integer', 'min:0', 'max:500'], 'attendance_total' => ['nullable', 'integer', 'min:0', 'max:500', 'gte:attendance_present'], 'enrichment' => ['nullable', 'string', 'max:5000'],
            'remedial' => ['nullable', 'string', 'max:5000'], 'kbat' => ['nullable', 'string', 'max:1000'],
            'multiple_intelligences' => ['nullable', 'string', 'max:2000'], 'notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $assignment = $this->assignmentForTeacher($data['assignment_id'] ?? null, $school, $profile);
        $slot = $this->slotForSchool($data['slot_id'] ?? null, $school);
        if (!$assignment && TeacherClassAssignment::query()->where('teacher_profile_id', $profile->id)->where('is_active', true)->exists()) {
            abort(422, 'Choose one of your active class and subject assignments.');
        }
        if ($assignment) {
            $data['subject'] = $assignment->subject;
            $data['class_name'] = $assignment->schoolClass->name;
        }
        if ($slot) {
            $data['start_time'] = substr((string) $slot->starts_at, 0, 5);
            $data['end_time'] = substr((string) $slot->ends_at, 0, 5);
        }
        $content = collect($data)->only($this->contentKeys())->toArray();
        $this->assertContentConsistency($content);

        $plan = DB::transaction(function () use ($data, $content, $school, $profile, $request, $assignment) {
            $plan = LessonPlan::create([
                'school_id' => $school->id,
                'teacher_profile_id' => $profile->id,
                'teacher_class_assignment_id' => $assignment?->id,
                'lesson_date' => $data['lesson_date'],
                'subject' => $data['subject'],
                'class_name' => $data['class_name'],
                'teaching_mode' => $data['teaching_mode'] ?? 'solo',
                'is_relief' => $request->boolean('is_relief'), 'relief_reason' => $data['relief_reason'] ?? null,
                'status' => 'draft',
                'current_version' => 1,
            ]);
            $plan->versions()->create(['version' => 1, 'created_by' => $request->user()->id, 'source' => 'manual', 'content' => $content]);
            return $plan;
        });

        $auditLogger->record('lesson_plan.created', $school, LessonPlan::class, (string) $plan->id, ['version' => 1]);

        return redirect()->route('rph.create')->with('status', 'Draft lesson plan saved.');
    }

    public function submit(Request $request, LessonPlan $lessonPlan, AuditLogger $auditLogger)
    {
        $school = $request->attributes->get('school');
        abort_unless($lessonPlan->school_id === $school->id, 404);
        $profile = TeacherProfile::where('school_id', $school->id)->where('user_id', $request->user()->id)->firstOrFail();
        abort_unless($lessonPlan->teacher_profile_id === $profile->id, 403);
        abort_if(in_array($lessonPlan->status, ['approved', 'archived'], true), 422, 'Approved and archived RPH cannot be resubmitted.');

        $settings = SchoolSetting::firstOrCreate(['school_id' => $school->id]);
        $deadline = $settings->active_week_deadline;
        $submittedAt = now();
        $status = $deadline && $submittedAt->startOfDay()->gt($deadline->startOfDay()) ? 'late' : 'on_time';

        LessonPlanSubmission::updateOrCreate(
            ['lesson_plan_id' => $lessonPlan->id, 'week_no' => $settings->active_week],
            ['school_id' => $school->id, 'teacher_profile_id' => $profile->id, 'deadline' => $deadline, 'submitted_at' => $submittedAt, 'status' => $status]
        );
        $lessonPlan->update(['status' => 'submitted', 'submitted_at' => $submittedAt]);
        $auditLogger->record('lesson_plan.submitted', $school, LessonPlan::class, (string) $lessonPlan->id, ['week_no' => $settings->active_week, 'status' => $status]);

        return redirect()->route('workspace.dashboard')->with('status', 'Lesson plan submitted for review.');
    }

    public function update(Request $request, LessonPlan $lessonPlan, AuditLogger $auditLogger)
    {
        $school = $request->attributes->get('school');
        $profile = TeacherProfile::where('school_id', $school->id)->where('user_id', $request->user()->id)->firstOrFail();
        abort_unless($lessonPlan->school_id === $school->id && $lessonPlan->teacher_profile_id === $profile->id, 403);
        abort_if(in_array($lessonPlan->status, ['approved', 'archived'], true), 422, 'Approved and archived lesson plans are read-only.');
        $data = $request->validate([
            'expected_version' => ['required', 'integer', 'min:1'],
            'lesson_date' => ['required', 'date'], 'teaching_mode' => ['nullable', 'in:solo,co_teaching'], 'week_no' => ['nullable', 'integer', 'min:1', 'max:53'], 'slot_id' => ['nullable', 'integer'], 'subject' => ['required_without:assignment_id', 'string', 'max:120'],
            'assignment_id' => ['nullable', 'integer'],
            'class_name' => ['required_without:assignment_id', 'string', 'max:120'], 'title' => ['required', 'string', 'max:240'],
            'is_relief' => ['sometimes', 'boolean'], 'relief_reason' => ['nullable', 'string', 'max:255'],
            'start_time' => ['nullable', 'date_format:H:i'], 'end_time' => ['nullable', 'date_format:H:i', 'after:start_time'],
            'civic_value' => ['nullable', 'string', 'max:160'], 'civic_topic' => ['nullable', 'string', 'max:240'],
            'semester' => ['nullable', 'string', 'max:80'], 'textbook_reference' => ['nullable', 'string', 'max:500'],
            'content_standard' => ['nullable', 'string', 'max:5000'], 'content_1' => ['nullable', 'string', 'max:5000'], 'content_2' => ['nullable', 'string', 'max:5000'], 'subtitle' => ['nullable', 'string', 'max:240'], 'learning_outcomes' => ['nullable', 'string', 'max:10000'],
            'activity_main' => ['nullable', 'string', 'max:10000'], 'activity_closing' => ['nullable', 'string', 'max:10000'], 'topic' => ['nullable', 'string', 'max:240'], 'skills' => ['nullable', 'string', 'max:5000'],
            'standards' => ['nullable', 'string', 'max:5000'], 'intervention_reason' => ['nullable', 'string', 'max:5000'],
            'objectives' => ['nullable', 'string', 'max:10000'], 'activities' => ['nullable', 'string', 'max:20000'],
            'assessment' => ['nullable', 'string', 'max:10000'], 'reflection' => ['nullable', 'string', 'max:10000'],
            'homework' => ['nullable', 'string', 'max:10000'], 'materials' => ['nullable', 'string', 'max:10000'],
            'emk' => ['nullable', 'string', 'max:5000'], 'pak21' => ['nullable', 'string', 'max:5000'],
            'assessment_written' => ['nullable', 'string', 'max:3000'], 'assessment_oral' => ['nullable', 'string', 'max:3000'],
            'assessment_observation' => ['nullable', 'string', 'max:3000'], 'moral_values' => ['nullable', 'string', 'max:3000'],
            'student_count' => ['nullable', 'integer', 'min:0', 'max:500'], 'attendance_present' => ['nullable', 'integer', 'min:0', 'max:500'], 'attendance_total' => ['nullable', 'integer', 'min:0', 'max:500', 'gte:attendance_present'], 'enrichment' => ['nullable', 'string', 'max:5000'],
            'remedial' => ['nullable', 'string', 'max:5000'], 'kbat' => ['nullable', 'string', 'max:1000'],
            'multiple_intelligences' => ['nullable', 'string', 'max:2000'], 'notes' => ['nullable', 'string', 'max:5000'],
            'change_note' => ['nullable', 'string', 'max:500'],
        ]);
        abort_if((int) $data['expected_version'] !== (int) $lessonPlan->current_version, 409, 'This lesson plan changed while you were editing it. Reload before saving.');
        $assignment = $this->assignmentForTeacher($data['assignment_id'] ?? null, $school, $profile);
        $slot = $this->slotForSchool($data['slot_id'] ?? null, $school);
        if (!$assignment && TeacherClassAssignment::query()->where('teacher_profile_id', $profile->id)->where('is_active', true)->exists()) {
            abort(422, 'Choose one of your active class and subject assignments.');
        }
        if ($assignment) {
            $data['subject'] = $assignment->subject;
            $data['class_name'] = $assignment->schoolClass->name;
        }
        if ($slot) {
            $data['start_time'] = substr((string) $slot->starts_at, 0, 5);
            $data['end_time'] = substr((string) $slot->ends_at, 0, 5);
        }
        $nextVersion = $lessonPlan->current_version + 1;
        DB::transaction(function () use ($data, $lessonPlan, $nextVersion, $request, $assignment) {
            $previousContent = (array) ($lessonPlan->versions()->latest('version')->value('content') ?? []);
            $content = array_replace($previousContent, collect($data)->only($this->contentKeys())->toArray());
            $this->assertContentConsistency($content);
            $updated = LessonPlan::whereKey($lessonPlan->id)->where('current_version', $lessonPlan->current_version)->update(['teacher_class_assignment_id' => $assignment?->id ?? $lessonPlan->teacher_class_assignment_id, 'lesson_date' => $data['lesson_date'], 'subject' => $data['subject'], 'class_name' => $data['class_name'], 'teaching_mode' => $data['teaching_mode'] ?? $lessonPlan->teaching_mode, 'is_relief' => $request->boolean('is_relief'), 'relief_reason' => $data['relief_reason'] ?? null, 'current_version' => $nextVersion, 'status' => 'draft']);
            abort_if($updated !== 1, 409, 'This lesson plan changed while you were editing it. Reload before saving.');
            $lessonPlan->versions()->create([
                'version' => $nextVersion, 'created_by' => $request->user()->id, 'source' => 'manual',
                'change_note' => $data['change_note'] ?? null,
                'content' => $content,
            ]);
        });
        $auditLogger->record('lesson_plan.version_created', $school, LessonPlan::class, (string) $lessonPlan->id, ['version' => $nextVersion]);

        return redirect()->route('rph.edit', $lessonPlan)->with('status', "Version {$nextVersion} saved.");
    }

    public function soloFallback(Request $request, LessonPlan $lessonPlan): \Illuminate\Http\RedirectResponse
    {
        $school = $request->attributes->get('school');
        abort_unless($lessonPlan->school_id === $school->id, 404);
        abort_unless(TeacherProfile::where('school_id', $school->id)->where('user_id', $request->user()->id)->whereKey($lessonPlan->teacher_profile_id)->exists(), 403);
        $lessonPlan->update(['teaching_mode' => 'solo']);
        return back()->with('status', 'Solo fallback enabled for this lesson plan.');
    }

    private function assignmentForTeacher(?int $assignmentId, $school, TeacherProfile $profile): ?TeacherClassAssignment
    {
        if (!$assignmentId) {
            return null;
        }
        $assignment = TeacherClassAssignment::query()->with('schoolClass')->whereKey($assignmentId)->where('teacher_profile_id', $profile->id)->where('school_id', $school->id)->where('is_active', true)->first();
        abort_unless($assignment, 422, 'That class and subject assignment is not available to you.');
        return $assignment;
    }

    private function contentKeys(): array
    {
        return ['title', 'subtitle', 'semester', 'textbook_reference', 'content_standard', 'content_1', 'content_2', 'learning_outcomes', 'activity_main', 'activity_closing', 'week_no', 'slot_id', 'start_time', 'end_time', 'civic_value', 'civic_topic', 'topic', 'skills', 'standards', 'objectives', 'activities', 'assessment', 'reflection', 'homework', 'materials', 'emk', 'pak21', 'assessment_written', 'assessment_oral', 'assessment_observation', 'moral_values', 'student_count', 'attendance_present', 'attendance_total', 'enrichment', 'remedial', 'intervention_reason', 'kbat', 'multiple_intelligences', 'notes'];
    }

    private function assertContentConsistency(array $content): void
    {
        Validator::make($content, [
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'after:start_time'],
            'attendance_present' => ['nullable', 'integer', 'min:0', 'max:500'],
            'attendance_total' => ['nullable', 'integer', 'min:0', 'max:500', 'gte:attendance_present'],
        ])->validate();
    }

    private function slotForSchool(?int $slotId, $school): ?SchoolTimetableSlot
    {
        if (! $slotId) {
            return null;
        }

        $slot = SchoolTimetableSlot::query()->whereKey($slotId)->where('school_id', $school->id)->where('is_active', true)->first();
        abort_unless($slot, 422, 'That timetable slot is not available to this school.');

        return $slot;
    }
}
