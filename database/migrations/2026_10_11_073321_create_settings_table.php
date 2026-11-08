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
        Schema::create('settings', function (Blueprint $table) {
            $table->id();

            $table->string('school_username'); // Foreign Key
            $table->foreign('school_username')->references('username')->on('users');

            $table->unique(['school_username'], 'unique_school_username');


            // Marksheet Settings
            $table->string('section_merit_label')->nullable();
            $table->string('class_merit_label')->nullable();
            $table->string('designation1')->nullable();
            $table->string('designation2')->nullable();

            $table->enum('marksheet_signature_show',['Yes','No'])->default('No');
            $table->enum('marksheet_attendance_show',['Yes','No'])->default('No');
            $table->enum('marksheet_guardian_show',['Yes','No'])->default('No');
            $table->enum('section_merit_status',['Yes','No'])->default('No');
            $table->enum('class_merit_status',['Yes','No'])->default('No');



            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
