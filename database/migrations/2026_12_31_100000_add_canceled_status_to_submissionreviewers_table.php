<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Add "Canceled" (reviewer declined the review) to review_status.
     * MySQL ENUM change done with raw SQL (no doctrine/dbal needed).
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE submissionreviewers MODIFY review_status
            ENUM('Pending', 'Acknowledge', 'Completed', 'Canceled')
            NOT NULL DEFAULT 'Pending'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Rows using the removed value go back to Pending first
        DB::table('submissionreviewers')->where('review_status', 'Canceled')->update(['review_status' => 'Pending']);

        DB::statement("ALTER TABLE submissionreviewers MODIFY review_status
            ENUM('Pending', 'Acknowledge', 'Completed')
            NOT NULL DEFAULT 'Pending'");
    }
};
