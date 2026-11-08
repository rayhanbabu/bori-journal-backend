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
        if (Schema::hasTable('schools') && !Schema::hasColumn('schools', 'combined_pass_number_access')) {
            Schema::table('schools', function (Blueprint $table) {
                $table->enum('combined_pass_number_access', ['Yes', 'No'])->default('No');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('schools') && Schema::hasColumn('schools', 'combined_pass_number_access')) {
            Schema::table('schools', function (Blueprint $table) {
                $table->dropColumn('combined_pass_number_access');
            });
        }
    }
};
