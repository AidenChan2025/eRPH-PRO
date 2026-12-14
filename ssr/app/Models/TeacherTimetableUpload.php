<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TeacherTimetableUpload extends Model
{
    use BelongsToSchoolTenant;

    protected $fillable = [
        'school_id',
        'teacher_profile_id',
        'uploaded_by',
        'original_filename',
        'storage_path',
        'mime_type',
        'file_size',
        'sha256',
        'ocr_provider',
        'ocr_status',
        'extracted_entries',
        'error_message',
        'applied_at',
    ];

    protected $casts = [
        'extracted_entries' => 'array',
        'applied_at' => 'datetime',
    ];

    public function teacherProfile(): BelongsTo
    {
        return $this->belongsTo(TeacherProfile::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(TeacherTimetableEntry::class, 'upload_id');
    }
}
