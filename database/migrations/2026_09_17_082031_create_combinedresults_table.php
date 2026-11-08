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
        Schema::create('combinedresults', function (Blueprint $table) {
            $table->id();

            $table->string('school_username'); // Foreign Key
            $table->foreign('school_username')->references('username')->on('users');

            $table->unsignedBigInteger('enroll_id'); // Foreign Key
            $table->foreign('enroll_id')->references('id')->on('enrolls');

            $table->unique(['school_username', 'enroll_id']);

           $table->integer('total_subject')->default(0);
           $table->integer('gpa_calculation_subject')->default(0);
           $table->integer('total_subject_pass')->default(0);  // Amount of the markinfo
          
           $table->integer('result_status')->default(0);
           $table->double('total_mark', 8, 2)->default(0);


           $table->double('combined_total_mark', 8, 2)->default(0);
           $table->double('calculation_total_mark', 8, 2)->default(0);
           $table->double('gpa_total_without_additional', 8, 2)->default(0);
           $table->double('gpa_additional_subject', 8, 2)->default(0);
           $table->double('gpa_additional', 8, 2)->default(0);
           $table->double('calculation_total_gpa', 8, 2)->default(0);
           $table->double('calculation_gpa', 8, 2)->default(0);

           $table->double('gpa', 8, 2)->default(0);
           $table->string('grade')->nullable();


           $table->integer('total_class')->default(0);
           $table->integer('present_class')->default(0);
           $table->integer('absent_class')->default(0);
           $table->integer('percent_class')->default(0);
           $table->integer('merit_position')->default(0);
           $table->integer('class_merit_position')->default(0);
       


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
        Schema::dropIfExists('combinedresults');
    }
};
