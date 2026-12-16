<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RptAnnualPlanTest extends TestCase
{
    use RefreshDatabase;

    public function test_school_branded_2027_rpt_and_print_view_include_holidays_and_school_identity(): void
    {
        $this->seed();
        $school = School::where('subdomain', 'demo')->firstOrFail();
        $school->update([
            'school_code' => 'CBC7075',
            'ppd_state' => 'PPD Temerloh, Pahang',
            'principal_name' => 'Pn. Lim Mei Hua',
            'motto' => '礼义廉耻',
        ]);
        $user = User::where('email', 'demo@erphpro.com')->firstOrFail();

        $this->actingAs($user)
            ->get('http://demo.erphpro.com/rpt?subject=Bahasa+Melayu&year_level=1&group=B')
            ->assertOk()
            ->assertSee('Rancangan Pengajaran Tahunan (RPT 2027)')
            ->assertSee('CBC7075')
            ->assertSee('PPD Temerloh, Pahang')
            ->assertSee('Cuti Penggal 1')
            ->assertSee('Cuti Pertengahan Tahun 2027');

        $this->actingAs($user)
            ->get('http://demo.erphpro.com/rpt/print?subject=Bahasa+Melayu&year_level=1&group=A')
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('RANCANGAN PENGAJARAN TAHUNAN (RPT)')
            ->assertSee('Kumpulan A')
            ->assertSee('Pn. Lim Mei Hua')
            ->assertSee('礼义廉耻');
    }
}
