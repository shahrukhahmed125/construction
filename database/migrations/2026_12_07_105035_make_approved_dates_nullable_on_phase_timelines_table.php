<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('phase_timelines', function (Blueprint $table) {
            $table->date('approved_start_date')->nullable()->change();
            $table->date('approved_end_date')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('phase_timelines', function (Blueprint $table) {
            $table->date('approved_start_date')->nullable(false)->change();
            $table->date('approved_end_date')->nullable(false)->change();
        });
    }
};
