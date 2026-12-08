<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('client');
            $table->enum('department', ['government', 'semi-government', 'private'])->default('private');
            $table->string('city')->nullable();
            $table->string('district')->nullable();
            $table->string('area')->nullable();
            $table->string('address')->nullable();
            $table->string('location')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->decimal('budget', 15, 2)->default(0);
            $table->decimal('expenses', 15, 2)->default(0);
            $table->decimal('payments', 15, 2)->default(0);
            $table->decimal('bid_security', 15, 2)->nullable();
            $table->decimal('performance_guarantee', 15, 2)->nullable();
            $table->decimal('insurance_guarantee', 15, 2)->nullable();
            $table->decimal('advance_mobilization', 15, 2)->nullable();
            $table->decimal('security', 15, 2)->nullable();
            $table->decimal('stamp_duty', 15, 2)->nullable();
            $table->enum('deposit_type', ['bank guarantee', 'pay order', 'call deposit'])->nullable();
            $table->enum('status', ['planned', 'active', 'on-hold', 'completed', 'cancelled'])->default('planned');
            $table->text('description')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
