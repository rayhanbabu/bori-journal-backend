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

            // Author of this published article
            $table->foreignId('archive_id')->constrained('archives')->onDelete('cascade');

            // Author order in the published article (1 = first author)
            $table->unsignedInteger('serial')->default(1);

            $table->string('name');

            // Linked author account, when the author is a registered author
            $table->unsignedInteger('author_id')->nullable();

            $table->string('email');
            $table->string('institution');

            $table->foreignId('contribution_id')->nullable()->constrained('contributions')->nullOnDelete();

            $table->timestamps();

            // Same person only once per archive
            $table->unique(['archive_id', 'email']);
            $table->index(['archive_id', 'serial']);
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
