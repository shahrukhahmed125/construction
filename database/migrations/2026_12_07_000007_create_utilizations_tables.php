<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('utilizations', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('demand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->date('date');
            $table->text('description')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected', 'closed'])->default('pending');
            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('utilization_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('utilization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('demand_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('head');
            $table->string('vendor')->nullable();
            $table->date('date')->nullable();
            $table->decimal('rate', 15, 2)->default(0);
            $table->decimal('quantity', 12, 4)->default(0);
            $table->decimal('amount', 15, 2)->default(0);
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('utilization_items');
        Schema::dropIfExists('utilizations');
    }
};
