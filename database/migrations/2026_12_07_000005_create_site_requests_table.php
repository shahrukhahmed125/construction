<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_requests', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->enum('category', ['Equipment', 'Technical RFI', 'Safety', 'Manpower'])->default('Equipment');
            $table->string('title');
            $table->text('description');
            $table->enum('priority', ['low', 'medium', 'high', 'urgent'])->default('medium');
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->foreignId('requested_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_remarks')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
        });

        Schema::table('media_attachments', function (Blueprint $table) {
            $table->foreign('site_request_id')->references('id')->on('site_requests')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('media_attachments', function (Blueprint $table) {
            $table->dropForeign(['site_request_id']);
        });

        Schema::dropIfExists('site_requests');
    }
};
