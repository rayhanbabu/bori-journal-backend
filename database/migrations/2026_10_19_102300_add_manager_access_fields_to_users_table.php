<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'invoice_access')) {
                $table->enum('invoice_access', ['Yes', 'No'])->default('No')->after('school_setting_access');
            }
            if (!Schema::hasColumn('users', 'agent_access')) {
                $table->enum('agent_access', ['Yes', 'No'])->default('No')->after('invoice_access');
            }
            if (!Schema::hasColumn('users', 'sms_access')) {
                $table->enum('sms_access', ['Yes', 'No'])->default('No')->after('agent_access');
            }
            if (!Schema::hasColumn('users', 'web_access')) {
                $table->enum('web_access', ['Yes', 'No'])->default('No')->after('sms_access');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (['invoice_access', 'agent_access', 'sms_access', 'web_access'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
