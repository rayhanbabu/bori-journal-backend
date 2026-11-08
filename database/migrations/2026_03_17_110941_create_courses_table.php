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
        Schema::create('courses', function (Blueprint $table) {
             $table->id();
             $table->string('school_username'); // Foreign Key
             $table->foreign('school_username')->references('username')->on('users');

             $table->unsignedBigInteger('coursecategory_id'); // Foreign Key
             $table->foreign('coursecategory_id')->references('id')->on('coursecategories');


             $table->string('course_name');
             $table->boolean('course_status')->default(true);

             $table->integer('amount')->nullable();
             $table->text('description')->nullable();
             $table->text('short_link')->nullable();
             $table->string('image')->nullable();
           

              $table->foreignId('instructor_id')->nullable()->constrained('users')->onDelete('set null');
              $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
              $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');
              $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};
