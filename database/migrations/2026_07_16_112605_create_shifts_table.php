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
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();

            $table->string('school_username'); // Foreign Key
            $table->foreign('school_username')->references('username')->on('users');

            $table->string('shift_name');
            $table->string('color', 20);
            $table->string('initial', 5);
            $table->boolean('shift_status')->default(true);
            $table->time('start_time');
            $table->time('end_time');
            $table->time('late_after')->nullable();
            $table->time('early_leave_before')->nullable();
            $table->time('break_start')->nullable();
            $table->time('break_end')->nullable();
            $table->integer('working_minutes')->default(0);
            $table->integer('break_minuties')->default(0);
            $table->boolean('is_night_shift')->default(false);


            $table->unique(['school_username', 'shift_name']);
            $table->unique(['school_username', 'initial']);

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
        Schema::dropIfExists('shifts');
    }
};
