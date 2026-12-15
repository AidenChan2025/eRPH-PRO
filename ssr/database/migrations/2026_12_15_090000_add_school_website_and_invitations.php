<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            if (! Schema::hasColumn('schools', 'school_code')) {
                $table->string('school_code', 32)->nullable()->after('subdomain');
            }
            if (! Schema::hasColumn('schools', 'school_type')) {
                $table->string('school_type', 20)->nullable()->after('school_code');
            }
            if (! Schema::hasColumn('schools', 'ppd_state')) {
                $table->string('ppd_state', 160)->nullable()->after('school_type');
            }
            if (! Schema::hasColumn('schools', 'motto')) {
                $table->string('motto', 255)->nullable();
            }
            if (! Schema::hasColumn('schools', 'vision')) {
                $table->text('vision')->nullable();
            }
            if (! Schema::hasColumn('schools', 'mission')) {
                $table->text('mission')->nullable();
            }
            if (! Schema::hasColumn('schools', 'principal_name')) {
                $table->string('principal_name', 160)->nullable();
            }
            if (! Schema::hasColumn('schools', 'welcome_message')) {
                $table->text('welcome_message')->nullable();
            }
            if (! Schema::hasColumn('schools', 'school_hours')) {
                $table->string('school_hours', 160)->nullable();
            }
            if (! Schema::hasColumn('schools', 'theme_color')) {
                $table->string('theme_color', 20)->nullable();
            }
            if (! Schema::hasColumn('schools', 'onboarding_completed_at')) {
                $table->timestamp('onboarding_completed_at')->nullable();
            }
        });

        Schema::create('school_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('token', 64)->unique();
            $table->string('recipient_email', 255);
            $table->string('role', 40)->default('school_admin');
            $table->string('status', 24)->default('pending'); // pending, completed, expired
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'status']);
            $table->index(['recipient_email', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_invitations');

        Schema::table('schools', function (Blueprint $table) {
            $cols = [
                'school_code', 'school_type', 'ppd_state', 'motto', 'vision', 'mission',
                'principal_name', 'welcome_message', 'school_hours', 'theme_color', 'onboarding_completed_at',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('schools', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
