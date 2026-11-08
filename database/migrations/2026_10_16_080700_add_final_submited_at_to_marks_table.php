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
        if (Schema::hasTable('marks') && !Schema::hasColumn('marks', 'final_submited_at')) {
            Schema::table('marks', function (Blueprint $table) {
                $table->timestamp('final_submited_at')->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('marks') && Schema::hasColumn('marks', 'final_submited_at')) {
            Schema::table('marks', function (Blueprint $table) {
                $table->dropColumn('final_submited_at');
            });
        }
    }
};
