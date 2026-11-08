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
        Schema::create('combinedmarks', function (Blueprint $table) {
            $table->id();

            $table->string('school_username'); // Foreign Key
            $table->foreign('school_username')->references('username')->on('users');

            $table->unsignedBigInteger('enroll_id'); // Foreign Key
            $table->foreign('enroll_id')->references('id')->on('enrolls');

        
            $table->foreignId('subject_id')->constrained('subjects')->onDelete('cascade');

            $table->unique(['school_username', 'enroll_id', 'subject_id']);

            $table->double('level1_mark', 8, 2)->default(0);  // Amount of the markinfo
            $table->double('level2_mark', 8, 2)->default(0);  // Amount of the markinfo
            $table->double('level3_mark', 8, 2)->default(0); // Amount of the markinfo
            $table->double('level4_mark', 8, 2)->default(0);  // Amount of the markinfo
            $table->double('level5_mark', 8, 2)->default(0);  // Amount of the markinfo
            $table->double('sub_total', 8, 2)->default(0); // Amount of the markinfo
            $table->double('total', 8, 2)->default(0);
            $table->double('highest_mark', 8, 2)->default(0); // Amount of the markinfo
            $table->double('gpa', 8, 2)->default(0); // Amount of the markinfo
            $table->double('additional_gpa', 8, 2)->default(0); // Amount of the markinfo
            $table->string('grade')->nullable();  // Description of the markinfo

          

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
        Schema::dropIfExists('combinedmarks');
    }
};
