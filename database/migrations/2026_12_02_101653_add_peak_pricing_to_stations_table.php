<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stations', function (Blueprint $table) {
            $table->decimal('price_per_hour', 8, 2)->default(100)->after('access_type');
            $table->time('peak_start')->nullable()->after('price_per_hour');
            $table->time('peak_end')->nullable()->after('peak_start');
            $table->decimal('peak_multiplier', 4, 2)->default(1.00)->after('peak_end');
            // Example: 1.50 = 50% more expensive during peak
        });
    }

    public function down(): void
    {
        Schema::table('stations', function (Blueprint $table) {
            $table->dropColumn(['peak_start', 'peak_end', 'peak_multiplier']);
            // Do not drop price_per_hour if it already existed
        });
    }
};