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
        Schema::create('contactuses', function (Blueprint $table) {
             $table->id();        
             $table->string('school_username'); // Foreign Key
             $table->foreign('school_username')->references('username')->on('users');

             $table->string('name');
             $table->string('phone')->nullable();
             $table->string('email')->nullable();
             $table->string('subject')->nullable();
             $table->text('message')->nullable();
             $table->text('comment')->nullable();
             $table->text('text1')->nullable();
             $table->text('text2')->nullable();
             $table->text('text3')->nullable();
             $table->text('text4')->nullable();

             $table->boolean('status')->default(true);
             $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contactuses');
    }
};
