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
        if (!Schema::hasTable('subjects')) {
            return;
        }

        $columns = [
            'combined_pass_number1',
            'combined_pass_number2',
            'combined_pass_number3',
            'combined_pass_number4',
            'combined_pass_number5',
        ];

        foreach ($columns as $column) {
            if (!Schema::hasColumn('subjects', $column)) {
                Schema::table('subjects', function (Blueprint $table) use ($column) {
                    $table->json($column)->nullable();
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('subjects')) {
            return;
        }

        $columns = [
            'combined_pass_number1',
            'combined_pass_number2',
            'combined_pass_number3',
            'combined_pass_number4',
            'combined_pass_number5',
        ];

        foreach ($columns as $column) {
            if (Schema::hasColumn('subjects', $column)) {
                Schema::table('subjects', function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
