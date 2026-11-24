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
        Schema::create('submissionreviewers', function (Blueprint $table) {
            $table->id();

            $table->string('school_username'); // Foreign Key
            $table->foreign('school_username')->references('username')->on('users');

            $table->foreignId('submission_id')->constrained('submissions')->onDelete('cascade');

            // The reviewer is an author account (with reviewer access)
            $table->foreignId('reviewer_author_id')->constrained('authors')->onDelete('restrict');

            $table->unsignedInteger('review_step')->default(1);

            // Reviewer
            $table->enum('review_status', ['Pending', 'Completed'])->default('Pending');
            $table->timestamp('review_at')->nullable();

            // Editor, first decision
            $table->enum('editor_status1', ['Pending', 'ForwardToAuthor'])->default('Pending');
            $table->timestamp('editor_status1_at')->nullable();

            // Author response
            $table->enum('author_status', ['Pending', 'Completed'])->default('Pending');
            $table->timestamp('author_status_at')->nullable();

            // Editor, second decision
            $table->enum('editor_status2', ['Pending', 'ForwardNextStep', 'Finish'])->default('Pending');
            $table->timestamp('editor_status2_at')->nullable();

            $table->timestamps();

            // A reviewer only once per submission per step
            $table->unique(['submission_id', 'review_step', 'reviewer_author_id'], 'submissionreviewers_step_reviewer_unique');
            $table->index(['reviewer_author_id', 'review_status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('submissionreviewers');
    }
};
