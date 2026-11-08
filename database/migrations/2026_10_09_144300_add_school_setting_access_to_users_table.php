<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'school_setting_access')) {
                $table->enum('school_setting_access', ['Yes', 'No'])->default('No')->after('school_edit_access');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'school_setting_access')) {
                $table->dropColumn('school_setting_access');
            }
        });
    }
};
