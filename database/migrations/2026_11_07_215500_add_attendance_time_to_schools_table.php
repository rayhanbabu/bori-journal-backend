<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('schools') && !Schema::hasColumn('schools', 'attendance_time')) {
            Schema::table('schools', function (Blueprint $table) {
                $table->enum('attendance_time', ['Software', 'Machine'])->default('Software')->after('payroll_access');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('schools') && Schema::hasColumn('schools', 'attendance_time')) {
            Schema::table('schools', function (Blueprint $table) {
                $table->dropColumn('attendance_time');
            });
        }
    }
};
