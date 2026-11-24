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
        Schema::create('submissionquestions', function (Blueprint $table) {
            $table->id();

            $table->string('school_username'); // Foreign Key
            $table->foreign('school_username')->references('username')->on('users');

            $table->foreignId('submission_id')->constrained('submissions')->onDelete('cascade');
            $table->foreignId('submissionreviewer_id')->constrained('submissionreviewers')->onDelete('cascade');
            $table->foreignId('reviewer_author_id')->constrained('authors')->onDelete('restrict');

            $table->unsignedInteger('review_step')->default(1);

            $table->foreignId('question_id')->constrained('questions')->onDelete('restrict');

            $table->text('reviewer_comment')->nullable();
            $table->text('author_response')->nullable();
            $table->unsignedTinyInteger('rating')->nullable();

            $table->timestamps();

            // One answer per question per reviewer assignment
            $table->unique(['submissionreviewer_id', 'question_id'], 'submissionquestions_reviewer_question_unique');
            $table->index(['submission_id', 'review_step']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('submissionquestions');
    }
};
