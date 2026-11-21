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
        Schema::create('submissions', function (Blueprint $table) {
            $table->id();

            $table->string('school_username'); // Foreign Key
            $table->foreign('school_username')->references('username')->on('users');

            $table->foreignId('author_id')->constrained('authors')->onDelete('cascade');
            $table->foreignId('articletype_id')->constrained('articletypes')->onDelete('restrict');

            $table->string('title')->nullable();
            $table->text('abstract')->nullable();
            $table->text('keywords')->nullable();

            $table->enum('submission_status', ['Draft', 'Review', 'Rejected', 'Primary_Rejected', 'Accepted'])->default('Draft');

            $table->timestamps();

            $table->index(['school_username', 'author_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('submissions');
    }
};
