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
        Schema::create('studentattendances', function (Blueprint $table) {
            $table->id();

            $table->string('school_username'); // Foreign Key
            $table->foreign('school_username')->references('username')->on('users');

            $table->unsignedBigInteger('user_id'); // Foreign Key
            $table->foreign('user_id')->references('id')->on('users');

            $table->unsignedBigInteger('employee_id')->nullable();
            $table->foreign('employee_id')->references('id')->on('employees')->onDelete('set null');

            $table->unsignedBigInteger('enroll_id'); // Foreign Key
            $table->foreign('enroll_id')->references('id')->on('enrolls');

            $table->date('attendance_date');

            $table->unsignedBigInteger('shift_id'); // Foreign Key
            $table->foreign('shift_id')->references('id')->on('shifts');

            $table->unsignedBigInteger('shiftgroup_id')->nullable(); 
            $table->foreign('shiftgroup_id')->references('id')->on('shiftgroups')->onDelete('set null');

            $table->time('shift_start_time')->nullable();
            $table->time('shift_end_time')->nullable();

            $table->time('first_in')->nullable();
            $table->time('last_out')->nullable();
            $table->integer('working_minutes')->default(0);
            $table->integer('break_minutes')->default(0);
            $table->integer('late_minutes')->default(0);
            $table->integer('early_exit_minutes')->default(0);
            $table->integer('overtime_minutes')->default(0);
            $table->integer('total_punch')->default(0);

            $table->enum('status', [
                'Present',
                'Absent',
                'Leave',
                'Holiday',
                'Weekend',
            ]);

            $table->string('remarks')->nullable();

            $table->unique(['school_username', 'user_id', 'attendance_date']);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('studentattendances');
    }
};
