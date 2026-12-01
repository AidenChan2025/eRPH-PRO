<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('lesson_plans', function (Blueprint $table): void { $table->string('teaching_mode', 20)->default('solo')->after('class_name'); });
        Schema::create('lesson_plan_participants', function (Blueprint $table): void {
            $table->id(); $table->foreignId('lesson_plan_id')->constrained()->cascadeOnDelete(); $table->foreignId('teacher_profile_id')->constrained()->restrictOnDelete();
            $table->string('role_label', 80)->nullable(); $table->timestamp('signoff_at')->nullable(); $table->text('individual_reflection')->nullable(); $table->timestamps();
            $table->unique(['lesson_plan_id','teacher_profile_id'], 'lp_participant_unique'); $table->index(['lesson_plan_id','signoff_at'], 'lp_participant_signoff_idx');
        });
        Schema::create('lesson_plan_assessments', function (Blueprint $table): void {
            $table->id(); $table->foreignId('lesson_plan_id')->constrained()->cascadeOnDelete(); $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $table->string('standard_code', 80)->nullable(); $table->unsignedTinyInteger('proficiency_level'); $table->text('comment')->nullable(); $table->timestamps();
            $table->index(['lesson_plan_id','standard_code'], 'lp_assessment_standard_idx');
        });
    }
    public function down(): void { Schema::dropIfExists('lesson_plan_assessments'); Schema::dropIfExists('lesson_plan_participants'); Schema::table('lesson_plans', fn (Blueprint $table) => $table->dropColumn('teaching_mode')); }
};
