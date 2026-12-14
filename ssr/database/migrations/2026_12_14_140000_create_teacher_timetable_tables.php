<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teacher_timetable_uploads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->string('original_filename', 255);
            $table->string('storage_path', 500);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');
            $table->string('sha256', 64);
            $table->string('ocr_provider', 40)->nullable();
            $table->string('ocr_status', 32)->default('pending'); // pending, completed, manual_required, failed
            $table->json('extracted_entries')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'teacher_profile_id']);
        });

        Schema::create('teacher_timetable_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('upload_id')->nullable()->constrained('teacher_timetable_uploads')->nullOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 1=Mon .. 7=Sun
            $table->string('start_time', 5); // HH:MM
            $table->string('end_time', 5); // HH:MM
            $table->string('subject', 120);
            $table->string('class_name', 120);
            $table->string('room', 80)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['school_id', 'teacher_profile_id', 'is_active'], 'tte_school_teacher_active_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_timetable_entries');
        Schema::dropIfExists('teacher_timetable_uploads');
    }
};
