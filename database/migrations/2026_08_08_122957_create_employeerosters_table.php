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
        Schema::create('employeerosters', function (Blueprint $table) {
            $table->id();
            $table->string('school_username'); // Foreign Key
            $table->foreign('school_username')->references('username')->on('users');

            $table->date('date');

            $table->unsignedBigInteger('employee_id'); // Foreign Key
            $table->foreign('employee_id')->references('id')->on('employees');

            $table->unsignedBigInteger('shiftgroup_id'); // Foreign Key
            $table->foreign('shiftgroup_id')->references('id')->on('shiftgroups');

            $table->foreignId('shift_id')->nullable()->constrained('shifts')->onDelete('set null');

            $table->unsignedBigInteger('roster_id'); // Foreign Key
            $table->foreign('roster_id')->references('id')->on('rosters');

            $table->boolean('is_weekend')->default(false);

            $table->boolean('is_override')->default(false);
            $table->unsignedBigInteger('override_by')->nullable();
            $table->foreign('override_by')->references('id')->on('users')->onDelete('set null');
            $table->timestamp('overridden_at')->nullable();
            $table->text('override_reason')->nullable();

            $table->unique(['date','shiftgroup_id','employee_id']);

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
        Schema::dropIfExists('employeerosters');
    }
};
