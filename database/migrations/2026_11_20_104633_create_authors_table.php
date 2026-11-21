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
        Schema::create('authors', function (Blueprint $table) {
            $table->id();

            $table->string('school_username'); // Foreign Key
            $table->foreign('school_username')->references('username')->on('users');

            $table->string('title')->nullable();
            $table->string('name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('password');
            $table->string('country')->nullable();
            $table->boolean('status')->default(true);
            $table->boolean('email_verify_status')->default(false);
            $table->enum('reviewer_access', ['Yes', 'No'])->default('No');

            $table->string('last_login_at')->nullable();
            $table->string('last_login_ip')->nullable();
            $table->string('last_login_device')->nullable();
            $table->string('last_login_location')->nullable();
            $table->boolean('is_online')->nullable();
            $table->string('profile_picture')->nullable();

            $table->timestamps();

            // email and phone unique per school
            $table->unique(['school_username', 'email']);
            $table->unique(['school_username', 'phone']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('authors');
    }
};
