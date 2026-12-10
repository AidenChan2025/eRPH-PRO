<?php
namespace App\Http\Controllers;
use App\Models\CurriculumItem;
use App\Services\KpmDictionaryService;
use App\Services\RphAiAssistant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
class LessonPlanAiController extends Controller
{
    public function generate(Request $request, KpmDictionaryService $dictionary, RphAiAssistant $assistant): JsonResponse
    {
        $data = $request->validate(['school_type'=>['nullable','string','max:20'],'grade_level'=>['required','string','max:40'],'subject'=>['required','string','max:120'],'class_name'=>['nullable','string','max:120'],'topic'=>['nullable','string','max:240'],'curriculum_item_id'=>['nullable','integer']]);
        $school = $request->attributes->get('school');
        $item = CurriculumItem::query()->withoutGlobalScopes()->whereKey($data['curriculum_item_id'] ?? 0)->where('is_active',true)->where(fn ($query) => $query->where('school_id',$school->id)->orWhereNull('school_id'))->first();
        if ($item && $item->school_id !== null && (int) $item->school_id !== (int) $school->id) $item = null;
        $title=$item?->title?:($data['topic'] ?? $data['subject']);
        $draft = $assistant->draft(['school_type'=>$data['school_type'] ?? 'SK','grade_level'=>$data['grade_level'],'subject'=>$data['subject'],'class_name'=>$data['class_name'] ?? null,'topic'=>$title,'curriculum_code'=>$item?->code,'curriculum_item_id'=>$item?->id]);
        $values=fn(string $key,string $fallback):string=>implode(', ',array_slice($dictionary->get($key),0,3))?:$fallback;
        return response()->json(['data'=>[...$draft,'aktiviti_utama'=>$draft['aktiviti'],'aktiviti_penutup'=>'Murid membuat rumusan dan menjawab soalan exit ticket.','bbm'=>'Buku teks, lembaran kerja dan bahan digital.','emk'=>$values('emk','Bahasa, TMK'),'nilai_murni'=>$values('nilai_murni','Kerjasama, bertanggungjawab'),'kbat'=>$values('kbat','Menganalisis, mencipta'),'pbd'=>$draft['pentaksiran'],'metadata'=>['school_type'=>$data['school_type'] ?? 'SK','grade_level'=>$data['grade_level'],'subject'=>$data['subject'],'class_name'=>$data['class_name'] ?? null,'curriculum_item_id'=>$item?->id,'curriculum_code'=>$item?->code,'source'=>$draft['source']]]]);
    }

    public function coTeachingSplit(Request $request, RphAiAssistant $assistant): JsonResponse
    {
        $data = $request->validate(['model'=>['nullable','in:One Teach One Observe,One Teach One Assist,Station Teaching,Parallel Teaching,Alternative Teaching,Team Teaching'],'topic'=>['nullable','string','max:240'],'subject'=>['nullable','string','max:120'],'class_name'=>['nullable','string','max:120']]);
        return response()->json(['data'=>$assistant->coTeachingSplit($data)]);
    }
}
