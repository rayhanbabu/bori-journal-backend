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
        Schema::create('alumnis', function (Blueprint $table) {
             $table->id();
             $table->string('school_username'); // Foreign Key
             $table->foreign('school_username')->references('username')->on('users');

             $table->unsignedBigInteger('user_id'); // Foreign Key
             $table->foreign('user_id')->references('id')->on('users');

             $table->unsignedBigInteger('batch_id'); // Foreign Key
             $table->foreign('batch_id')->references('id')->on('batches');

             $table->text('current_address')->nullable();
             $table->text('permanent_address')->nullable();

             $table->string('organization')->nullable();
             $table->string('designation')->nullable();

            $table->integer('serial')->nullable();

            $table->text('about_us')->nullable();

             $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alumnis');
    }
};
