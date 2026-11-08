<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pagecategories', function (Blueprint $table) {
            $table->integer('serial')->nullable()->after('parent_id');
            $table->date('date')->nullable()->after('serial');
            $table->text('text')->nullable()->after('date');
        });
    }

    public function down(): void
    {
        Schema::table('pagecategories', function (Blueprint $table) {
            $table->dropColumn(['serial', 'date', 'text']);
        });
    }
};
