<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->string('group')->index();
            $table->json('value')->nullable();
            $table->timestamps();
        });

        // Convert hard-coded enums to strings so master data lists are configurable.
        Schema::table('site_requests', function (Blueprint $table): void {
            $table->string('category', 100)->nullable()->change();
            $table->string('priority', 50)->nullable()->change();
        });

        Schema::table('projects', function (Blueprint $table): void {
            $table->string('department', 100)->nullable()->change();
            $table->string('status', 50)->nullable()->change();
        });

        Schema::table('sites', function (Blueprint $table): void {
            $table->string('status', 50)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('sites', function (Blueprint $table): void {
            $table->enum('status', ['planned', 'active', 'on-hold', 'completed', 'cancelled'])->change();
        });

        Schema::table('projects', function (Blueprint $table): void {
            $table->enum('department', ['government', 'semi-government', 'private'])->change();
            $table->enum('status', ['planned', 'active', 'on-hold', 'completed', 'cancelled'])->change();
        });

        Schema::table('site_requests', function (Blueprint $table): void {
            $table->enum('category', ['Equipment', 'Technical RFI', 'Safety', 'Manpower'])->change();
            $table->enum('priority', ['low', 'medium', 'high', 'urgent'])->change();
        });

        Schema::dropIfExists('settings');
    }
};
