<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('exams') && !Schema::hasColumn('exams', 'serial')) {
            Schema::table('exams', function (Blueprint $table) {
                $table->integer('serial')->nullable()->after('exam_status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('exams') && Schema::hasColumn('exams', 'serial')) {
            Schema::table('exams', function (Blueprint $table) {
                $table->dropColumn('serial');
            });
        }
    }
};
