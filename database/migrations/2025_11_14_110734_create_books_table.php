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
        Schema::create('books', function (Blueprint $table) {
              $table->id();
         
                $table->string('school_username');
                $table->foreign('school_username')
                    ->references('username')
                    ->on('users')
                    ->onDelete('cascade'); 

               
                $table->string('book_name');

                $table->unsignedBigInteger('book_number'); 

                $table->string('image')->nullable();

              
                $table->unique(['school_username', 'book_number']);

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
        Schema::dropIfExists('books');
    }
};
