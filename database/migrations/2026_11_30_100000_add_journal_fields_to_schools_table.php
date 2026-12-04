<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Journal settings of a school: current volume / issue, ISSN, DOI,
     * submission deadline and whether new submissions are accepted.
     */
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->foreignId('current_volume_id')->nullable()->after('attendance_time')
                ->constrained('volumes')->nullOnDelete();
            $table->foreignId('current_issue_id')->nullable()->after('current_volume_id')
                ->constrained('issues')->nullOnDelete();

            $table->string('issn', 50)->nullable()->after('current_issue_id');
            $table->string('doi')->nullable()->after('issn');
            $table->date('deadline')->nullable()->after('doi');
            $table->enum('application_status', ['Open', 'Closed'])->default('Open')->after('deadline');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropForeign(['current_volume_id']);
            $table->dropForeign(['current_issue_id']);
            $table->dropColumn([
                'current_volume_id',
                'current_issue_id',
                'issn',
                'doi',
                'deadline',
                'application_status',
            ]);
        });
    }
};
