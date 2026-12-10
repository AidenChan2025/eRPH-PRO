<?php

namespace Tests\Feature;

use App\Models\CurriculumItem;
use Database\Seeders\Kp2027CurriculumSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Kp2027CurriculumSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_kp2027_seeder_includes_official_year_one_content_and_stream_scopes(): void
    {
        $this->seed(Kp2027CurriculumSeeder::class);

        $items = CurriculumItem::withoutGlobalScopes()->where('framework', 'kp2027')->get();
        $this->assertSame(273, $items->count());
        $this->assertSame(['SJK', 'SJKC', 'SK'], $items->pluck('school_type')->unique()->sort()->values()->all());
        $this->assertDatabaseHas('curriculum_items', [
            'framework' => 'kp2027', 'school_type' => 'SJKC', 'subject' => 'Bahasa Cina', 'sp_code' => '3.1.1',
        ]);
        $this->assertDatabaseHas('curriculum_items', [
            'framework' => 'kp2027', 'school_type' => 'SK', 'subject' => 'Matematik', 'code' => 'KP2027-T1-MATH-CM',
        ]);
        $this->assertDatabaseHas('curriculum_items', [
            'framework' => 'kp2027', 'school_type' => 'SK', 'subject' => 'Pembentukan Karakter', 'code' => 'KP2027-T1-PK',
        ]);
        $this->assertDatabaseMissing('curriculum_items', [
            'framework' => 'kp2027', 'subject' => 'Pendidikan Moral', 'title' => 'Pembentukan Karakter',
        ]);
        $this->assertSame($items->count(), CurriculumItem::withoutGlobalScopes()->where('framework', 'kp2027')->count());
    }
}
