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
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('marks') && Schema::hasColumn('marks', 'level4_mark')) {
            Schema::table('marks', function (Blueprint $table) {
                $table->dropColumn('level4_mark');
            });
        }
    }
};
