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
        Schema::create('booklists', function (Blueprint $table) {
            $table->id();

            $table->string('school_username'); // Foreign Key
            $table->foreign('school_username')->references('username')->on('users');

            $table->unsignedBigInteger('book_id'); // Foreign Key
            $table->foreign('book_id')->references('id')->on('books');

            $table->unsignedBigInteger('publisher_id'); // Foreign Key
            $table->foreign('publisher_id')->references('id')->on('publishers');

            $table->unsignedBigInteger('bookcategory_id'); // Foreign Key
            $table->foreign('bookcategory_id')->references('id')->on('bookcategories');

            $table->unsignedBigInteger('bookshelf_id'); // Foreign Key
            $table->foreign('bookshelf_id')->references('id')->on('bookshelves');


            $table->unsignedBigInteger('book_number'); 
            $table->string('book_code');
            $table->unique(['school_username', 'book_code']);
            $table->enum('status', ['Unavailable', 'Available', 'Issued','Damaged', 'Reserved'])->default('Available'); 
               
            $table->string('purchase_year')->nullable();
            $table->string('publisher_place')->nullable();
            $table->string('edition')->nullable();
            $table->integer('total_page')->nullable();
            $table->string('volume')->nullable();
            $table->string('isbn_no')->nullable();
            $table->string('source')->nullable();
            $table->integer('price')->nullable();
            $table->enum('cover', ['Hardcover', 'Paperback',])->nullable();
            $table->text('book_description')->nullable();
            $table->date('purchase_date')->nullable();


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
        Schema::dropIfExists('booklists');
    }
};
