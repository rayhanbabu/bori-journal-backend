<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('waivers', 'waiver_approved_status')) {
            Schema::table('waivers', function (Blueprint $table) {
                $table->dropColumn('waiver_approved_status');
            });
        }
    }

    public function down(): void
    {
        Schema::table('waivers', function (Blueprint $table) {
            $table->boolean('waiver_approved_status')->default(false)->after('waiver_desc');
        });
    }
};
