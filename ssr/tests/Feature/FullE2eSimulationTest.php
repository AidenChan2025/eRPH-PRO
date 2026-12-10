<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\LessonPlan;
use App\Models\PbdAssessment;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentDiscipline;
use App\Models\TeacherProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FullE2eSimulationTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_malaysian_school_journey_and_cross_tenant_isolation(): void
    {
        config()->set('services.deepseek.api_key', null);
        $this->seed();

        $owner = User::factory()->create(['platform_role' => 'owner']);
        $this->withSession(['auth.host_binding' => 'erphpro.com'])->actingAs($owner)->post('http://erphpro.com/owner/schools', [
            'name' => '文德甲中华小学一校',
            'subdomain' => 'CBC7075',
            'school_code' => 'CBC7075',
            'school_type' => 'SJKC',
            'state' => 'Pahang',
            'ppd' => 'PPD Temerloh',
            'pic_name' => 'School Administrator',
            'pic_role' => 'Guru Besar',
            'pic_email' => 'gb@cbc7075.edu.my',
        ])->assertRedirect();

        $school = School::query()->where('subdomain', 'cbc7075')->firstOrFail();
        $this->assertSame('cbc7075', $school->subdomain);
        $this->assertSame('文德甲中华小学一校', $school->name);
        $this->assertSame('cbc7075', $school->slug);
        $this->assertSame('SJKC', $school->school_type);
        $this->assertSame('Pahang', $school->state);
        $this->assertSame('PPD Temerloh', $school->ppd);
        $pic = User::query()->where('email', 'gb@cbc7075.edu.my')->firstOrFail();
        $this->assertDatabaseHas('school_memberships', [
            'school_id' => $school->id,
            'user_id' => $pic->id,
            'role' => 'school_admin',
            'status' => 'active',
        ]);
        $academicYear = AcademicYear::withoutGlobalScopes()->where('school_id', $school->id)->where('year', (int) date('Y'))->firstOrFail();

        $schoolHost = 'http://cbc7075.erphpro.com';
        $this->withSession(['auth.host_binding' => 'cbc7075.erphpro.com'])->actingAs($pic)->get($schoolHost.'/admin/dashboard')->assertOk()->assertSee($school->name);
        $this->get($schoolHost.'/admin/student-affairs')->assertOk();
        $this->post($schoolHost.'/admin/student-affairs/students', [
            'student_no' => 'CBC-2026-001', 'name' => '林美玲',
        ])->assertRedirect();
        $student = Student::query()->where('school_id', $school->id)->where('student_no', 'CBC-2026-001')->firstOrFail();
        $this->post($schoolHost.'/admin/student-affairs/attendance', [
            'student_id' => $student->id, 'attendance_date' => '2026-12-10', 'status' => 'present',
        ])->assertRedirect();
        $this->post($schoolHost.'/admin/student-affairs/discipline', [
            'student_id' => $student->id, 'incident_date' => '2026-12-10', 'category' => 'Kehadiran',
            'description' => 'Hadir dan mematuhi peraturan sekolah.', 'action_taken' => 'Tiada tindakan diperlukan',
        ])->assertRedirect();
        $this->post($schoolHost.'/admin/student-affairs/pbd', [
            'student_id' => $student->id, 'subject' => 'Bahasa Melayu', 'standard' => 'SK 1.1',
            'band' => 4, 'evidence' => 'Membaca petikan dengan lancar.', 'assessed_on' => '2026-12-10',
        ])->assertRedirect();
        $this->assertDatabaseHas('student_attendance', ['school_id' => $school->id, 'student_id' => $student->id, 'status' => 'present']);
        $this->assertDatabaseHas('student_discipline', ['school_id' => $school->id, 'student_id' => $student->id]);
        $this->assertDatabaseHas('pbd_assessments', ['school_id' => $school->id, 'student_id' => $student->id, 'band' => 4]);

        $teacher = User::factory()->create(['name' => 'Guru CBC7075', 'email' => 'teacher@cbc7075.edu.my']);
        $school->members()->attach($teacher->id, ['role' => 'teacher', 'status' => 'active']);
        $profile = TeacherProfile::create(['school_id' => $school->id, 'user_id' => $teacher->id, 'employment_status' => 'active']);
        $this->withSession(['auth.host_binding' => 'cbc7075.erphpro.com'])->actingAs($teacher)->get($schoolHost.'/rph/create')->assertOk();
        $this->postJson($schoolHost.'/workspace/lesson-plans/ai-generate', [
            'school_type' => 'SJKC', 'grade_level' => 'Tahun 5', 'subject' => 'Bahasa Melayu',
        ])->assertOk()->assertJsonPath('data.metadata.source', 'deterministic-fallback');

        $this->post($schoolHost.'/rph', [
            'lesson_date' => '2026-12-10', 'subject' => 'Bahasa Melayu', 'class_name' => '5 Bestari',
            'title' => 'Kata Adjektif', 'topic' => 'Kata Adjektif', 'week_no' => 50,
            'standards' => 'SK 5.1 · SP 5.1.2', 'objectives' => 'Murid mengenal pasti kata adjektif.',
            'activities' => 'Murid membaca dan mengelaskan kata adjektif.', 'assessment' => 'Pemerhatian dan lembaran kerja.',
            'materials' => 'Buku teks', 'emk' => 'Bahasa', 'pak21' => 'Kolaboratif', 'kbat' => 'Menganalisis',
            'moral_values' => 'Kerjasama',
        ])->assertRedirect();
        $plan = LessonPlan::query()->where('school_id', $school->id)->where('teacher_profile_id', $profile->id)->firstOrFail();
        $this->post($schoolHost.'/rph/'.$plan->id.'/submit')->assertRedirect();
        $this->assertSame('submitted', $plan->fresh()->status);

        $this->withSession(['auth.host_binding' => 'cbc7075.erphpro.com'])->actingAs($pic)->post($schoolHost.'/admin/rph/'.$plan->id.'/review', [
            'decision' => 'returned', 'comment' => 'Sila tambah kriteria kejayaan yang boleh diukur.',
        ])->assertRedirect();
        $this->assertSame('returned', $plan->fresh()->status);
        $this->withSession(['auth.host_binding' => 'cbc7075.erphpro.com'])->actingAs($teacher)->put($schoolHost.'/rph/'.$plan->id, [
            'expected_version' => 1,
            'lesson_date' => '2026-12-10', 'subject' => 'Bahasa Melayu', 'class_name' => '5 Bestari',
            'title' => 'Kata Adjektif', 'objectives' => 'Murid mengenal pasti dan menggunakan kata adjektif.',
            'change_note' => 'Ditambah objektif yang boleh diukur.',
        ])->assertRedirect();
        $this->assertSame(2, $plan->fresh()->current_version);
        $this->post($schoolHost.'/rph/'.$plan->id.'/submit')->assertRedirect();
        $this->actingAs($pic)->post($schoolHost.'/admin/rph/'.$plan->id.'/review', [
            'decision' => 'approved', 'comment' => 'Diluluskan.',
        ])->assertRedirect();
        $this->assertSame('approved', $plan->fresh()->status);
        $this->post($schoolHost.'/admin/rph/'.$plan->id.'/archive')->assertRedirect();
        $this->assertSame('archived', $plan->fresh()->status);
        $this->withSession(['auth.host_binding' => 'cbc7075.erphpro.com'])->actingAs($teacher)->get($schoolHost.'/rph/'.$plan->id.'/print')
            ->assertOk()->assertSee('文德甲中华小学一校')->assertSee('Kata Adjektif');
        $export = $this->withSession(['auth.host_binding' => 'cbc7075.erphpro.com'])->get($schoolHost.'/teacher/rph/export')->assertOk();
        $this->assertStringContainsString((string) $plan->id, $export->streamedContent());

        $otherSchool = School::create(['name' => 'Sekolah Kedua', 'slug' => 'sekolah-kedua', 'subdomain' => 'sekolah-kedua', 'is_active' => true]);
        $otherTeacher = User::factory()->create(['email' => 'teacher@sekolah-kedua.edu.my']);
        $otherSchool->members()->attach($otherTeacher->id, ['role' => 'teacher', 'status' => 'active']);
        $this->withSession(['auth.host_binding' => 'sekolah-kedua.erphpro.com'])->actingAs($otherTeacher)->get('http://sekolah-kedua.erphpro.com/admin/student-affairs')->assertForbidden();
        $this->get('http://sekolah-kedua.erphpro.com/rph/'.$plan->id.'/print')->assertNotFound();
        $this->withRequestTenant($otherSchool->id);
        $this->assertFalse(Student::query()->whereKey($student->id)->exists());
        $this->assertFalse(LessonPlan::query()->whereKey($plan->id)->exists());
        $this->assertFalse(StudentAttendance::query()->where('student_id', $student->id)->exists());
        $this->assertFalse(StudentDiscipline::query()->where('student_id', $student->id)->exists());
        $this->assertFalse(PbdAssessment::query()->where('student_id', $student->id)->exists());

        $this->assertSame($school->id, $academicYear->school_id);
    }

    private function withRequestTenant(int $schoolId): void
    {
        request()->attributes->set('tenant_school_id', $schoolId);
    }
}
