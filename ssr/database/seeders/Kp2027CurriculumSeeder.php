<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
class Kp2027CurriculumSeeder extends Seeder {
    public function run(): void {
        $items = [
            ['code'=>'KP2027-T1-AM-BP','subject'=>'Alam dan Manusia','title'=>'Pembelajaran Bersepadu','theme'=>'Alam dan Manusia','competencies'=>['inquiry','communication','collaboration']],
            ['code'=>'KP2027-T1-MATH-IB','subject'=>'Matematik','title'=>'Ikatan Nombor dan sentimeter (cm)','theme'=>'Nombor dan Ukuran','competencies'=>['number_sense','measurement','problem_solving']],
            ['code'=>'KP2027-T1-BM','subject'=>'Bahasa Melayu','title'=>'Bahasa Melayu Tahun 1','theme'=>'Bahasa dan Komunikasi','competencies'=>['listening','speaking','reading','writing']],
            ['code'=>'KP2027-T1-BC','subject'=>'Bahasa Cina','title'=>'Bahasa Cina Tahun 1','theme'=>'Bahasa dan Komunikasi','competencies'=>['listening','speaking','reading','writing']],
            ['code'=>'KP2027-T1-BI','subject'=>'Bahasa Inggeris','title'=>'Bahasa Inggeris Tahun 1','theme'=>'Language and Literacy','competencies'=>['listening','speaking','reading','writing']],
            ['code'=>'KP2027-T1-PI','subject'=>'Pendidikan Islam','title'=>'Pendidikan Islam Tahun 1','theme'=>'Al-Quran dan Akidah','competencies'=>['faith','practice','character']],
            ['code'=>'KP2027-T1-PM','subject'=>'Pendidikan Moral','title'=>'Pembentukan Karakter','theme'=>'Pembentukan Karakter','competencies'=>['integrity','empathy','responsibility']],
            ['code'=>'KP2027-T1-PJ','subject'=>'Pendidikan Jasmani','title'=>'Pendidikan Jasmani Tahun 1','theme'=>'Kecergasan dan Kemahiran','competencies'=>['movement','fitness','safety']],
        ];
        foreach ($items as $item) { $item['competencies'] = json_encode($item['competencies'], JSON_THROW_ON_ERROR); DB::table('curriculum_items')->updateOrInsert(['school_id'=>null,'code'=>$item['code']], array_merge($item, ['framework'=>'kp2027','year_level'=>'Tahun 1','grade_level'=>'Tahun 1','school_type'=>'SK','is_active'=>true,'updated_at'=>now(),'created_at'=>now()])); }
    }
}
