<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->text('work_summary');
            $table->date('report_date');
            $table->time('submitted_at')->nullable();
            $table->unsignedInteger('worker_count')->default(0);
            $table->string('supervisor_name');
            $table->timestamps();
        });

        Schema::create('media_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->foreignId('daily_log_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('site_request_id')->nullable()->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('filename');
            $table->string('mime_type');
            $table->enum('media_type', ['photo', 'video', 'pdf'])->default('photo');
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->longText('data')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_attachments');
        Schema::dropIfExists('daily_logs');
    }
};
