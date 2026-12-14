<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeacherTimetableEntry extends Model
{
    use BelongsToSchoolTenant;

    protected $fillable = [
        'school_id',
        'teacher_profile_id',
        'upload_id',
        'day_of_week',
        'start_time',
        'end_time',
        'subject',
        'class_name',
        'room',
        'is_active',
    ];

    protected $casts = [
        'day_of_week' => 'integer',
        'is_active' => 'boolean',
    ];

    public function teacherProfile(): BelongsTo
    {
        return $this->belongsTo(TeacherProfile::class);
    }

    public function upload(): BelongsTo
    {
        return $this->belongsTo(TeacherTimetableUpload::class, 'upload_id');
    }

    public function dayLabel(): string
    {
        return match ($this->day_of_week) {
            1 => 'Monday',
            2 => 'Tuesday',
            3 => 'Wednesday',
            4 => 'Thursday',
            5 => 'Friday',
            6 => 'Saturday',
            7 => 'Sunday',
            default => 'Day '.$this->day_of_week,
        };
    }
}
