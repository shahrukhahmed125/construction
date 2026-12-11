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
        Schema::table('site_stages', function (Blueprint $table) {
            $table->unsignedSmallInteger('planned_duration_days')->nullable()->after('completed_at');
            $table->date('started_at')->nullable()->after('planned_duration_days');
            $table->date('planned_end_date')->nullable()->after('started_at');
            $table->text('delay_reason')->nullable()->after('planned_end_date');
            $table->timestamp('delay_acknowledged_at')->nullable()->after('delay_reason');
            $table->index(['site_id', 'status', 'started_at'], 'site_stages_delay_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('site_stages', function (Blueprint $table) {
            $table->dropIndex('site_stages_delay_index');
            $table->dropColumn(['planned_duration_days', 'started_at', 'planned_end_date', 'delay_reason', 'delay_acknowledged_at']);
        });
    }
};
