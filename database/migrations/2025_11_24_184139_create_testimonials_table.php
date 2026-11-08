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
        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('school_username'); // Foreign Key
            $table->foreign('school_username')->references('username')->on('users');

            $table->string('name');
            $table->string('father_name');
            $table->string('mother_name');
            $table->string('address');
            $table->date('date_of_birth');
            $table->string('group_name');
            $table->string('session_name');
            $table->integer('year');

            $table->string('board_name');
            $table->string('registration');
            $table->string('roll');
            $table->string('gpa');
            $table->string('grade');

            $table->boolean('status')->default(true);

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
        Schema::dropIfExists('testimonials');
    }
};
