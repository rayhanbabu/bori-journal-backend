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
        Schema::create('coursecontents', function (Blueprint $table) {
            $table->id();
             $table->string('school_username'); // Foreign Key
             $table->foreign('school_username')->references('username')->on('users');

             $table->unsignedBigInteger('course_id'); // Foreign Key
             $table->foreign('course_id')->references('id')->on('courses');

             $table->string('coursecontent_name');
             $table->boolean('coursecontent_status')->default(true);

             $table->integer('serial')->nullable();

             $table->enum('content_type', ['video','pdf']);
             $table->text('link')->nullable();
             $table->string('image')->nullable();
           

             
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
        Schema::dropIfExists('coursecontents');
    }
};
