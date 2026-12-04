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
        Schema::create('archives', function (Blueprint $table) {
            $table->id();

            $table->string('school_username'); // Foreign Key
            $table->foreign('school_username')->references('username')->on('users');

            // Published from this submission (empty for an article added directly to the archive)
            $table->foreignId('submission_id')->nullable()->constrained('submissions')->nullOnDelete();

            // Author of the published article
            $table->foreignId('archiveauthor_id')->nullable()->constrained('authors')->nullOnDelete();

            $table->foreignId('volume_id')->nullable()->constrained('volumes')->nullOnDelete();
            $table->foreignId('issue_id')->nullable()->constrained('issues')->nullOnDelete();

            $table->string('title');
            $table->text('abstract')->nullable();
            $table->text('keywords')->nullable();

            // Stored file name of the published article
            $table->string('submission_file')->nullable();

            // e.g. "12-20"
            $table->string('page_number', 50)->nullable();
            $table->date('publish_date')->nullable();
            $table->enum('publish_status', ['Unpublished', 'Published'])->default('Unpublished');

            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');

            $table->timestamps();

            // A submission is published only once
            $table->unique('submission_id');
            $table->index(['school_username', 'volume_id', 'issue_id']);
            $table->index(['school_username', 'publish_status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('archives');
    }
};
