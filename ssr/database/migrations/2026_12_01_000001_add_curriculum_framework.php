<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::table('curriculum_items', function (Blueprint $table): void {
        $table->string('framework', 32)->default('kssr_2017')->after('curriculum_version');
        $table->string('theme')->nullable()->after('framework');
        $table->json('competencies')->nullable()->after('theme');
        $table->index(['framework', 'grade_level'], 'curriculum_framework_grade_idx');
    }); }
    public function down(): void { Schema::table('curriculum_items', function (Blueprint $table): void { $table->dropIndex('curriculum_framework_grade_idx'); $table->dropColumn(['framework','theme','competencies']); }); }
};
