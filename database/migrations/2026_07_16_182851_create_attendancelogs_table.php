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
        Schema::create('attendancelogs', function (Blueprint $table) {
            $table->id();

            $table->string('school_username'); // Foreign Key
            $table->foreign('school_username')->references('username')->on('users');

            $table->unsignedBigInteger('device_id'); // Foreign Key
            $table->foreign('device_id')->references('id')->on('devices');

            $table->unsignedBigInteger('user_id'); // Foreign Key
            $table->foreign('user_id')->references('id')->on('users');

            $table->unsignedBigInteger('record_id');
            $table->dateTime('punch_time');
            $table->smallInteger('verify_state')->nullable();
            $table->smallInteger('event_type')->nullable();
            $table->text('raw_data')->nullable();

            $table->unique(['device_id', 'record_id']);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendancelogs');
    }
};
