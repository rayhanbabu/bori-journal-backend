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
        if (!Schema::hasTable('subjects') || Schema::hasColumn('subjects', 'combined_pass_number1')) {
            return;
        }

        Schema::table('subjects', function (Blueprint $table) {
            $table->json('combined_pass_number1')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('subjects') && Schema::hasColumn('subjects', 'combined_pass_number1')) {
            Schema::table('subjects', function (Blueprint $table) {
                $table->dropColumn('combined_pass_number1');
            });
        }
    }
};
