<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('erp_user_id')->nullable()->unique()->after('email');
            $table->string('phone')->nullable()->after('password');
            $table->string('title')->nullable()->after('phone');
            $table->string('department')->nullable()->after('title');
            $table->enum('gender', ['male', 'female', 'others'])->nullable()->after('department');
            $table->string('city')->nullable()->after('gender');
            $table->string('postal_code')->nullable()->after('city');
            $table->text('address')->nullable()->after('postal_code');
            $table->text('about')->nullable()->after('address');
            $table->longText('avatar')->nullable()->after('about');
            $table->string('role')->default('Site Staff')->after('avatar');
            $table->enum('status', ['active', 'suspended'])->default('active')->after('role');
            $table->boolean('edit_permission')->default(false)->after('status');
            $table->boolean('delete_permission')->default(false)->after('edit_permission');
            $table->boolean('is_protected')->default(false)->after('delete_permission');
        });

        Schema::create('user_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'project_id']);
        });

        Schema::create('user_sites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'site_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_sites');
        Schema::dropIfExists('user_projects');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'erp_user_id', 'phone', 'title', 'department', 'gender', 'city',
                'postal_code', 'address', 'about', 'avatar', 'role', 'status',
                'edit_permission', 'delete_permission', 'is_protected',
            ]);
        });
    }
};
