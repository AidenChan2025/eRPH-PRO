<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class Kp2027CurriculumSeeder extends Seeder
{
    /**
     * KP2027 Tahun 1 curriculum transcribed from the ten 2026 BPK Dokumen Kurikulum PDFs.
     * One record represents one official SK/SP (or a named theme/unit where the document
     * uses an integrated thematic structure). PDF provenance is retained in metadata.
     */
    public function run(): void
    {
        $items = [];
        $add = static function (string $code, string $subject, string $title, string $schoolType, string $source,
            ?string $skCode = null, ?string $spCode = null, ?string $description = null,
            ?string $theme = null, array $competencies = [], ?string $unitCode = null, ?string $standardType = null) use (&$items): void {
            $items[] = compact('code', 'subject', 'title', 'schoolType', 'source', 'skCode', 'spCode', 'description', 'theme', 'competencies', 'unitCode', 'standardType');
        };

        $am = '525-alam-dan-manusia-pembelajaran-bersepadu-tahun-1.pdf';
        $themes = [
            ['1.0', 'Saya Unik dan Istimewa', '1.1', 'Diri Saya dan Keluarga', 'Diri Saya dan Keluarga', 'Bahagian tubuh, deria dan perubahan diri; ciri diwarisi, kasih sayang keluarga serta penghasilan karya seni.'],
            ['2.0', 'Saya Sihat, Saya Gembira', '2.1', 'Segar dan Ceria', 'Segar dan Ceria', 'Kesihatan dan kebersihan diri, hidangan utama, pemakanan seimbang serta aktiviti seni dan pergerakan.'],
            ['3.0', 'Kekal Selamat', '3.1', 'Jaga Diri, Jaga Kita', 'Jaga Diri, Jaga Kita', 'Keselamatan diri dan situasi selamat atau berisiko dalam persekitaran harian.'],
            ['4.0', 'Indahnya Alam', '4.1', 'Inspirasi Alam', 'Inspirasi Alam', 'Pemerhatian alam, benda hidup dan bukan hidup serta penghasilan karya berasaskan alam.'],
            ['5.0', 'Jendela Dunia', '5.1', 'Kraf Cahaya; 5.2 Mercu Tanda', 'Kraf Cahaya dan Mercu Tanda', 'Penerokaan cahaya melalui kraf dan pembelajaran tentang mercu tanda.'],
            ['6.0', 'Adiwira Cilik', '6.1', 'Pemikir Adiwira; 6.2 Pentas Adiwira', 'Pemikir Adiwira dan Pentas Adiwira', 'Aplikasi pengetahuan, kemahiran dan nilai Tema 1.0 hingga 5.0 untuk menyelesaikan masalah serta mempersembahkan hasil.'],
        ];
        foreach ($themes as [$n, $name, $sk, $sub, $title, $desc]) {
            $add('KP2027-T1-AM-T'.str_replace('.0', '', $n), 'Alam dan Manusia: Pembelajaran Bersepadu', $n.' '.$name.' — '.$title, 'SK', $am, $n.' '.$name, $sk, $desc.' Tajuk: '.$sub.'.', $name, ['communication', 'thinking', 'collaboration', 'creativity'], $sk, 'theme');
        }
        // Detailed learning standards for the first integrated theme (1.1), useful as representative SK/SP mappings.
        $amStandards = [
            ['1.1.1','Menyatakan bahagian tubuh manusia.'],['1.1.2','Menyanyikan lagu berkaitan bahagian tubuh manusia dengan sebutan yang betul mengikut tempo.'],['1.1.3','Memainkan corak irama melodi lagu berkaitan bahagian tubuh manusia menggunakan perkusi badan.'],['1.1.4','Mengenal pasti bahagian tubuh manusia yang berkaitan dengan deria.'],['1.1.5','Melukis bahagian tubuh yang berkaitan dengan deria.'],['1.1.6','Menggunakan pelbagai deria untuk membezakan objek berdasarkan ciri-ciri tertentu.'],['1.1.7','Mengenal pasti perubahan yang berlaku pada diri sejak dilahirkan.'],['1.1.8','Membandingkan dan membezakan tumbesaran dengan rakan dari segi saiz dan tinggi.'],['1.1.9','Menyanyikan lagu berkaitan keluarga dengan sebutan dan pic yang betul mengikut tempo.'],['1.1.10','Melakukan pergerakan berdasarkan lirik lagu.'],['1.1.11','Menyenaraikan ahli keluarga terdekat.'],['1.1.12','Mengenal pasti ciri-ciri yang diwarisi oleh anak daripada ibu, bapa, nenek dan datuk.'],['1.1.13','Menjelas melalui contoh ciri-ciri yang diwarisi oleh anak daripada ibu, bapa, nenek dan datuk.'],['1.1.14','Menyatakan cara menzahirkan perasaan kasih sayang kepada ahli keluarga.'],['1.1.15','Menghasilkan karya sebagai tanda penghargaan kepada ahli keluarga.'],
        ];
        foreach ($amStandards as [$sp, $desc]) $add('KP2027-T1-AM-'.$sp, 'Alam dan Manusia: Pembelajaran Bersepadu', $desc, 'SK', $am, '1.1 Diri Saya dan Keluarga', $sp, $desc, 'Saya Unik dan Istimewa', ['communication', 'thinking', 'creativity'], '1.0', 'SP');

        $math = '524-matematik-tahun-1.pdf';
        $mathUnits = [
            ['1.0','Nombor dan Operasi: Nombor Bulat hingga 100',[['1.1','Nilai Nombor','1.1.1','Menamakan nombor hingga 100.'],['1.1','Nilai Nombor','1.1.2','Membandingkan nilai nombor hingga 100.'],['1.1','Nilai Nombor','1.1.3','Mengenal susunan nombor.'],['1.1','Nilai Nombor','1.1.4','Mengenal pasti kedudukan nombor.'],['1.2','Ikatan Nombor','1.2.1','Menyatakan ikatan nombor satu digit.']]],
            ['2.0','Nombor dan Operasi: Operasi Asas',[['2.1','Tambah hingga 30','2.1.1','Memahami operasi tambah.'],['2.1','Tambah hingga 30','2.1.2','Menambah dua nombor dan hasil tambah dalam lingkungan 30.'],['2.1','Tambah hingga 30','2.1.3','Menyelesaikan masalah operasi tambah.'],['2.2','Tolak dalam lingkungan 30','2.2.1','Memahami operasi tolak.'],['2.2','Tolak dalam lingkungan 30','2.2.2','Menolak dua nombor dalam lingkungan 30.'],['2.2','Tolak dalam lingkungan 30','2.2.3','Menyelesaikan masalah operasi tolak dalam lingkungan 30.']]],
            ['3.0','Nombor dan Operasi: Wang',[['3.1','Wang Kertas dan Duit Syiling','3.1.1','Mengenal wang kertas dan duit syiling.'],['3.2','Nilai Wang','3.2.1','Menentukan nilai wang kertas hingga RM10 dan duit syiling hingga RM1.'],['3.2','Nilai Wang','3.2.2','Menukar wang kertas hingga RM10 dan duit syiling hingga RM1.']]],
            ['4.0','Sukatan dan Geometri: Ruang',[['4.1','Bentuk Dua Dimensi','4.1.1','Mengenal bentuk segi empat sama, segi empat tepat, segi tiga dan bulatan.'],['4.1','Bentuk Dua Dimensi','4.1.2','Menyusun bentuk dua dimensi mengikut pola.'],['4.1','Bentuk Dua Dimensi','4.1.3','Mengenal pasti bentuk asas daripada gabungan bentuk dua dimensi.']]],
            ['5.0','Sukatan dan Geometri: Masa',[['5.1','Masa dalam Sehari','5.1.1','Menyatakan masa dalam jam.'],['5.1','Masa dalam Sehari','5.1.2','Mengenal pasti urutan masa dalam sehari.'],['5.2','Tarikh, Hari, Minggu, Bulan dan Tahun','5.2.1','Membaca dan memahami maklumat dalam kalendar.']]],
            ['6.0','Sukatan dan Geometri: Ukuran Panjang',[['6.1','Unit Bukan Piawai','6.1.1','Mengukur panjang menggunakan unit bukan piawai.'],['6.1','Unit Bukan Piawai','6.1.2','Membanding ukuran panjang menggunakan objek bukan piawai.'],['6.2','Unit Piawai','6.2.1','Mengenal unit panjang, iaitu sentimeter (cm).'],['6.2','Unit Piawai','6.2.2','Mengukur panjang menggunakan unit sentimeter (cm).'],['6.2','Unit Piawai','6.2.3','Membandingkan ukuran panjang hingga tiga objek menggunakan sentimeter (cm).']]],
            ['7.0','Statistik dan Kebarangkalian: Pengurusan Data',[['7.1','Piktograf','7.1.1','Mengumpul maklumat berdasarkan situasi harian.'],['7.1','Piktograf','7.1.2','Memahami piktograf.'],['7.1','Piktograf','7.1.3','Membaca dan mendapatkan maklumat daripada piktograf.'],['7.1','Piktograf','7.1.4','Menyelesaikan masalah yang melibatkan situasi harian.']]],
        ];
        foreach ($mathUnits as [$unit, $title, $standards]) {
            $add('KP2027-T1-MATH-U'.str_replace('.0','',$unit), 'Matematik', $unit.' '.$title, 'SK', $math, $unit.' '.$title, null, 'Unit rasmi Matematik Tahun 1: '.$title.'.', $title, ['number_sense', 'reasoning', 'problem_solving'], $unit, 'unit');
            foreach ($standards as [$sk, $skTitle, $sp, $text]) $add('KP2027-T1-MATH-'.$sp, 'Matematik', $text, 'SK', $math, $sk.' '.$skTitle, $sp, $text, $title, ['number_sense', 'reasoning', 'problem_solving'], $unit, 'SP');
        }
        // Make the central requested measurement concept explicit and searchable even when it shares the unit's SP.
        $add('KP2027-T1-MATH-IKATAN-NOMBOR', 'Matematik', 'Ikatan nombor satu digit dalam lingkungan 18', 'SK', $math, '1.2 Ikatan Nombor', '1.2.1', 'Menyatakan ikatan nombor satu digit; skop rasmi ialah gabungan dua nombor satu digit dengan hasil dalam lingkungan 18.', 'Nombor dan Operasi: Nombor Bulat hingga 100', ['number_sense', 'mental_arithmetic'], '1.0', 'SP');
        $add('KP2027-T1-MATH-CM', 'Matematik', 'Ukuran panjang menggunakan sentimeter (cm)', 'SK', $math, '6.2 Unit Piawai', '6.2.1, 6.2.2, 6.2.3', 'Mengenal unit sentimeter (cm), mengukur panjang dan membandingkan ukuran panjang hingga tiga objek.', 'Sukatan dan Geometri: Ukuran Panjang', ['measurement', 'reasoning'], '6.0', 'SP');

        // BM official SK/SJK sections and SP statements.
        $bmSp = [
            ['1.1','Mendengar dan memahami maklumat penting dengan telitinya.',['1.1.1'=>'Mendengar untuk mengecam nama pelbagai bunyi persekitaran.','1.1.2'=>'Mendengar untuk mengecam nama abjad dan bunyi suku kata melalui lagu dan permainan bahasa.','1.1.3'=>'Mendengar untuk mengecam sebutan perkataan, frasa dan ujaran yang didengar.']],
            ['1.2','Mendengar dan memberikan respons terhadap maklumat yang disaring secara berhemah.',['1.2.1'=>'Mendengar untuk memberikan respons terhadap ujaran yang menggunakan kata panggilan dan kata ganti nama diri.','1.2.2'=>'Mendengar untuk memberikan respons terhadap ucapan yang sopan.','1.2.3'=>'Mendengar untuk memberikan respons terhadap arahan secara sopan.','1.2.4'=>'Mendengar untuk memberikan respons terhadap pertanyaan secara sopan.']],
            ['2.1','Bertutur berdasarkan maklumat penting secara sopan dalam pelbagai situasi.',['2.1.1'=>'Mengajuk bunyi persekitaran melalui lagu dan permainan bahasa.','2.1.2'=>'Menyebut abjad dan bunyi suku kata dengan sebutan yang betul melalui lagu dan permainan bahasa.','2.1.3'=>'Menyebut perkataan, frasa dan ujaran yang didengar dengan sebutan yang betul dan intonasi yang sesuai.']],
            ['2.2','Bertutur dan memberikan respons terhadap maklumat yang disaring secara berhemah.',['2.2.1'=>'Menyebut dan menggunakan ujaran secara sopan mengikut situasi di rumah dan di sekolah.','2.2.2'=>'Menyebut dan menggunakan ujaran secara sopan berdasarkan konteks.']],
            ['2.3','Bertutur dan menyampaikan pelbagai maklumat secara berhemah.',['2.3.1'=>'Bertutur tentang perihal diri dan keluarga dengan menggunakan perkataan, frasa dan ayat secara spontan dan sopan berdasarkan konteks.','2.3.2'=>'Bercerita tentang cerita yang mengandungi nilai-nilai murni berdasarkan bahan.','2.3.3'=>'Berlakon tentang cerita yang mengandungi nilai-nilai murni berdasarkan konteks.']],
            ['3.1','Membaca pelbagai bahan dan mendapatkan maklumat penting.',['3.1.1'=>'Membaca untuk mengenal, mengecam simbol dan abjad melalui lagu dan permainan bahasa.','3.1.2'=>'Membaca suku kata dan perkataan melalui lagu dan permainan bahasa.','3.1.3'=>'Membaca perkataan, frasa dan ayat dengan sebutan yang betul.']],
            ['3.2','Membaca dan memahami pelbagai maklumat penting secara jelas dan tersurat.',['3.2.1'=>'Membaca ayat dengan sebutan yang betul dan intonasi yang sesuai.','3.2.2'=>'Membaca untuk memahami maklumat daripada bahan berdasarkan konteks.','3.2.3'=>'Membaca untuk memberikan respons berdasarkan konteks secara bertatasusila.']],
            ['4.1','Menulis ayat secara mekanis dengan betulnya dan kemasnya.',['4.1.1'=>'Menulis huruf, suku kata dan perkataan dengan cara yang betul dan tulisan yang kemas.']],
            ['4.2','Membina dan menulis ayat yang bermakna.',['4.2.1'=>'Membina dan menulis perkataan, frasa dan ayat mudah berdasarkan bahan.']],
        ];
        foreach ([['SK','522-bahasa-melayu-sk-tahun-1.pdf'],['SJK','523-bahasa-melayu-sjk-tahun-1.pdf']] as [$type,$src]) foreach ($bmSp as [$sk,$skTitle,$sps]) {
                $add('KP2027-T1-BM-'.$type.'-'.$sk, 'Bahasa Melayu', $skTitle, $type, $src, $sk.' '.$skTitle, null, $skTitle, null, ['listening','speaking','reading','writing'], $sk, 'SK');
                foreach ($sps as $sp=>$text) $add('KP2027-T1-BM-'.$type.'-'.$sp, 'Bahasa Melayu', $text, $type, $src, $sk.' '.$skTitle, $sp, $text, null, ['listening','speaking','reading','writing'], $sk, 'SP');
        }

        // English: official four skills; scope SK vs SJK is kept distinct.
        $english = [
            ['1.0','Listening Skill',[['1.1','Recognise target language sounds',['1.1.1'=>'Recognise a limited range of high-frequency target language phonemes.']],['1.2','Understand meaning in a variety of contexts',['1.2.1'=>'Recognise words, names and numbers that they already know in short, simple recordings, delivered very slowly and clearly.','1.2.2'=>'Understand short, simple instructions for actions, delivered slowly and clearly, and accompanied by visuals or gestures, to be repeated if necessary.','1.2.3'=>'Understand short, very simple questions and statements delivered slowly and clearly, and accompanied by visuals or gestures, to be repeated if necessary.']],['1.3','Use appropriate listening strategies',['1.3.1'=>'Deduce the meaning of a word they hear, accompanied by a picture.']]]],
            ['2.0','Speaking Skill',[['2.1','Describe experiences in monologue',['2.1.1'=>'Describe themselves using simple words and short phrases provided.']],['2.2','Engage in conversation and informal discussion',['2.2.1'=>'Understand and use basic, formulaic expressions to greet, express thanks and make simple requests.','2.2.2'=>'Ask and answer simple questions about themselves and daily routines.']],['2.3','Address audiences',['2.3.1'=>'No Learning Standard; this standard is taught in later years.']],['2.4','Use appropriate speaking strategies',['2.4.1'=>'Indicate with simple words or gestures that they do not understand.']]]],
            ['3.0','Reading Skill',[['3.1','Recognise words by using knowledge of the sounds of letters',['3.1.1'=>'Recognise the shapes of the letters in the alphabet.','3.1.2'=>'Recognise and sound out with support initial, medial and final sounds.','3.1.3'=>'Blend phonemes (CVC, CCVC).','3.1.4'=>'Segment phonemes (CVC, CCVC).']],['3.2','Reading for orientation and for information, and reading correspondence',['3.2.1'=>'Find information about places, times and prices on posters, flyers and notices.','3.2.2'=>'Understand the simplest informational material with illustrations.','3.2.3'=>'Understand from a letter, card or email the event to which they are being invited.']],['3.3','Use appropriate reading strategies',['3.3.1'=>'Deduce the meaning of a word from an accompanying picture or icon.','3.3.2'=>'Use a simple picture dictionary to find, list and categorise words.']]]],
            ['4.0','Writing Skill',[['4.1','Form letters and words in neat legible print',['4.1.1'=>'Form upper and lower case letters of the alphabet from a model.']],['4.2','Demonstrate orthographic control, the use of vocabulary and language',['4.2.1'=>'Write words and phrases using the correct spelling.']],['4.3','Produce creative texts, essays and correspondence',['4.3.1'=>'Plan, draft and write simple sentences.']]]],
        ];
        foreach ([['SK','527-bahasa-inggeris-sk-tahun-1.pdf'],['SJK','528-bahasa-inggeris-sjk-tahun-1.pdf']] as [$type,$src]) foreach ($english as [$unit,$skill,$standards]) {
            $add('KP2027-T1-EN-'.$type.'-U'.str_replace('.0','',$unit), 'Bahasa Inggeris', $unit.' '.$skill, $type, $src, $unit.' '.$skill, null, 'Official learning skill: '.$skill.'.', null, ['listening','speaking','reading','writing'], $unit, 'unit');
            foreach ($standards as [$sk,$skTitle,$sps]) {
                $add('KP2027-T1-EN-'.$type.'-'.$sk, 'Bahasa Inggeris', $skTitle, $type, $src, $sk.' '.$skTitle, null, $skTitle, null, ['listening','speaking','reading','writing'], $unit, 'SK');
                foreach ($sps as $sp=>$text) $add('KP2027-T1-EN-'.$type.'-'.$sp, 'Bahasa Inggeris', $text, $type, $src, $sk.' '.$skTitle, $sp, $text, null, ['listening','speaking','reading','writing'], $unit, 'SP');
            }
        }

        $bc='530-bahasa-cina-sjk-tahun-1.pdf';
        $chinese = [
            ['1.1','听懂日常口头语言和书面语言，作出适当的回应，养成良好的聆听习惯。',['1.1.1'=>'听辨词语的发音，在语境中理解其意。','1.1.2'=>'听懂各类语料，抓住主要信息，理解主要内容。','1.1.3'=>'根据语调、表情和内容推测说话者的情感。']],
            ['2.1','在不同情境下进行有效的口语交际，养成礼貌、尊重的交际习惯。',['2.1.1'=>'根据交际对象和场合，使用适当的语言与他人交谈。','2.1.2'=>'聚焦话题展开对话，在交流中作出适当回应，延续交流。']],
            ['2.2','叙述见闻、讲述故事，培养愿意表达的态度、大胆说话的信心。',['2.2.1'=>'用完整的句子，清楚明白地叙述日常见闻，说明事情经过。','2.2.2'=>'用完整的句子，讲述看过或听过的故事，表达感受。']],
            ['3.1','认读和积累常用字词，培养识字能力和学习汉字的兴趣。',['3.1.1'=>'认识声母、韵母、声调，正确拼读音节。','3.1.2'=>'认识汉字字形特征，读准字音，理解字义。']],
            ['3.2','阅读图画书，建构阅读意识，体验阅读乐趣。',['3.2.1'=>'发现和理解图画与文字之间的对应关系，获取具体信息，展开想象。']],
            ['3.3','阅读各类文本，建构阅读理解和感受力，养成良好的阅读习惯。',['3.3.1'=>'阅读故事性文本，理解主要内容和情节，体会角色的经历和情感。']],
            ['3.4','朗读韵文和句段，增强语感，感受朗读的乐趣。',['3.4.1'=>'诵读各类韵文，初步感受语言的节奏美、韵律美。','3.4.2'=>'朗读句子，学习用正确的语音和语调，有感情地朗读。']],
            ['4.1','习写汉字，感受汉字的形体美，养成良好的写字习惯。',['4.1.1'=>'掌握正确的握笔姿势和书写坐姿。','4.1.2'=>'按正确的笔顺规则书写基本笔画。','4.1.3'=>'用硬笔在田字格上习写汉字，做到书写工整、规范。','4.1.4'=>'观察所写汉字，以评促学。']],
            ['4.2','观察和记录周遭事物，建构书面表达的意识，培养写作的兴趣。',['4.2.1'=>'用图文方式记录生活中的见闻、感受和想象。']],
        ];
        foreach ($chinese as [$sk,$skTitle,$sps]) {
            $add('KP2027-T1-BC-SJKC-'.$sk,'Bahasa Cina',$skTitle,'SJKC',$bc,$sk.' '.$skTitle,null,$skTitle,null,['listening','speaking','reading','writing'],$sk,'SK');
            foreach($sps as $sp=>$text) $add('KP2027-T1-BC-SJKC-'.$sp,'Bahasa Cina',$text,'SJKC',$bc,$sk.' '.$skTitle,$sp,$text,null,['listening','speaking','reading','writing'],$sk,'SP');
        }

        // Pendidikan Islam fields (the complete official seven fields and their named learning subfields).
        $pi='529-pendidikan-islam-tahun-1.pdf';
        foreach ([['1.0','Al-Quran','1.1','Asas Bacaan al-Quran'],['1.0','Al-Quran','1.2','Bacaan dan Hafazan: Surah al-Fatihah dan al-Ikhlas'],['2.0','Hadis','2.1','Bacaan dan Kefahaman Hadis Pilihan'],['3.0','Akidah','3.1','Keimanan Asas Kehidupan Mukmin'],['4.0','Fiqah','4.1','Konsep Bersuci'],['4.0','Fiqah','4.2','Kesempurnaan Solat'],['5.0','Akhlak dan Tasawuf','5.1','Pembentukan Karakter Peribadi Mukmin'],['6.0','Sirah','6.1','Perjalanan Hidup Nabi Muhammad SAW'],['7.0','Jawi','7.1','Asas Membaca dan Menulis Jawi']] as [$unit,$field,$sk,$title]) {
            $add('KP2027-T1-PI-'.$sk,'Pendidikan Islam',$title,'SK',$pi,$unit.' '.$field,$sk,$title,$field,['faith','practice','character'],$unit,'SK');
        }
        // Moral: five subject strands with their official sub-strands (not the standalone character programme).
        $pm='543-pendidikan-moral-tahun-1.pdf';
        foreach ([['1.0','Pembentukan Diri',['1.1'=>'Kenali Diri','1.2'=>'Sayangi Diri','1.3'=>'Disiplin Diri','1.4'=>'Hemat Berbelanja']],['2.0','Keluarga Saya',['2.1'=>'Kenali Peranan Ahli Keluarga','2.2'=>'Sayangi Ahli Keluarga','2.3'=>'Hormati Ahli Keluarga','2.4'=>'Amalan Agama atau Kepercayaan Keluarga']],['3.0','Hubungan Saya dengan Sekolah',['3.1'=>'Kenali Sekolah','3.2'=>'Sayangi Sekolah','3.3'=>'Hormati Warga Sekolah','3.4'=>'Patuhi Peraturan Sekolah']],['4.0','Kemoralan Sosial',['4.1'=>'Interaksi dalam Pergaulan','4.2'=>'Keprihatinan terhadap Haiwan','4.3'=>'Adab Penggunaan Peranti Digital']],['5.0','Negaraku Malaysia',['5.1'=>'Mengenali Kepelbagaian Bangsa','5.2'=>'Mengenali Kepelbagaian Bahasa','5.3'=>'Mengenali Kepelbagaian Budaya','5.4'=>'Mengenali Kepelbagaian Agama atau Kepercayaan']]] as [$unit,$strand,$subs]) {
            $add('KP2027-T1-PM-'.$unit,'Pendidikan Moral',$unit.' '.$strand,'SK',$pm,$unit.' '.$strand,null,$strand,$strand,['moral_reasoning','empathy','responsibility'],$unit,'unit');
            foreach($subs as $sk=>$title) $add('KP2027-T1-PM-'.$sk,'Pendidikan Moral',$title,'SK',$pm,$sk.' '.$title,null,$title,$strand,['moral_reasoning','empathy','responsibility'],$unit,'SK');
        }
        // Standalone cross-curricular Pembentukan Karakter programme (not Pendidikan Moral).
        $add('KP2027-T1-PK','Pembentukan Karakter','Program Pembentukan Karakter Tahun 1','SK','cross-curricular framework described in the ten BPK KP2027 curriculum PDFs',null,null,'Program standalone KP2027, dilaksanakan merentas mata pelajaran; bukan unit Pendidikan Moral. Elemen karakter diterapkan dalam PdP mengikut kesesuaian.',null,['integrity','empathy','responsibility','self_management'],'PK','programme');

        // Physical Education official learning fields / subfields.
        $pj='526-pendidikan-jasmani-tahun-1.pdf';
        foreach ([['1.0','Asas Pergerakan',['1.1'=>'Konsep Pergerakan','1.2'=>'Kemahiran Lokomotor dan Bukan Lokomotor','1.3'=>'Pergerakan Berirama','1.4'=>'Gimnastik Asas']],['2.0','Sukan dan Permainan',['2.1'=>'Kemahiran Manipulasi']],['3.0','Rekreasi dan Pendidikan Luar',[]],['4.0','Kecergasan Fizikal',['4.1'=>'Konsep Kecergasan','4.2'=>'Komponen Kecergasan Fizikal Berdasarkan Kesihatan']]] as [$unit,$field,$subs]) {
            $add('KP2027-T1-PJ-'.$unit,'Pendidikan Jasmani',$unit.' '.$field,'SK',$pj,$unit.' '.$field,null,$field,$field,['movement','fitness','safety'],$unit,'unit');
            foreach($subs as $sk=>$title) $add('KP2027-T1-PJ-'.$sk,'Pendidikan Jasmani',$title,'SK',$pj,$sk.' '.$title,null,$title,$field,['movement','fitness','safety'],$unit,'SK');
        }

        foreach ($items as $item) {
            $metadata = [
                'source' => $item['source'],
                'standard_type' => $item['standardType'],
                'unit_code' => $item['unitCode'],
                'school_scope' => $item['schoolType'],
                'origin' => 'BPK Dokumen Kurikulum KP2027 Tahun 1, Terbitan 2026',
            ];
            DB::table('curriculum_items')->updateOrInsert(
                ['school_id' => null, 'code' => $item['code']],
                [
                    'subject' => $item['subject'], 'title' => $item['title'], 'content' => $item['description'],
                    'framework' => 'kp2027', 'curriculum_version' => 'KP2027', 'year_level' => 'Tahun 1',
                    'grade_level' => 'Tahun 1', 'school_type' => $item['schoolType'], 'sk_code' => $item['skCode'],
                    'sp_code' => $item['spCode'], 'description' => $item['description'], 'theme' => $item['theme'],
                    'competencies' => json_encode($item['competencies'], JSON_THROW_ON_ERROR),
                    'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR), 'is_active' => true,
                    'updated_at' => now(), 'created_at' => now(),
                ]
            );
        }
    }
}
