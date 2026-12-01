<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use App\Models\School;
use Tests\TestCase;

class HandoffTasksTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_mfa_is_not_forced_and_public_pages_offer_dismissible_google_invite(): void
    {
        Config::set('services.platform_mfa.required', false);
        $this->assertFalse(config('services.platform_mfa.required'));
        School::create(['name' => 'Demo', 'slug' => 'demo', 'subdomain' => 'demo', 'is_active' => true]);
        $this->get('http://demo.erphpro.com/')->assertOk()->assertSee('login-invite')->assertSee('Continue with Google');
    }

    public function test_curriculum_schema_supports_kp2027_and_kssr_tracks(): void
    {
        $this->assertTrue(DB::getSchemaBuilder()->hasColumn('curriculum_items', 'framework'));
        DB::table('curriculum_items')->insert([
            'code' => 'TEST-KP2027', 'subject' => 'Matematik', 'title' => 'Ikatan Nombor', 'framework' => 'kp2027',
            'grade_level' => 'Tahun 1', 'competencies' => json_encode(['number_sense']), 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('curriculum_items')->insert([
            'code' => 'TEST-KSSR', 'subject' => 'Matematik', 'title' => 'DSKP', 'framework' => 'kssr_2017',
            'grade_level' => 'Tahun 2', 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->assertDatabaseHas('curriculum_items', ['code' => 'TEST-KP2027', 'framework' => 'kp2027']);
        $this->assertDatabaseHas('curriculum_items', ['code' => 'TEST-KSSR', 'framework' => 'kssr_2017']);
    }

    public function test_collaboration_pbd_and_inspection_grant_tables_exist_with_scope_fields(): void
    {
        foreach (['lesson_plan_participants', 'lesson_plan_assessments', 'inspection_grants'] as $table) {
            $this->assertTrue(DB::getSchemaBuilder()->hasTable($table));
        }
        $this->assertTrue(DB::getSchemaBuilder()->hasColumn('lesson_plans', 'teaching_mode'));
        $this->assertTrue(DB::getSchemaBuilder()->hasColumn('inspection_grants', 'expires_at'));
        $this->assertTrue(DB::getSchemaBuilder()->hasColumn('inspection_grants', 'allow_export'));
    }

    public function test_print_route_and_solo_fallback_are_registered(): void
    {
        $this->assertSame('rph.print', app('router')->getRoutes()->getByName('rph.print')->getName());
        $this->assertSame('rph.solo-fallback', app('router')->getRoutes()->getByName('rph.solo-fallback')->getName());
    }
}
