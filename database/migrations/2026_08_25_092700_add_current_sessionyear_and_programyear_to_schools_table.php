<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            if (!Schema::hasColumn('schools', 'current_sessionyear_id')) {
                $table->unsignedBigInteger('current_sessionyear_id')->nullable()->after('counter4');
                $table->foreign('current_sessionyear_id')->references('id')->on('sessionyears')->onDelete('set null');
            }

            if (!Schema::hasColumn('schools', 'current_programyear_id')) {
                $table->unsignedBigInteger('current_programyear_id')->nullable()->after('current_sessionyear_id');
                $table->foreign('current_programyear_id')->references('id')->on('programyears')->onDelete('set null');
            }
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            if (Schema::hasColumn('schools', 'current_programyear_id')) {
                $table->dropForeign(['current_programyear_id']);
                $table->dropColumn('current_programyear_id');
            }

            if (Schema::hasColumn('schools', 'current_sessionyear_id')) {
                $table->dropForeign(['current_sessionyear_id']);
                $table->dropColumn('current_sessionyear_id');
            }
        });
    }
};
