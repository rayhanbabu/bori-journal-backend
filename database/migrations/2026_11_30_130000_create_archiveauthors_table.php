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
        Schema::create('archiveauthors', function (Blueprint $table) {
            $table->id();

            $table->string('school_username'); // Foreign Key
            $table->foreign('school_username')->references('username')->on('users');

            $table->foreignId('submission_id')->constrained('submissions')->onDelete('cascade');

            // Author order in the published article (1 = first author)
            $table->unsignedInteger('serial')->default(1);

            $table->string('name');

            // Linked author account, when the author is a registered author
            $table->foreignId('author_id')->nullable()->constrained('authors')->nullOnDelete();

            $table->string('email');
            $table->string('institution');

            $table->foreignId('contribution_id')->nullable()->constrained('contributions')->nullOnDelete();

            $table->timestamps();

            // Same person only once per submission
            $table->unique(['submission_id', 'email']);
            $table->index(['submission_id', 'serial']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('archiveauthors');
    }
};
