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
        Schema::create('submissionauthors', function (Blueprint $table) {
            $table->id();

            $table->string('school_username'); // Foreign Key
            $table->foreign('school_username')->references('username')->on('users');

            $table->foreignId('submission_id')->constrained('submissions')->onDelete('cascade');

            // Linked author account, when the co-author is a registered author
            $table->foreignId('author_id')->nullable()->constrained('authors')->nullOnDelete();

            $table->string('name');
            $table->string('email');
            $table->string('institution');

            $table->foreignId('contribution_id')->constrained('contributions')->onDelete('restrict');

            $table->timestamps();

            // Same person only once per submission
            $table->unique(['submission_id', 'email']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('submissionauthors');
    }
};
