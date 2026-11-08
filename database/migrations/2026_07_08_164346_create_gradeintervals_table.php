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
        Schema::create('gradeintervals', function (Blueprint $table) {
            $table->id();

            $table->string('school_username'); // Foreign Key
            $table->foreign('school_username')->references('username')->on('users');


           $table->decimal('start', 8, 2); // Amount of the markinfo
           $table->decimal('end', 8, 2); // Amount of the markinfo
           $table->decimal('gpa', 8, 2); // Amount of the markinfo
           $table->string('grade'); // Description of the markinfo
           $table->decimal('gparange', 8, 2); // Amount of the markinfo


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
        Schema::dropIfExists('gradeintervals');
    }
};
