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
        Schema::create('leaveconfigers', function (Blueprint $table) {
            $table->id();

            $table->string('school_username'); // Foreign Key
            $table->foreign('school_username')->references('username')->on('users');

            $table->unsignedBigInteger('leavecategory_id');
            $table->foreign('leavecategory_id')->references('id')->on('leavecategories')->onDelete('cascade');

            $table->unsignedBigInteger('leavepolicy_id');
            $table->foreign('leavepolicy_id')->references('id')->on('leavepolicies')->onDelete('cascade');

            $table->integer('max_leave_day');
            $table->integer('max_leave_day_per_month');
            $table->integer('max_consecutive_leave_day');
            $table->integer('apply_leave_before_day');
            $table->integer('diffrence_day_after_apply_leave');
            $table->boolean('is_single_approval')->default(false);
            $table->boolean('is_sequential_approval')->default(false);

            $table->unique(['school_username', 'leavecategory_id', 'leavepolicy_id']);
          
         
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
        Schema::dropIfExists('leaveconfigers');
    }
};
