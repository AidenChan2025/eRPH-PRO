<?php

namespace App\Services;

use App\Models\CurriculumItem;
use App\Models\School;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class RptCalendar2027Service
{
    /**
     * Built-in 2027 Malaysian Academic Calendar (Kalendar Akademik KPM 2027).
     * Holiday weeks are automatically inserted between teaching weeks.
     *
     * @return array<int, array{type: string, week_no: int|null, start: string, end: string, label: string}>
     */
    public function build2027Schedule(string $group = 'B'): array
    {
        $group = strtoupper($group) === 'A' ? 'A' : 'B';
        // Kumpulan A starts Sunday (10 Jan 2027), Kumpulan B starts Monday (11 Jan 2027)
        $cursor = $group === 'A' ? Carbon::create(2027, 1, 10) : Carbon::create(2027, 1, 11);
        $teachingDays = 4; // 5-day school week (Sun-Thu or Mon-Fri)

        $holidays = [
            6 => 'Cuti Perayaan · Tahun Baru Cina 2027 (农历新年假期)',
            11 => 'Cuti Penggal 1 · Sesi 2027 (第一学期期中假期)',
            21 => 'Cuti Pertengahan Tahun 2027 · Minggu 1 (年中假期 · 第1周)',
            22 => 'Cuti Pertengahan Tahun 2027 · Minggu 2 (年中假期 · 第2周)',
            33 => 'Cuti Penggal 2 · Sesi 2027 (第二学期期中假期)',
            44 => 'Cuti Akhir Persekolahan Sesi 2027 (年终学校假期)',
        ];

        $schedule = [];
        $teachingWeekNo = 1;

        for ($slot = 1; $slot <= 44; $slot++) {
            $start = $cursor->copy();
            $end = $cursor->copy()->addDays($teachingDays);

            if (isset($holidays[$slot])) {
                $schedule[] = [
                    'type' => 'holiday',
                    'week_no' => null,
                    'start' => $start->format('d M Y'),
                    'end' => $end->format('d M Y'),
                    'label' => $holidays[$slot],
                ];
            } else {
                $schedule[] = [
                    'type' => 'teaching',
                    'week_no' => $teachingWeekNo,
                    'start' => $start->format('d M Y'),
                    'end' => $end->format('d M Y'),
                    'label' => "Minggu {$teachingWeekNo}",
                ];
                $teachingWeekNo++;
            }

            $cursor->addWeek();
        }

        return $schedule;
    }

    /**
     * Distribute a subject + year level's DSKP / KP2027 curriculum items across 2027 teaching weeks.
     *
     * @return array<int, array<string, mixed>>
     */
    public function generateForSubject(School $school, string $subject, int $yearLevel, string $group = 'B'): array
    {
        $schedule = $this->build2027Schedule($group);

        $items = CurriculumItem::withoutGlobalScopes()
            ->where(fn ($q) => $q->where('school_id', $school->id)->orWhereNull('school_id'))
            ->where('is_active', true)
            ->where('subject', 'like', '%'.$subject.'%')
            ->where(function ($q) use ($yearLevel): void {
                $q->where('year_level', $yearLevel)
                    ->orWhere('grade_level', 'like', '%'.$yearLevel.'%');
            })
            ->orderBy('theme')
            ->orderBy('sk_code')
            ->orderBy('sp_code')
            ->get();

        // Fallback to subject-only if year-specific items are sparse
        if ($items->isEmpty()) {
            $items = CurriculumItem::withoutGlobalScopes()
                ->where(fn ($q) => $q->where('school_id', $school->id)->orWhereNull('school_id'))
                ->where('is_active', true)
                ->where('subject', 'like', '%'.$subject.'%')
                ->orderBy('theme')
                ->orderBy('sk_code')
                ->orderBy('sp_code')
                ->limit(60)
                ->get();
        }

        $teachingWeeksCount = collect($schedule)->where('type', 'teaching')->count();
        $chunks = $items->isNotEmpty()
            ? $items->chunk((int) max(1, ceil($items->count() / max(1, $teachingWeeksCount))))->values()
            : collect();

        $weekIdx = 0;
        $rows = [];

        foreach ($schedule as $entry) {
            if ($entry['type'] === 'holiday') {
                $rows[] = array_merge($entry, ['items' => collect()]);
                continue;
            }

            /** @var Collection<int, CurriculumItem> $weekItems */
            $weekItems = $chunks->get($weekIdx, collect());
            $rows[] = array_merge($entry, ['items' => $weekItems]);
            $weekIdx++;
        }

        return $rows;
    }

    /**
     * List available subjects in the curriculum bank for the school.
     *
     * @return array<int, string>
     */
    public function availableSubjects(School $school): array
    {
        $subjects = CurriculumItem::withoutGlobalScopes()
            ->where(fn ($q) => $q->where('school_id', $school->id)->orWhereNull('school_id'))
            ->where('is_active', true)
            ->whereNotNull('subject')
            ->distinct()
            ->orderBy('subject')
            ->pluck('subject')
            ->filter()
            ->values()
            ->all();

        return count($subjects) > 0 ? $subjects : ['Bahasa Melayu', 'Bahasa Inggeris', 'Matematik', 'Sains', 'Bahasa Cina'];
    }
}
