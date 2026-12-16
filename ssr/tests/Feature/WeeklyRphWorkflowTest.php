<?php

namespace Tests\Feature;

use App\Models\LessonPlan;
use App\Models\LessonPlanSubmission;
use App\Models\School;
use App\Models\TeacherProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WeeklyRphWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_view_weekly_planner_and_clone_previous_week_idempotently(): void
    {
        $this->seed();
        [$school, $teacher, $profile] = $this->teacherFixture();

        $sourcePlan = $this->createPlan($school, $profile, $teacher, '2026-12-07', 'Bahasa Melayu', '5 Bestari', 'approved', [
            'title' => 'Karangan Fakta',
            'start_time' => '08:00',
            'end_time' => '09:00',
            'objectives' => 'Murid dapat menulis pendahuluan.',
            'reflection' => '28/30 murid mencapai objektif.',
            'attendance_present' => 28,
            'attendance_total' => 30,
        ]);

        // View target week (2026-12-14)
        $this->actingAs($teacher)
            ->get("http://{$school->subdomain}.erphpro.com/rph/weekly?week_start=2026-12-14")
            ->assertOk()
            ->assertSee('Weekly RPH Planner')
            ->assertSee('Clone Previous Week (1)');

        // Clone previous week (2026-12-07) into 2026-12-14
        $this->actingAs($teacher)
            ->post("http://{$school->subdomain}.erphpro.com/rph/weekly/clone", [
                'source_week_start' => '2026-12-07',
                'target_week_start' => '2026-12-14',
            ])
            ->assertRedirect("http://{$school->subdomain}.erphpro.com/rph/weekly?week_start=2026-12-14");

        $cloned = LessonPlan::query()
            ->where('school_id', $school->id)
            ->where('teacher_profile_id', $profile->id)
            ->whereDate('lesson_date', '2026-12-14')
            ->first();

        $this->assertNotNull($cloned);
        $this->assertNotSame($sourcePlan->id, $cloned->id);
        $this->assertSame('draft', $cloned->status);
        $this->assertSame(1, $cloned->current_version);

        $clonedVersion = $cloned->versions()->firstOrFail();
        $this->assertSame('weekly_clone', $clonedVersion->source);
        $this->assertSame('Karangan Fakta', $clonedVersion->content['title']);
        $this->assertSame('Murid dapat menulis pendahuluan.', $clonedVersion->content['objectives']);
        $this->assertArrayNotHasKey('reflection', $clonedVersion->content);
        $this->assertArrayNotHasKey('attendance_present', $clonedVersion->content);
        $this->assertArrayNotHasKey('attendance_total', $clonedVersion->content);

        // Cloning again should skip duplicates (idempotent)
        $this->actingAs($teacher)
            ->post("http://{$school->subdomain}.erphpro.com/rph/weekly/clone", [
                'source_week_start' => '2026-12-07',
                'target_week_start' => '2026-12-14',
            ])
            ->assertRedirect();

        $this->assertSame(
            1,
            LessonPlan::where('school_id', $school->id)
                ->where('teacher_profile_id', $profile->id)
                ->whereDate('lesson_date', '2026-12-14')
                ->count()
        );

        $this->assertDatabaseHas('audit_logs', [
            'school_id' => $school->id,
            'action' => 'lesson_plan.week_cloned',
        ]);
    }

    public function test_teacher_can_batch_submit_draft_and_returned_plans_for_selected_week_only(): void
    {
        $this->seed();
        [$school, $teacher, $profile] = $this->teacherFixture();

        $draftPlan = $this->createPlan($school, $profile, $teacher, '2026-12-14', 'Matematik', '4 Arif', 'draft');
        $returnedPlan = $this->createPlan($school, $profile, $teacher, '2026-12-15', 'Sains', '4 Arif', 'returned');
        $approvedPlan = $this->createPlan($school, $profile, $teacher, '2026-12-16', 'Bahasa Inggeris', '4 Arif', 'approved');
        $otherWeekDraft = $this->createPlan($school, $profile, $teacher, '2026-12-21', 'Sejarah', '4 Arif', 'draft');

        $this->actingAs($teacher)
            ->post("http://{$school->subdomain}.erphpro.com/rph/weekly/submit", [
                'week_start' => '2026-12-14',
            ])
            ->assertRedirect("http://{$school->subdomain}.erphpro.com/rph/weekly?week_start=2026-12-14");

        $this->assertSame('submitted', $draftPlan->fresh()->status);
        $this->assertSame('submitted', $returnedPlan->fresh()->status);
        $this->assertSame('approved', $approvedPlan->fresh()->status);
        $this->assertSame('draft', $otherWeekDraft->fresh()->status);

        $this->assertSame(2, LessonPlanSubmission::where('school_id', $school->id)->where('teacher_profile_id', $profile->id)->count());
        $this->assertDatabaseHas('audit_logs', [
            'school_id' => $school->id,
            'action' => 'lesson_plan.batch_submitted',
        ]);
    }

    public function test_weekly_print_packet_renders_with_no_store_headers_and_enforces_tenant_and_role_boundaries(): void
    {
        $this->seed();
        [$school, $teacher, $profile] = $this->teacherFixture();

        $this->createPlan($school, $profile, $teacher, '2026-12-14', 'Bahasa Melayu', '5 Bestari', 'submitted', [
            'title' => 'Tatabahasa Mingguan',
            'start_time' => '08:00',
            'end_time' => '09:00',
            'objectives' => 'Objektif mingguan.',
        ]);

        // Teacher prints own weekly packet
        $this->actingAs($teacher)
            ->get("http://{$school->subdomain}.erphpro.com/rph/weekly/print?week_start=2026-12-14")
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('REKOD PENGAJARAN HARIAN (RPH) — WEEKLY PACKET')
            ->assertSee('Tatabahasa Mingguan')
            ->assertSee('Objektif mingguan.');

        // Another teacher in same school cannot print this teacher's packet
        $otherTeacher = User::factory()->create();
        $school->members()->attach($otherTeacher->id, ['role' => 'teacher', 'status' => 'active']);
        TeacherProfile::create(['school_id' => $school->id, 'user_id' => $otherTeacher->id, 'employment_status' => 'active']);

        $this->actingAs($otherTeacher)
            ->get("http://{$school->subdomain}.erphpro.com/rph/weekly/print?week_start=2026-12-14&teacher_profile_id={$profile->id}")
            ->assertForbidden();

        // School admin can print the teacher's weekly packet
        $admin = User::where('email', 'demo@erphpro.com')->firstOrFail();
        $this->actingAs($admin)
            ->get("http://{$school->subdomain}.erphpro.com/rph/weekly/print?week_start=2026-12-14&teacher_profile_id={$profile->id}")
            ->assertOk()
            ->assertSee('Tatabahasa Mingguan');
    }

    public function test_cross_school_weekly_print_fails_closed(): void
    {
        $this->seed();
        [$school, $teacher, $profile] = $this->teacherFixture();
        $this->createPlan($school, $profile, $teacher, '2026-12-14', 'Bahasa Melayu', '5 Bestari', 'submitted');

        $otherSchool = School::create(['name' => 'Other School', 'slug' => 'other-weekly-school', 'subdomain' => 'other-weekly-school', 'is_active' => true]);
        $otherAdmin = User::factory()->create();
        $otherSchool->members()->attach($otherAdmin->id, ['role' => 'school_admin', 'status' => 'active']);

        $this->actingAs($otherAdmin)
            ->get("http://{$otherSchool->subdomain}.erphpro.com/rph/weekly/print?week_start=2026-12-14&teacher_profile_id={$profile->id}")
            ->assertNotFound();
    }

    public function test_auto_generate_rph_allows_three_free_trials_then_requires_upgrade_while_pro_is_unlimited(): void
    {
        $this->seed();
        [$school, $teacher] = $this->teacherFixture();

        for ($i = 1; $i <= 3; $i++) {
            $this->actingAs($teacher)
                ->postJson("http://{$school->subdomain}.erphpro.com/rph/auto-generate", [
                    'subject' => 'English',
                    'class_name' => '4 Arif',
                    'title' => 'Unit 1: Where Are You From?',
                    'lang' => 'en',
                ])
                ->assertOk()
                ->assertJsonPath('remaining', 3 - $i)
                ->assertJsonPath('upgrade_required', false);
        }

        // 4th attempt returns 402 Payment Required
        $this->actingAs($teacher)
            ->postJson("http://{$school->subdomain}.erphpro.com/rph/auto-generate", [
                'subject' => 'English',
                'lang' => 'en',
            ])
            ->assertStatus(402)
            ->assertJsonPath('upgrade_required', true)
            ->assertJsonPath('remaining', 0);

        // Pro user gets unlimited generations
        \Illuminate\Support\Facades\DB::table('users')->where('id', $teacher->id)->update(['is_pro' => true]);
        $this->actingAs($teacher->fresh())
            ->postJson("http://{$school->subdomain}.erphpro.com/rph/auto-generate", [
                'subject' => '华文',
                'lang' => 'zh',
            ])
            ->assertOk()
            ->assertJsonPath('is_paid', true)
            ->assertJsonPath('upgrade_required', false);
    }

    private function teacherFixture(): array
    {
        $school = School::where('subdomain', 'demo')->firstOrFail();
        $teacher = User::factory()->create(['name' => 'Cikgu Aina']);
        $school->members()->attach($teacher->id, ['role' => 'teacher', 'status' => 'active']);
        $profile = TeacherProfile::create([
            'school_id' => $school->id,
            'user_id' => $teacher->id,
            'position' => 'Guru Akademik',
            'employment_status' => 'active',
        ]);

        return [$school, $teacher, $profile];
    }

    private function createPlan(
        School $school,
        TeacherProfile $profile,
        User $teacher,
        string $date,
        string $subject,
        string $className,
        string $status,
        array $content = []
    ): LessonPlan {
        $plan = LessonPlan::create([
            'school_id' => $school->id,
            'teacher_profile_id' => $profile->id,
            'lesson_date' => $date,
            'subject' => $subject,
            'class_name' => $className,
            'status' => $status,
            'current_version' => 1,
        ]);

        $plan->versions()->create([
            'version' => 1,
            'created_by' => $teacher->id,
            'source' => 'manual',
            'content' => array_merge(['title' => "{$subject} {$className}"], $content),
        ]);

        return $plan;
    }
}
