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
        Schema::create('rosters', function (Blueprint $table) {
            $table->id();
            $table->string('school_username'); // Foreign Key
            $table->foreign('school_username')->references('username')->on('users');

            $table->date('date');

            $table->foreignId('shift_id')->nullable()->constrained('shifts')->onDelete('set null');

            $table->unsignedBigInteger('shiftgroup_id'); // Foreign Key
            $table->foreign('shiftgroup_id')->references('id')->on('shiftgroups');

            $table->boolean('is_weekend')->default(false);

            $table->unique(['date','shiftgroup_id']);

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
        Schema::dropIfExists('rosters');
    }
};
