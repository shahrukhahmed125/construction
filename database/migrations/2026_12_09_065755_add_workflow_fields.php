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
        Schema::table('daily_logs', function (Blueprint $table) {
            $table->enum('status', ['draft', 'submitted', 'verified', 'returned'])->default('submitted')->after('supervisor_name');
            $table->foreignId('verified_by_user_id')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable()->after('verified_by_user_id');
            $table->text('review_remarks')->nullable()->after('verified_at');
        });

        Schema::table('sites', function (Blueprint $table) {
            $table->foreignId('supervisor_id')->nullable()->after('manager_id')->constrained('users')->nullOnDelete();
            $table->date('start_date')->nullable()->after('supervisor_id');
            $table->text('description')->nullable()->after('status');
        });

        Schema::table('phase_timelines', function (Blueprint $table) {
            $table->foreignId('site_stage_id')->nullable()->after('site_id')->constrained('site_stages')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('phase_timelines', function (Blueprint $table) {
            $table->dropConstrainedForeignId('site_stage_id');
        });

        Schema::table('sites', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supervisor_id');
            $table->dropColumn(['start_date', 'description']);
        });

        Schema::table('daily_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_by_user_id');
            $table->dropColumn(['status', 'verified_at', 'review_remarks']);
        });
    }
};
