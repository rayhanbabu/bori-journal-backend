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
        Schema::table('studentattendances', function (Blueprint $table) {
            $table->boolean('final_submit_status')->default(false)->after('remarks');
            $table->foreignId('final_submited_by')->nullable()->after('final_submit_status')->constrained('users')->nullOnDelete();
            $table->timestamp('final_submited_at')->nullable()->after('final_submited_by');
            $table->unsignedTinyInteger('sms_status')->default(0)->after('final_submited_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('studentattendances', function (Blueprint $table) {
            $table->dropConstrainedForeignId('final_submited_by');
            $table->dropColumn(['final_submit_status', 'final_submited_at', 'sms_status']);
        });
    }
};
