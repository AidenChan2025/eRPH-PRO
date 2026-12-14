<?php

namespace Tests\Feature;

use App\Models\LessonPlan;
use App\Models\School;
use App\Models\TeacherProfile;
use App\Models\TeacherTimetableEntry;
use App\Models\TeacherTimetableUpload;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TeacherTimetableOcrTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_upload_timetable_photo_archive_and_run_gemini_ocr(): void
    {
        $this->seed();
        Storage::fake('local');
        config([
            'services.timetable_ocr.provider' => 'gemini',
            'services.timetable_ocr.api_key' => 'test-gemini-key',
            'services.timetable_ocr.model' => 'gemini-2.5-flash',
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'entries' => [
                                    ['day_of_week' => 1, 'start_time' => '7.40', 'end_time' => '08:10', 'subject' => 'Bahasa Melayu', 'class_name' => '5 Bestari', 'room' => 'Bilik 5B'],
                                    ['day_of_week' => 3, 'start_time' => '09:10', 'end_time' => '09:40', 'subject' => 'Matematik', 'class_name' => '4 Arif', 'room' => ''],
                                ],
                            ]),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        [$school, $teacher, $profile] = $this->teacherFixture();
        $photo = UploadedFile::fake()->image('jadual-waktu.jpg', 800, 600);

        $response = $this->actingAs($teacher)
            ->post("http://{$school->subdomain}.erphpro.com/timetable/upload", [
                'timetable_image' => $photo,
            ]);

        $upload = TeacherTimetableUpload::where('school_id', $school->id)
            ->where('teacher_profile_id', $profile->id)
            ->firstOrFail();

        $response->assertRedirect("http://{$school->subdomain}.erphpro.com/timetable/uploads/{$upload->id}");
        Storage::disk('local')->assertExists($upload->storage_path);
        $this->assertSame('completed', $upload->ocr_status);
        $this->assertSame('gemini', $upload->ocr_provider);
        $this->assertCount(2, $upload->extracted_entries);
        $this->assertSame('07:40', $upload->extracted_entries[0]['start_time']);
        $this->assertSame('Bahasa Melayu', $upload->extracted_entries[0]['subject']);

        $this->assertDatabaseHas('audit_logs', [
            'school_id' => $school->id,
            'action' => 'timetable.uploaded',
        ]);
    }

    public function test_upload_archives_photo_with_manual_fallback_when_ocr_key_missing(): void
    {
        $this->seed();
        Storage::fake('local');
        config(['services.timetable_ocr.api_key' => '']);

        [$school, $teacher, $profile] = $this->teacherFixture();
        $photo = UploadedFile::fake()->image('jadual.png', 640, 480);

        $this->actingAs($teacher)
            ->post("http://{$school->subdomain}.erphpro.com/timetable/upload", [
                'timetable_image' => $photo,
            ])
            ->assertRedirect();

        $upload = TeacherTimetableUpload::where('teacher_profile_id', $profile->id)->firstOrFail();
        Storage::disk('local')->assertExists($upload->storage_path);
        $this->assertSame('manual_required', $upload->ocr_status);
    }

    public function test_apply_timetable_and_auto_generate_weekly_rph_drafts_idempotently(): void
    {
        $this->seed();
        Storage::fake('local');
        config(['services.timetable_ocr.api_key' => '']);

        [$school, $teacher, $profile] = $this->teacherFixture();
        $photo = UploadedFile::fake()->image('jadual.jpg', 640, 480);

        $this->actingAs($teacher)->post("http://{$school->subdomain}.erphpro.com/timetable/upload", [
            'timetable_image' => $photo,
        ])->assertRedirect();

        $upload = TeacherTimetableUpload::where('teacher_profile_id', $profile->id)->firstOrFail();

        // Review and apply timetable entries
        $this->actingAs($teacher)
            ->post("http://{$school->subdomain}.erphpro.com/timetable/uploads/{$upload->id}/apply", [
                'entries' => [
                    ['day_of_week' => 1, 'start_time' => '07:40', 'end_time' => '08:10', 'subject' => 'Bahasa Melayu', 'class_name' => '5 Bestari', 'room' => '5B'],
                    ['day_of_week' => 3, 'start_time' => '09:10', 'end_time' => '09:40', 'subject' => 'Matematik', 'class_name' => '4 Arif', 'room' => '4A'],
                ],
            ])
            ->assertRedirect("http://{$school->subdomain}.erphpro.com/timetable");

        $this->assertNotNull($upload->fresh()->applied_at);
        $this->assertSame(2, TeacherTimetableEntry::where('teacher_profile_id', $profile->id)->where('is_active', true)->count());
        $this->assertDatabaseHas('audit_logs', ['school_id' => $school->id, 'action' => 'timetable.applied']);

        // Auto-generate weekly RPH drafts for week of 2026-12-14 (Mon=14, Wed=16)
        $this->actingAs($teacher)
            ->post("http://{$school->subdomain}.erphpro.com/rph/weekly/generate-from-timetable", [
                'week_start' => '2026-12-14',
            ])
            ->assertRedirect("http://{$school->subdomain}.erphpro.com/rph/weekly?week_start=2026-12-14");

        $plans = LessonPlan::where('school_id', $school->id)
            ->where('teacher_profile_id', $profile->id)
            ->orderBy('lesson_date')
            ->get();

        $this->assertCount(2, $plans);
        $this->assertSame('2026-12-14', $plans[0]->lesson_date->toDateString());
        $this->assertSame('Bahasa Melayu', $plans[0]->subject);
        $this->assertSame('2026-12-16', $plans[1]->lesson_date->toDateString());
        $this->assertSame('Matematik', $plans[1]->subject);
        $this->assertSame('draft', $plans[0]->status);

        // Running again skips duplicates
        $this->actingAs($teacher)
            ->post("http://{$school->subdomain}.erphpro.com/rph/weekly/generate-from-timetable", [
                'week_start' => '2026-12-14',
            ])
            ->assertRedirect();

        $this->assertSame(2, LessonPlan::where('teacher_profile_id', $profile->id)->count());
        $this->assertDatabaseHas('audit_logs', ['school_id' => $school->id, 'action' => 'lesson_plan.generated_from_timetable']);
    }

    public function test_archived_timetable_image_enforces_no_store_and_tenant_and_role_boundaries(): void
    {
        $this->seed();
        Storage::fake('local');
        config(['services.timetable_ocr.api_key' => '']);

        [$school, $teacher, $profile] = $this->teacherFixture();
        $photo = UploadedFile::fake()->image('private-jadual.jpg', 400, 300);

        $this->actingAs($teacher)->post("http://{$school->subdomain}.erphpro.com/timetable/upload", [
            'timetable_image' => $photo,
        ])->assertRedirect();

        $upload = TeacherTimetableUpload::where('teacher_profile_id', $profile->id)->firstOrFail();

        // Owner can view archived image with no-store header
        $this->actingAs($teacher)
            ->get("http://{$school->subdomain}.erphpro.com/timetable/uploads/{$upload->id}/image")
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private');

        // Another teacher in same school gets 403
        $otherTeacher = User::factory()->create();
        $school->members()->attach($otherTeacher->id, ['role' => 'teacher', 'status' => 'active']);
        TeacherProfile::create(['school_id' => $school->id, 'user_id' => $otherTeacher->id, 'employment_status' => 'active']);

        $this->actingAs($otherTeacher)
            ->get("http://{$school->subdomain}.erphpro.com/timetable/uploads/{$upload->id}/image")
            ->assertForbidden();

        // School admin can view archived image
        $admin = User::where('email', 'demo@erphpro.com')->firstOrFail();
        $this->actingAs($admin)
            ->get("http://{$school->subdomain}.erphpro.com/timetable/uploads/{$upload->id}/image")
            ->assertOk();
    }

    public function test_zero_ai_csv_upload_and_plain_text_parser_work_deterministically(): void
    {
        $this->seed();
        Storage::fake('local');
        [$school, $teacher, $profile] = $this->teacherFixture();

        $csv = "Day,Start,End,Subject,Class,Room\nIsnin,07:40,08:10,Bahasa Melayu,5 Bestari,5B\n星期三,09:10,09:40,华文,3M,3M\n";
        $file = UploadedFile::fake()->createWithContent('jadual.csv', $csv);

        $this->actingAs($teacher)
            ->post("http://{$school->subdomain}.erphpro.com/timetable/upload", [
                'timetable_image' => $file,
            ])
            ->assertRedirect();

        $upload = TeacherTimetableUpload::where('teacher_profile_id', $profile->id)->firstOrFail();
        $this->assertSame('csv_parser', $upload->ocr_provider);
        $this->assertSame('completed', $upload->ocr_status);
        $this->assertCount(2, $upload->extracted_entries);
        $this->assertSame(1, $upload->extracted_entries[0]['day_of_week']);
        $this->assertSame(3, $upload->extracted_entries[1]['day_of_week']);
        $this->assertSame('华文', $upload->extracted_entries[1]['subject']);

        // Also test zero-AI plain text parser (e.g. from local Tesseract or copied PDF text)
        $service = app(\App\Services\TimetableOcrService::class);
        $parsed = $service->parseEntriesFromPlainText(<<<'TXT'
Isnin
07:40 - 08:10 Bahasa Melayu (5 Bestari)
10:10 - 10:30 REHAT
星期四
08:40 - 09:10 Matematik | 4 Arif
TXT);

        $this->assertCount(2, $parsed);
        $this->assertSame(1, $parsed[0]['day_of_week']);
        $this->assertSame('Bahasa Melayu', $parsed[0]['subject']);
        $this->assertSame('5 Bestari', $parsed[0]['class_name']);
        $this->assertSame(4, $parsed[1]['day_of_week']);
        $this->assertSame('Matematik', $parsed[1]['subject']);
        $this->assertSame('4 Arif', $parsed[1]['class_name']);
    }

    public function test_local_tesseract_provider_degrades_gracefully_when_binary_missing(): void
    {
        config([
            'services.timetable_ocr.provider' => 'tesseract',
            'services.timetable_ocr.tesseract_bin' => '/nonexistent/tesseract-bin',
        ]);

        $service = app(\App\Services\TimetableOcrService::class);
        $result = $service->extract('fake-image-bytes', 'image/jpeg');

        $this->assertSame('tesseract', $result['provider']);
        $this->assertSame('manual_required', $result['status']);
        $this->assertSame([], $result['entries']);
    }

    private function teacherFixture(): array
    {
        $school = School::where('subdomain', 'demo')->firstOrFail();
        $teacher = User::factory()->create(['name' => 'Cikgu Lim']);
        $school->members()->attach($teacher->id, ['role' => 'teacher', 'status' => 'active']);
        $profile = TeacherProfile::create([
            'school_id' => $school->id,
            'user_id' => $teacher->id,
            'position' => 'Guru Akademik',
            'employment_status' => 'active',
        ]);

        return [$school, $teacher, $profile];
    }
}
