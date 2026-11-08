<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('marks') && !Schema::hasColumn('marks', 'level4_mark')) {
            Schema::table('marks', function (Blueprint $table) {
                $table->double('level4_mark', 8, 2)->default(0);
            });
        }

        if (Schema::hasTable('marks') && !Schema::hasColumn('marks', 'level5_mark')) {
            Schema::table('marks', function (Blueprint $table) {
                $table->double('level5_mark', 8, 2)->default(0);
            });
        }

        if (Schema::hasTable('combinedmarks') && !Schema::hasColumn('combinedmarks', 'level5_mark')) {
            Schema::table('combinedmarks', function (Blueprint $table) {
                $table->double('level5_mark', 8, 2)->default(0)->after('level4_mark');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('marks') && Schema::hasColumn('marks', 'level5_mark')) {
            Schema::table('marks', function (Blueprint $table) {
                $table->dropColumn('level5_mark');
            });
        }

        if (Schema::hasTable('marks') && Schema::hasColumn('marks', 'level4_mark')) {
            Schema::table('marks', function (Blueprint $table) {
                $table->dropColumn('level4_mark');
            });
        }

        if (Schema::hasTable('combinedmarks') && Schema::hasColumn('combinedmarks', 'level5_mark')) {
            Schema::table('combinedmarks', function (Blueprint $table) {
                $table->dropColumn('level5_mark');
            });
        }
    }
};
