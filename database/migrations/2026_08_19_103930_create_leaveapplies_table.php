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
        Schema::create('leaveapplies', function (Blueprint $table) {
            $table->id(); 

            $table->string('school_username'); // Foreign Key
            $table->foreign('school_username')->references('username')->on('users');

            $table->integer('leave_year');

            $table->unsignedBigInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');

            $table->unsignedBigInteger('employee_id');
            $table->foreign('employee_id')->references('id')->on('employees')->onDelete('cascade');

            $table->unsignedBigInteger('leavecategory_id');
            $table->foreign('leavecategory_id')->references('id')->on('leavecategories')->onDelete('cascade');

            $table->unsignedBigInteger('leavepolicy_id');
            $table->foreign('leavepolicy_id')->references('id')->on('leavepolicies')->onDelete('cascade');

            $table->date('from_date');
            $table->date('to_date');
            $table->text('reason');
            $table->string('file')->nullable();

            $table->enum('apply_status', ['Pending', 'Approved', 'Rejected']);
          
            $table->enum('apply_type', ['Full', 'Half']);
            $table->enum('half_type', ['First', 'Second'])->nullable();
            $table->double('day')->default(0);

            $table->enum('first_approved_status', ['Pending', 'Approved', 'Rejected'])->default('Pending');
            $table->datetime('first_approved_at')->nullable();
            $table->string('first_approved_by')->nullable();
            $table->enum('second_approved_status', ['Pending', 'Approved', 'Rejected'])->default('Pending');
            $table->datetime('second_approved_at')->nullable();
            $table->string('second_approved_by')->nullable();

           
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leaveapplies');
    }
};
