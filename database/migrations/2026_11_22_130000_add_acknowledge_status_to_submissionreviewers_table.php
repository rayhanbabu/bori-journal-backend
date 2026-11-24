<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Add "Acknowledge" (reviewer started the review, questions created) to review_status.
     * MySQL ENUM change done with raw SQL (no doctrine/dbal needed).
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE submissionreviewers MODIFY review_status
            ENUM('Pending', 'Acknowledge', 'Completed')
            NOT NULL DEFAULT 'Pending'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Rows using the removed value go back to Pending first
        DB::table('submissionreviewers')->where('review_status', 'Acknowledge')->update(['review_status' => 'Pending']);

        DB::statement("ALTER TABLE submissionreviewers MODIFY review_status
            ENUM('Pending', 'Completed')
            NOT NULL DEFAULT 'Pending'");
    }
};
