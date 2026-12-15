<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\SchoolInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchoolOnboardingAndDemoTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_school_one_click_entry_sets_host_binding_and_renders_role_adaptive_workspace(): void
    {
        $this->seed();

        // Enter as teacher -> sees My Teaching, does NOT see School Management
        $this->post('http://demo.erphpro.com/demo/enter', ['role' => 'teacher'])
            ->assertRedirect('http://demo.erphpro.com/workspace');

        $this->get('http://demo.erphpro.com/workspace')
            ->assertOk()
            ->assertSee('GHOST DEMO SANDBOX')
            ->assertSee('My Teaching')
            ->assertDontSee('School Management');

        // Switch to principal -> sees BOTH My Teaching and School Management
        $this->post('http://demo.erphpro.com/demo/enter', ['role' => 'principal'])
            ->assertRedirect('http://demo.erphpro.com/workspace');

        $this->get('http://demo.erphpro.com/workspace')
            ->assertOk()
            ->assertSee('My Teaching')
            ->assertSee('School Management')
            ->assertSee('School Pending Review');
    }

    public function test_owner_three_field_quick_invite_and_resumable_setup_wizard_launch_official_school_website(): void
    {
        $this->seed();
        $owner = User::factory()->create([
            'email' => 'owner@erphpro.com',
            'platform_role' => 'owner',
        ]);
        config([
            'services.platform_mfa.required' => false,
            'services.google.owner_email' => 'owner@erphpro.com',
        ]);

        // Owner submits only 3 fields: recipient_email, school_code, school_name
        $this->actingAs($owner, 'platform')
            ->post('http://erphpro.com/owner/schools/quick-invite', [
                'recipient_email' => 'admin@moe-dl.edu.my',
                'school_code' => 'CBC7075',
                'school_name' => 'SJK(C) Khee Chee',
            ])
            ->assertRedirect()
            ->assertSessionHas('invite_setup_url');

        $school = School::where('subdomain', 'cbc7075')->firstOrFail();
        $this->assertSame('CBC7075', $school->school_code);

        $invite = SchoolInvitation::where('school_id', $school->id)->firstOrFail();
        $this->assertSame('pending', $invite->status);

        // School admin opens setup link in a fresh browser session
        \Illuminate\Support\Facades\Auth::guard('platform')->logout();
        $this->flushSession();
        $this->get("http://cbc7075.erphpro.com/setup/{$invite->token}")
            ->assertOk()
            ->assertSee('Set up SJK(C) Khee Chee');

        // Step A: Save draft (resumable - token stays pending!)
        $this->post("http://cbc7075.erphpro.com/setup/{$invite->token}", [
            'school_type' => 'SJKC',
            'ppd_state' => 'PPD Temerloh, Pahang',
            'motto' => '礼义廉耻',
            'principal_name' => 'Pn. Lim Mei Hua',
            'action' => 'save_draft',
        ])->assertRedirect("http://cbc7075.erphpro.com/setup/{$invite->token}");

        $this->assertSame('pending', $invite->fresh()->status);
        $this->assertNull($school->fresh()->onboarding_completed_at);

        // Step B: Complete setup with messy DELIMa teacher email list
        $this->post("http://cbc7075.erphpro.com/setup/{$invite->token}", [
            'school_type' => 'SJKC',
            'ppd_state' => 'PPD Temerloh, Pahang',
            'motto' => '礼义廉耻',
            'principal_name' => 'Pn. Lim Mei Hua',
            'welcome_message' => 'Selamat datang ke portal rasmi SJK(C) Khee Chee.',
            'principal_email' => 'gb.cbc7075@moe-dl.edu.my',
            'vice_principal_emails' => 'gpk1@moe-dl.edu.my, gpkhem@moe-dl.edu.my',
            'teacher_emails' => "Tan Mei Ling <tan@moe-dl.edu.my>，cikgu.aina@moe-dl.edu.my\ntan@moe-dl.edu.my",
            'action' => 'complete',
        ])->assertRedirect('http://cbc7075.erphpro.com');

        $this->assertSame('completed', $invite->fresh()->status);
        $this->assertNotNull($school->fresh()->onboarding_completed_at);

        // Verify 1 principal + 2 vice_principals + 2 unique teachers invited
        $this->assertSame(1, SchoolInvitation::where('school_id', $school->id)->where('role', 'principal')->count());
        $this->assertSame(2, SchoolInvitation::where('school_id', $school->id)->where('role', 'vice_principal')->count());
        $this->assertSame(2, SchoolInvitation::where('school_id', $school->id)->where('role', 'teacher')->count());

        // Official school website is now live with configured content
        $this->get('http://cbc7075.erphpro.com/')
            ->assertOk()
            ->assertSee('SJK(C) Khee Chee')
            ->assertSee('CBC7075')
            ->assertSee('PPD Temerloh, Pahang')
            ->assertSee('Pn. Lim Mei Hua')
            ->assertSee('礼义廉耻');
    }
}
