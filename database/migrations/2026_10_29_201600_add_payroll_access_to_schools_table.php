<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('schools') && !Schema::hasColumn('schools', 'payroll_access')) {
            Schema::table('schools', function (Blueprint $table) {
                $table->enum('payroll_access', ['Yes', 'No'])->default('No')->after('combined_result_access');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('schools') && Schema::hasColumn('schools', 'payroll_access')) {
            Schema::table('schools', function (Blueprint $table) {
                $table->dropColumn('payroll_access');
            });
        }
    }
};
