<?php

namespace App\Http\Controllers;

use App\Models\CurriculumItem;
use Illuminate\Http\Request;
use App\Services\SsrCache;

class DskpController extends Controller
{
    public function index(Request $request)
    {
        $school = $request->attributes->get('school');
        $filters = $request->only(['school_type', 'grade_level', 'subject', 'q', 'page']);
        ksort($filters);
        $cacheKey = 'ssr:dskp:'.SsrCache::version('curriculum').':school:'.$school->id.':'.sha1((string) json_encode($filters));
        $items = SsrCache::remember($cacheKey, fn () => CurriculumItem::withoutGlobalScopes()
            ->where(fn ($query) => $query->where('school_id', $school->id)->orWhereNull('school_id'))
            ->when($request->filled('school_type'), fn ($q) => $q->where('school_type', $request->string('school_type')))
            ->when($request->filled('grade_level'), fn ($q) => $q->where('grade_level', $request->string('grade_level')))
            ->when($request->filled('subject'), fn ($q) => $q->where('subject', $request->string('subject')))
            ->when($request->filled('q'), function ($q) use ($request): void {
                $term = $request->string('q')->toString();
                $q->where(fn ($search) => $search->where('title', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%")
                    ->orWhere('sk_code', 'like', "%{$term}%")
                    ->orWhere('sp_code', 'like', "%{$term}%"));
            })
            ->where('is_active', true)
            ->orderBy('school_type')->orderBy('grade_level')->orderBy('subject')->orderBy('title')
            ->paginate(25)->withQueryString());

        return view('dskp.index', compact('school', 'items'));
    }

    public function lookup(Request $request)
    {
        $school = $request->attributes->get('school');
        $subject = trim((string) $request->query('subject', ''));
        $className = trim((string) $request->query('class_name', ''));
        $yearNum = null;
        if (preg_match('/\b([1-6])\b/', $className, $m)) {
            $yearNum = (int) $m[1];
        }

        $query = CurriculumItem::withoutGlobalScopes()
            ->where(fn ($q) => $q->where('school_id', $school->id)->orWhereNull('school_id'))
            ->where('is_active', true);

        if ($subject !== '') {
            $query->where('subject', 'like', '%'.$subject.'%');
        }
        if ($yearNum !== null) {
            $query->where(function ($q) use ($yearNum): void {
                $q->where('year_level', $yearNum)
                    ->orWhere('grade_level', 'like', '%'.$yearNum.'%');
            });
        }

        $items = $query->orderBy('theme')->orderBy('sk_code')->orderBy('sp_code')->limit(120)->get();

        // Fallback to subject-only if year filter returned empty
        if ($items->isEmpty() && $subject !== '' && $yearNum !== null) {
            $items = CurriculumItem::withoutGlobalScopes()
                ->where(fn ($q) => $q->where('school_id', $school->id)->orWhereNull('school_id'))
                ->where('is_active', true)
                ->where('subject', 'like', '%'.$subject.'%')
                ->orderBy('theme')->orderBy('sk_code')->orderBy('sp_code')->limit(80)->get();
        }

        $textbookLabel = trim(($subject ?: 'KPM').($yearNum ? " Tahun {$yearNum}" : '').' — Buku Teks Digital (DELIMa KPM)');
        $textbookQuery = rawurlencode(trim("Buku Teks Digital KPM {$subject}".($yearNum ? " Tahun {$yearNum}" : '')));

        return response()->json([
            'textbook' => [
                'label' => $textbookLabel,
                'url' => "https://sites.google.com/moe-dl.edu.my/buku-teks-digital?q={$textbookQuery}",
            ],
            'items' => $items->map(fn (CurriculumItem $item) => [
                'id' => $item->id,
                'theme' => $item->theme ?: ($item->title ?: 'General'),
                'title' => $item->title ?: '',
                'sk_code' => $item->sk_code ?: '',
                'sp_code' => $item->sp_code ?: '',
                'description' => $item->description ?: ($item->content ?: ''),
                'framework' => $item->framework ?: ($item->curriculum_version ?: 'KSSR'),
                'textbook_ref' => data_get($item->metadata, 'textbook_reference') ?: $textbookLabel,
            ])->values(),
        ]);
    }
}
