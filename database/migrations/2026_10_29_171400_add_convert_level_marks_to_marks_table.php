<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('marks', function (Blueprint $table) {
            $table->double('convert_level1_mark', 8, 2)->default(0)->after('level5_mark');
            $table->double('convert_level2_mark', 8, 2)->default(0)->after('convert_level1_mark');
            $table->double('convert_level3_mark', 8, 2)->default(0)->after('convert_level2_mark');
            $table->double('convert_level4_mark', 8, 2)->default(0)->after('convert_level3_mark');
            $table->double('convert_level5_mark', 8, 2)->default(0)->after('convert_level4_mark');
        });
    }

    public function down(): void
    {
        Schema::table('marks', function (Blueprint $table) {
            $table->dropColumn([
                'convert_level1_mark',
                'convert_level2_mark',
                'convert_level3_mark',
                'convert_level4_mark',
                'convert_level5_mark',
            ]);
        });
    }
};
