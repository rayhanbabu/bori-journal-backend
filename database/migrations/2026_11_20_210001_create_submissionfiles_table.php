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
        Schema::create('submissionfiles', function (Blueprint $table) {
            $table->id();

            $table->string('school_username'); // Foreign Key
            $table->foreign('school_username')->references('username')->on('users');

            $table->foreignId('submission_id')->constrained('submissions')->onDelete('cascade');

            $table->enum('file_category', [
                'Cover',
                'Manuscript',
                'AnyManuscript',
                'Manuscript1',
                'AnyManuscript1',
                'Manuscript2',
                'AnyManuscript2',
                'Supplementary',
            ]);

            // Stored file name (the uploaded file)
            $table->string('file_name');

            // File title
            $table->string('file_title')->nullable();

            // Files are uploaded by authors (author JWT login)
            $table->foreignId('created_by')->nullable()->constrained('authors')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('authors')->nullOnDelete();

            $table->timestamps();

            $table->index(['submission_id', 'file_category']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('submissionfiles');
    }
};
