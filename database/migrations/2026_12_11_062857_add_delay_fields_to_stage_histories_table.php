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
        Schema::table('stage_histories', function (Blueprint $table) {
            $table->unsignedSmallInteger('delay_days')->nullable()->after('remarks');
            $table->boolean('is_delay_alert')->default(false)->after('delay_days');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stage_histories', function (Blueprint $table) {
            $table->dropColumn(['delay_days', 'is_delay_alert']);
        });
    }
};
