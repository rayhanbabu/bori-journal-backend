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
        if (Schema::hasTable('marks') && !Schema::hasColumn('marks', 'combined_result_status')) {
            Schema::table('marks', function (Blueprint $table) {
                $table->boolean('combined_result_status')->default(false);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('marks') && Schema::hasColumn('marks', 'combined_result_status')) {
            Schema::table('marks', function (Blueprint $table) {
                $table->dropColumn('combined_result_status');
            });
        }
    }
};
