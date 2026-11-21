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
        Schema::create('reviewers', function (Blueprint $table) {
            $table->id();

             $table->string('school_username'); // Foreign Key
             $table->foreign('school_username')->references('username')->on('users');

            $table->foreignId('author_id')->constrained('authors')->onDelete('cascade');
            $table->foreignId('articletype_id')->constrained('articletypes')->onDelete('restrict');

            $table->boolean('verify_status')->default(false);

            // Mobile banking
            $table->string('bikash_number')->nullable();
            $table->string('nagad_number')->nullable();
            $table->string('rocket_number')->nullable();

            // Bank account
            $table->string('bank_name')->nullable();
            $table->string('account_name')->nullable();
            $table->string('account_no')->nullable();
            $table->string('branch_name')->nullable();
            $table->string('routing_number')->nullable();

            $table->timestamps();

            // One reviewer record per author
            $table->unique('author_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reviewers');
    }
};
