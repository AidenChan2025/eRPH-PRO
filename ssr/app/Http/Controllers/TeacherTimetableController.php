<?php

namespace App\Http\Controllers;

use App\Models\TeacherProfile;
use App\Models\TeacherTimetableEntry;
use App\Models\TeacherTimetableUpload;
use App\Services\AuditLogger;
use App\Services\TimetableOcrService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TeacherTimetableController extends Controller
{
    public function index(Request $request)
    {
        $school = $request->attributes->get('school');
        $profile = TeacherProfile::where('school_id', $school->id)
            ->where('user_id', $request->user()->id)
            ->first();

        $entries = $profile
            ? TeacherTimetableEntry::query()
                ->where('school_id', $school->id)
                ->where('teacher_profile_id', $profile->id)
                ->where('is_active', true)
                ->orderBy('day_of_week')
                ->orderBy('start_time')
                ->get()
            : collect();

        $uploads = $profile
            ? TeacherTimetableUpload::query()
                ->where('school_id', $school->id)
                ->where('teacher_profile_id', $profile->id)
                ->latest('id')
                ->limit(10)
                ->get()
            : collect();

        return view('timetable.index', compact('school', 'profile', 'entries', 'uploads'));
    }

    public function upload(Request $request, TimetableOcrService $ocrService, AuditLogger $auditLogger)
    {
        $school = $request->attributes->get('school');
        $profile = TeacherProfile::where('school_id', $school->id)
            ->where('user_id', $request->user()->id)
            ->first();
        abort_unless($profile, 422, 'A teacher profile is required before uploading a timetable.');

        $request->validate([
            'timetable_image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,csv,txt', 'max:8192'],
        ]);

        $file = $request->file('timetable_image');
        $binary = file_get_contents($file->getRealPath());
        $sha256 = hash('sha256', $binary);
        $mimeType = (string) ($file->getMimeType() ?: 'image/jpeg');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $storagePath = sprintf('timetables/%d/%d/%s.%s', $school->id, $profile->id, Str::uuid()->toString(), $ext);

        Storage::disk('local')->put($storagePath, $binary);

        if (in_array($ext, ['csv', 'txt'], true)) {
            $entries = $ext === 'csv'
                ? $ocrService->parseEntriesFromCsv($binary)
                : $ocrService->parseEntriesFromPlainText($binary);
            $ocr = [
                'provider' => $ext === 'csv' ? 'csv_parser' : 'text_parser',
                'status' => count($entries) > 0 ? 'completed' : 'manual_required',
                'entries' => $entries,
                'error' => count($entries) > 0 ? null : 'No structured rows detected in file. Please enter or edit rows manually.',
            ];
        } else {
            $ocr = $ocrService->extract($binary, $mimeType);
        }

        $upload = TeacherTimetableUpload::create([
            'school_id' => $school->id,
            'teacher_profile_id' => $profile->id,
            'uploaded_by' => $request->user()->id,
            'original_filename' => mb_substr($file->getClientOriginalName(), 0, 255),
            'storage_path' => $storagePath,
            'mime_type' => $mimeType,
            'file_size' => $file->getSize() ?: strlen($binary),
            'sha256' => $sha256,
            'ocr_provider' => $ocr['provider'],
            'ocr_status' => $ocr['status'],
            'extracted_entries' => $ocr['entries'],
            'error_message' => $ocr['error'],
        ]);

        $auditLogger->record('timetable.uploaded', $school, TeacherTimetableUpload::class, (string) $upload->id, [
            'ocr_provider' => $ocr['provider'],
            'ocr_status' => $ocr['status'],
            'extracted_count' => count($ocr['entries']),
            'sha256' => $sha256,
        ]);

        $message = $ocr['status'] === 'completed'
            ? 'Timetable photo archived and OCR extracted '.count($ocr['entries']).' period(s). Please review and click Apply.'
            : 'Timetable photo archived. Please review or enter your periods below and click Apply.';

        return redirect()->route('timetable.show', $upload)->with('status', $message);
    }

    public function show(Request $request, TeacherTimetableUpload $upload)
    {
        $school = $request->attributes->get('school');
        $this->authorizeUploadAccess($request, $school->id, $upload, allowReviewer: false);

        $rows = is_array($upload->extracted_entries) && count($upload->extracted_entries) > 0
            ? $upload->extracted_entries
            : [
                ['day_of_week' => 1, 'start_time' => '07:40', 'end_time' => '08:10', 'subject' => '', 'class_name' => '', 'room' => ''],
            ];

        return view('timetable.show', compact('school', 'upload', 'rows'));
    }

    public function image(Request $request, TeacherTimetableUpload $upload)
    {
        $school = $request->attributes->get('school');
        $this->authorizeUploadAccess($request, $school->id, $upload, allowReviewer: true);

        abort_unless(Storage::disk('local')->exists($upload->storage_path), 404);

        return response(
            Storage::disk('local')->get($upload->storage_path),
            200,
            [
                'Content-Type' => $upload->mime_type,
                'Content-Disposition' => 'inline; filename="'.addslashes(basename($upload->original_filename)).'"',
            ]
        );
    }

    public function apply(Request $request, TeacherTimetableUpload $upload, AuditLogger $auditLogger)
    {
        $school = $request->attributes->get('school');
        $this->authorizeUploadAccess($request, $school->id, $upload, allowReviewer: false);

        $data = $request->validate([
            'entries' => ['required', 'array', 'min:1', 'max:80'],
            'entries.*.day_of_week' => ['required', 'integer', 'min:1', 'max:7'],
            'entries.*.start_time' => ['required', 'date_format:H:i'],
            'entries.*.end_time' => ['required', 'date_format:H:i'],
            'entries.*.subject' => ['required', 'string', 'max:120'],
            'entries.*.class_name' => ['required', 'string', 'max:120'],
            'entries.*.room' => ['nullable', 'string', 'max:80'],
        ]);

        $cleanEntries = collect($data['entries'])->map(fn (array $row) => [
            'day_of_week' => (int) $row['day_of_week'],
            'start_time' => $row['start_time'],
            'end_time' => $row['end_time'],
            'subject' => trim($row['subject']),
            'class_name' => trim($row['class_name']),
            'room' => isset($row['room']) && trim((string) $row['room']) !== '' ? trim((string) $row['room']) : null,
        ])->values();

        DB::transaction(function () use ($school, $upload, $cleanEntries) {
            TeacherTimetableEntry::query()
                ->where('school_id', $school->id)
                ->where('teacher_profile_id', $upload->teacher_profile_id)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            foreach ($cleanEntries as $entry) {
                TeacherTimetableEntry::create([
                    'school_id' => $school->id,
                    'teacher_profile_id' => $upload->teacher_profile_id,
                    'upload_id' => $upload->id,
                    'day_of_week' => $entry['day_of_week'],
                    'start_time' => $entry['start_time'],
                    'end_time' => $entry['end_time'],
                    'subject' => $entry['subject'],
                    'class_name' => $entry['class_name'],
                    'room' => $entry['room'],
                    'is_active' => true,
                ]);
            }

            $upload->update([
                'extracted_entries' => $cleanEntries->all(),
                'applied_at' => now(),
            ]);
        });

        $auditLogger->record('timetable.applied', $school, TeacherTimetableUpload::class, (string) $upload->id, [
            'applied_count' => $cleanEntries->count(),
        ]);

        return redirect()->route('timetable.index')->with('status', "Timetable applied ({$cleanEntries->count()} period(s) active). You can now auto-generate weekly RPH drafts.");
    }

    private function authorizeUploadAccess(Request $request, int $schoolId, TeacherTimetableUpload $upload, bool $allowReviewer): void
    {
        abort_unless($upload->school_id === $schoolId, 404);

        $isOwner = TeacherProfile::query()
            ->where('school_id', $schoolId)
            ->where('user_id', $request->user()->id)
            ->whereKey($upload->teacher_profile_id)
            ->exists();

        if ($isOwner) {
            return;
        }

        if ($allowReviewer) {
            $membership = $request->attributes->get('membership');
            if (in_array($membership?->role, ['school_admin', 'principal', 'vice_principal'], true)) {
                return;
            }
        }

        abort(403);
    }
}
