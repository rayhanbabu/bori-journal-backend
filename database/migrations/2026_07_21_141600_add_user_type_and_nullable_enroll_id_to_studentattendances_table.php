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
        if (!Schema::hasColumn('studentattendances', 'user_type')) {
            Schema::table('studentattendances', function (Blueprint $table) {
                $table->enum('user_type', ['Student', 'Employee'])->default('Student')->after('shift_id');
            });
        }

        Schema::table('studentattendances', function (Blueprint $table) {
            $table->dropForeign(['enroll_id']);
        });

        Schema::table('studentattendances', function (Blueprint $table) {
            $table->unsignedBigInteger('enroll_id')->nullable()->change();
            $table->foreign('enroll_id')->references('id')->on('enrolls');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('studentattendances', function (Blueprint $table) {
            $table->dropForeign(['enroll_id']);
        });

        Schema::table('studentattendances', function (Blueprint $table) {
            $table->unsignedBigInteger('enroll_id')->nullable(false)->change();
            $table->foreign('enroll_id')->references('id')->on('enrolls');
        });

        if (Schema::hasColumn('studentattendances', 'user_type')) {
            Schema::table('studentattendances', function (Blueprint $table) {
                $table->dropColumn('user_type');
            });
        }
    }
};
