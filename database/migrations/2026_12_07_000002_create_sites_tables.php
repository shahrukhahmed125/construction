<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('location')->nullable();
            $table->string('city')->nullable();
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('budget', 15, 2)->default(0);
            $table->unsignedTinyInteger('progress')->default(0);
            $table->enum('status', ['planned', 'active', 'on-hold', 'completed', 'cancelled'])->default('active');
            $table->timestamps();
        });

        Schema::create('site_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('stage');
            $table->string('label');
            $table->unsignedTinyInteger('stage_order')->default(0);
            $table->enum('status', ['not_started', 'in_progress', 'under_review', 'approved', 'completed', 'on_hold'])->default('not_started');
            $table->unsignedTinyInteger('progress')->default(0);
            $table->date('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['site_id', 'stage']);
        });

        Schema::create('stage_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->foreignId('site_stage_id')->nullable()->constrained('site_stages')->nullOnDelete();
            $table->string('stage_label');
            $table->string('from_status');
            $table->string('to_status');
            $table->unsignedTinyInteger('from_progress')->default(0);
            $table->unsignedTinyInteger('to_progress')->default(0);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('actor')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stage_histories');
        Schema::dropIfExists('site_stages');
        Schema::dropIfExists('sites');
    }
};
