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
        Schema::table('shifts', function (Blueprint $table) {
            if (!Schema::hasColumn('shifts', 'color')) {
                $table->string('color', 20)->nullable()->after('shift_name');
            }
            if (!Schema::hasColumn('shifts', 'initial')) {
                $table->string('initial', 5)->nullable()->after('color');
            }
        });

        Schema::table('shifts', function (Blueprint $table) {
            $table->unique(['school_username', 'initial'], 'shifts_school_username_initial_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shifts', function (Blueprint $table) {
            $table->dropUnique('shifts_school_username_initial_unique');

            if (Schema::hasColumn('shifts', 'initial')) {
                $table->dropColumn('initial');
            }
            if (Schema::hasColumn('shifts', 'color')) {
                $table->dropColumn('color');
            }
        });
    }
};
