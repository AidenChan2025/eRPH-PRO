<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::create('inspection_grants', function (Blueprint $table): void {
        $table->id(); $table->foreignId('school_id')->constrained()->cascadeOnDelete(); $table->foreignId('granted_to')->constrained('users')->cascadeOnDelete(); $table->foreignId('granted_by')->constrained('users')->restrictOnDelete();
        $table->string('grade_level', 40)->nullable(); $table->string('subject', 120)->nullable(); $table->unsignedTinyInteger('week_from')->nullable(); $table->unsignedTinyInteger('week_to')->nullable();
        $table->boolean('allow_comments')->default(false); $table->boolean('allow_export')->default(false); $table->timestamp('expires_at'); $table->string('watermark', 160)->nullable(); $table->timestamps();
        $table->index(['school_id','granted_to','expires_at'], 'inspection_grant_access_idx');
    }); }
    public function down(): void { Schema::dropIfExists('inspection_grants'); }
};
