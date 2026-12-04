<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Volume / issue of a submission, copied from the school's
     * current_volume_id / current_issue_id when the submission is created.
     */
    public function up(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->foreignId('volume_id')->nullable()->after('articletype_id')
                ->constrained('volumes')->nullOnDelete();
            $table->foreignId('issue_id')->nullable()->after('volume_id')
                ->constrained('issues')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->dropForeign(['volume_id']);
            $table->dropForeign(['issue_id']);
            $table->dropColumn(['volume_id', 'issue_id']);
        });
    }
};
