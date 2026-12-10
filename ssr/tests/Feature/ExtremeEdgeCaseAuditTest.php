<?php

namespace Tests\Feature;

use App\Models\{LessonPlan, PbdAssessment, School, Student, StudentAttendance, StudentDiscipline, TeacherProfile, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExtremeEdgeCaseAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_school_student_and_rph_output_escapes_hostile_text(): void
    {
        $this->seed();
        $school = School::where('subdomain', 'demo')->firstOrFail();
        $school->update(['name' => '<script>school-xss</script>']);
        $teacher = $this->teacher($school);
        $plan = $this->plan($school, $teacher, 'draft', ['title' => '<img src=x onerror=title-xss>', 'objectives' => '<script>content-xss</script>']);
        $admin = User::where('email', 'demo@erphpro.com')->firstOrFail();
        $student = Student::create(['school_id' => $school->id, 'student_no' => 'XSS-1', 'name' => '<svg onload=student-xss>']);

        $this->actingAs($teacher)->get("http://demo.erphpro.com/rph/{$plan->id}/print")
            ->assertOk()->assertDontSee('<script>school-xss</script>', false)
            ->assertDontSee('<img src=x onerror=title-xss>', false)->assertDontSee('<script>content-xss</script>', false);
        $this->actingAs($admin)->get('http://demo.erphpro.com/admin/student-affairs')
            ->assertOk()->assertDontSee('<svg onload=student-xss>', false);
    }

    public function test_student_affairs_rejects_invalid_bands_required_fields_lengths_status_and_cross_tenant_ids(): void
    {
        $this->seed();
        $school = School::where('subdomain', 'demo')->firstOrFail();
        $admin = User::where('email', 'demo@erphpro.com')->firstOrFail();
        $foreign = School::create(['name' => 'Foreign', 'slug' => 'foreign', 'subdomain' => 'foreign']);
        $foreignStudent = Student::create(['school_id' => $foreign->id, 'student_no' => 'F-1', 'name' => 'Foreign Student']);
        $base = "http://demo.erphpro.com/admin/student-affairs";

        foreach ([0, 7, -1] as $band) {
            $this->actingAs($admin)->post($base.'/pbd', ['student_id' => $foreignStudent->id, 'subject' => 'BM', 'band' => $band, 'assessed_on' => '2026-12-10'])->assertSessionHasErrors();
        }
        $this->actingAs($admin)->post($base.'/attendance', [])->assertSessionHasErrors(['student_id', 'attendance_date', 'status']);
        $this->actingAs($admin)->post($base.'/attendance', ['student_id' => $foreignStudent->id, 'attendance_date' => '2026-12-10', 'status' => 'unknown'])->assertSessionHasErrors('status');
        $this->actingAs($admin)->post($base.'/attendance', ['student_id' => $foreignStudent->id, 'attendance_date' => '2026-12-10', 'status' => 'present'])->assertNotFound();
        $this->actingAs($admin)->post($base.'/discipline', ['student_id' => $foreignStudent->id, 'incident_date' => '2026-12-10', 'category' => 'X', 'description' => 'Y'])->assertNotFound();
        $this->actingAs($admin)->post($base.'/pbd', ['student_id' => $foreignStudent->id, 'subject' => 'BM', 'band' => 3, 'assessed_on' => '2026-12-10'])->assertNotFound();
        $own = Student::create(['school_id' => $school->id, 'student_no' => 'OWN-1', 'name' => 'Own']);
        $this->actingAs($admin)->post($base.'/attendance', ['student_id' => $own->id, 'attendance_date' => '2026-12-10', 'status' => 'present', 'reason' => str_repeat('x', 256)])->assertSessionHasErrors('reason');
        $this->actingAs($admin)->post($base.'/discipline', ['student_id' => $own->id, 'incident_date' => '2026-12-10', 'category' => str_repeat('x', 81), 'description' => 'Y'])->assertSessionHasErrors('category');
        $this->actingAs($admin)->post($base.'/pbd', ['student_id' => $own->id, 'subject' => str_repeat('x', 121), 'band' => 3, 'assessed_on' => '2026-12-10'])->assertSessionHasErrors('subject');
        $this->assertDatabaseMissing('student_attendance', ['student_id' => $foreignStudent->id]);
        $this->assertDatabaseMissing('student_discipline', ['student_id' => $foreignStudent->id]);
        $this->assertDatabaseMissing('pbd_assessments', ['student_id' => $foreignStudent->id]);
    }

    public function test_rph_transitions_archived_immutability_solo_fallback_and_version_conflict(): void
    {
        $this->seed();
        $school = School::where('subdomain', 'demo')->firstOrFail();
        $teacher = $this->teacher($school);
        $plan = $this->plan($school, $teacher, 'draft', ['title' => 'Safe']);
        $this->actingAs($teacher)->post("http://demo.erphpro.com/rph/{$plan->id}/submit")->assertRedirect();
        $this->actingAs($teacher)->post("http://demo.erphpro.com/admin/rph/{$plan->id}/archive")->assertForbidden();
        $admin = User::where('email', 'demo@erphpro.com')->firstOrFail();
        $this->actingAs($admin)->post("http://demo.erphpro.com/admin/rph/{$plan->id}/archive")->assertStatus(422);

        $approved = $this->plan($school, $teacher, 'approved', ['title' => 'Frozen']);
        $this->actingAs($admin)->post("http://demo.erphpro.com/admin/rph/{$approved->id}/archive")->assertRedirect();
        $this->actingAs($teacher)->put("http://demo.erphpro.com/rph/{$approved->id}", ['expected_version' => 1, 'lesson_date' => '2026-12-10', 'subject' => 'BM', 'class_name' => '5A', 'title' => 'Changed'])->assertStatus(422);
        $this->assertSame('Frozen', $approved->fresh()->versions()->firstOrFail()->content['title']);

        $co = $this->plan($school, $teacher, 'draft', ['title' => 'Co'], 'co_teaching');
        $this->actingAs($teacher)->post("http://demo.erphpro.com/rph/{$co->id}/solo-fallback")->assertRedirect();
        $this->assertSame('solo', $co->fresh()->teaching_mode);
        $race = $this->plan($school, $teacher, 'returned', ['title' => 'Race']);
        $race->update(['current_version' => 2]);
        $this->actingAs($teacher)->put("http://demo.erphpro.com/rph/{$race->id}", ['expected_version' => 1, 'lesson_date' => '2026-12-10', 'subject' => 'BM', 'class_name' => '5A', 'title' => 'Race changed'])->assertStatus(409);
        $this->assertSame(2, $race->fresh()->current_version);
    }

    public function test_school_creation_idempotency_and_duplicate_subdomain_are_clean(): void
    {
        $this->seed();
        $owner = User::factory()->create(['platform_role' => 'owner']);
        $data = ['name' => 'Stress School', 'subdomain' => 'stress-school'];
        $this->actingAs($owner)->post('http://erphpro.com/owner/schools', $data, ['Idempotency-Key' => 'extreme-school-key'])->assertRedirect();
        $this->actingAs($owner)->post('http://erphpro.com/owner/schools', $data, ['Idempotency-Key' => 'extreme-school-key'])->assertRedirect();
        $this->assertSame(1, School::where('subdomain', 'stress-school')->count());
        $this->actingAs($owner)->post('http://erphpro.com/owner/schools', ['name' => 'Different', 'subdomain' => 'stress-school'])->assertSessionHasErrors('subdomain');
        $this->assertSame(1, School::where('subdomain', 'stress-school')->count());
    }

    private function teacher(School $school): User
    {
        $teacher = User::factory()->create();
        $school->members()->attach($teacher->id, ['role' => 'teacher', 'status' => 'active']);
        TeacherProfile::create(['school_id' => $school->id, 'user_id' => $teacher->id, 'employment_status' => 'active']);
        return $teacher;
    }

    private function plan(School $school, User $teacher, string $status, array $content, string $mode = 'solo'): LessonPlan
    {
        $profile = TeacherProfile::withoutGlobalScopes()->where('school_id', $school->id)->where('user_id', $teacher->id)->firstOrFail();
        $plan = LessonPlan::create(['school_id' => $school->id, 'teacher_profile_id' => $profile->id, 'lesson_date' => '2026-12-10', 'subject' => 'BM', 'class_name' => '5A', 'status' => $status, 'current_version' => 1, 'teaching_mode' => $mode]);
        $plan->versions()->create(['version' => 1, 'created_by' => $teacher->id, 'source' => 'manual', 'content' => $content]);
        return $plan;
    }
}
