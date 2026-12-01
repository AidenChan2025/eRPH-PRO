<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table): void {
            $table->string('school_code', 32)->nullable()->after('name');
            $table->string('school_type', 32)->nullable()->after('school_code');
            $table->string('state', 64)->nullable()->after('school_type');
            $table->string('ppd', 120)->nullable()->after('state');
            $table->string('pic_name', 120)->nullable()->after('ppd');
            $table->string('pic_role', 64)->nullable()->after('pic_name');
            $table->string('pic_email', 191)->nullable()->after('pic_role');
            $table->string('pic_phone', 40)->nullable()->after('pic_email');
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table): void {
            $table->dropColumn(['school_code', 'school_type', 'state', 'ppd', 'pic_name', 'pic_role', 'pic_email', 'pic_phone']);
        });
    }
};
