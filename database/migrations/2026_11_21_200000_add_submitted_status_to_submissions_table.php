<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Add "Submitted" (author finished the submission) to submission_status.
     * MySQL ENUM change done with raw SQL (no doctrine/dbal needed).
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE submissions MODIFY submission_status
            ENUM('Draft', 'Submitted', 'Review', 'Rejected', 'Primary_Rejected', 'Accepted')
            NOT NULL DEFAULT 'Draft'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Rows using the removed value go back to Draft first
        DB::table('submissions')->where('submission_status', 'Submitted')->update(['submission_status' => 'Draft']);

        DB::statement("ALTER TABLE submissions MODIFY submission_status
            ENUM('Draft', 'Review', 'Rejected', 'Primary_Rejected', 'Accepted')
            NOT NULL DEFAULT 'Draft'");
    }
};
