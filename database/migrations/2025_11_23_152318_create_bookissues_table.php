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
        Schema::create('bookissues', function (Blueprint $table) {
            $table->id();
            $table->string('school_username'); // Foreign Key
            $table->foreign('school_username')->references('username')->on('users');

            $table->unsignedBigInteger('user_id'); // Foreign Key
            $table->foreign('user_id')->references('id')->on('users');

            $table->foreignId('student_id')->nullable()->constrained('students')->onDelete('set null');
            $table->foreignId('employee_id')->nullable()->constrained('employees')->onDelete('set null');

            $table->unsignedBigInteger('booklist_id'); // Foreign Key
            $table->foreign('booklist_id')->references('id')->on('booklists');

            $table->date('issue_date');
            $table->date('provide_date');
          
            $table->enum('issue_status', ['Issued','Returned','LetReturn'])->default('Issued');

            $table->dateTime('return_at')->nullable();
            $table->date('return_date')->nullable();
            $table->integer('late_days')->nullable();
            $table->integer('late_fee')->nullable();
            $table->string('comment')->nullable();
            $table->foreignId('return_by')->nullable()->constrained('users')->onDelete('set null');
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
        Schema::dropIfExists('bookissues');
    }
};
