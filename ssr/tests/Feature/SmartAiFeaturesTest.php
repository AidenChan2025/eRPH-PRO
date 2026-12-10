<?php

namespace Tests\Feature;

use App\Models\{CurriculumItem, School, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmartAiFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_auto_draft_endpoint_returns_complete_structured_draft_and_respects_curriculum_tenant(): void
    {
        [$school, $user] = $this->schoolUser();
        $item = CurriculumItem::withoutGlobalScopes()->create(['school_id'=>$school->id,'code'=>'KP2027-BM-1.1','subject'=>'Bahasa Melayu','grade_level'=>'Tahun 1','curriculum_version'=>'KP2027','title'=>'Kata nama','is_active'=>true]);
        $otherItem = CurriculumItem::withoutGlobalScopes()->create(['school_id'=>School::create(['name'=>'Other','slug'=>'other','subdomain'=>'other'])->id,'code'=>'SECRET','subject'=>'Hidden','grade_level'=>'Tahun 1','title'=>'Secret item','is_active'=>true]);
        $this->actingAs($user)->postJson('http://'.$school->subdomain.'.erphpro.com/workspace/lesson-plans/ai-generate',['school_type'=>'SK','grade_level'=>'Tahun 1','subject'=>'Bahasa Melayu','class_name'=>'1A','curriculum_item_id'=>$item->id])->assertOk()->assertJsonPath('data.metadata.curriculum_code','KP2027-BM-1.1')->assertJsonStructure(['data'=>['title','objektif','kriteria_kejayaan','aktiviti_utama','differentiation','pbd_tp_mapping','refleksi','source']]);
        $crossTenant = $this->actingAs($user)->postJson('http://'.$school->subdomain.'.erphpro.com/workspace/lesson-plans/ai-generate',['grade_level'=>'Tahun 1','subject'=>'Bahasa Melayu','curriculum_item_id'=>$otherItem->id])->assertOk()->json('data');
        $this->assertNull($crossTenant['metadata']['curriculum_code']);
        $this->assertStringNotContainsString('Secret item', $crossTenant['title']);
    }

    public function test_pbd_suggestion_uses_tahun_caps_and_validation(): void
    {
        [$school, $admin] = $this->schoolUser('school_admin');
        $this->actingAs($admin)->postJson('http://'.$school->subdomain.'.erphpro.com/admin/student-affairs/pbd/ai-suggest',['grade_level'=>'Tahun 1','subject'=>'BM','evidence'=>str_repeat('Murid menyelesaikan tugasan dengan bimbingan. ',20)])->assertOk()->assertJsonPath('data.scale_max',3)->assertJsonPath('data.suggested_tp',3);
        $this->actingAs($admin)->postJson('http://'.$school->subdomain.'.erphpro.com/admin/student-affairs/pbd/ai-suggest',['grade_level'=>'Tahun 4','subject'=>'Sains','evidence'=>str_repeat('Murid menerangkan dapatan secara kendiri. ',20)])->assertOk()->assertJsonPath('data.scale_max',6)->assertJsonPath('data.suggested_tp',6);
        $this->actingAs($admin)->postJson('http://'.$school->subdomain.'.erphpro.com/admin/student-affairs/pbd/ai-suggest',['grade_level'=>'','subject'=>'BM'])->assertUnprocessable();
        $this->assertSame($school->id, $school->fresh()->id);
    }

    public function test_co_teaching_split_happy_path_and_validation(): void
    {
        [, $user] = $this->schoolUser();
        $this->actingAs($user)->postJson('http://ai-school.erphpro.com/rph/ai-coteaching-split',['model'=>'Station Teaching','topic'=>'Pecahan'])->assertOk()->assertJsonPath('data.model','Station Teaching')->assertJsonStructure(['data'=>['lead_tasks','support_tasks','shared_activities','transitions','source']]);
        $this->actingAs($user)->postJson('http://ai-school.erphpro.com/rph/ai-coteaching-split',['model'=>'Invalid'])->assertUnprocessable();
    }

    public function test_ai_routes_require_authentication_and_tenant_membership(): void
    {
        $this->postJson('/workspace/lesson-plans/ai-generate',['grade_level'=>'Tahun 1','subject'=>'BM'])->assertUnauthorized();
        $this->postJson('/rph/ai-coteaching-split')->assertUnauthorized();
        $this->postJson('/admin/student-affairs/pbd/ai-suggest',['grade_level'=>'Tahun 1','subject'=>'BM'])->assertUnauthorized();
        [$school, $member] = $this->schoolUser();
        $outsider = User::factory()->create();
        $this->actingAs($outsider)->postJson('http://'.$school->subdomain.'.erphpro.com/workspace/lesson-plans/ai-generate',['grade_level'=>'Tahun 1','subject'=>'BM'])->assertForbidden();
        $this->actingAs($outsider)->postJson('http://'.$school->subdomain.'.erphpro.com/rph/ai-coteaching-split')->assertForbidden();
        $this->actingAs($member)->postJson('http://'.$school->subdomain.'.erphpro.com/admin/student-affairs/pbd/ai-suggest',['grade_level'=>'Tahun 1','subject'=>'BM'])->assertForbidden();
        $this->assertNotNull($school->id);
    }

    private function schoolUser(string $role = 'teacher'): array
    {
        $school = School::create(['name'=>'AI School','slug'=>'ai-school','subdomain'=>'ai-school']);
        $user = User::factory()->create();
        $school->members()->attach($user->id,['role'=>$role,'status'=>'active']);
        return [$school, $user];
    }
}
