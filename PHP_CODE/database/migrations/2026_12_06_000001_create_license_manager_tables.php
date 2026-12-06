<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'mysql';

    public function up(): void
    {
        if (!Schema::connection('mysql')->hasTable('platform_modules')) {
            Schema::connection('mysql')->create('platform_modules', function (Blueprint $table) {
                $table->id();
                $table->string('module_key', 80)->unique();
                $table->string('feature_name', 120)->unique();
                $table->string('category', 60);
                $table->string('description', 255)->nullable();
                $table->boolean('is_globally_enabled')->default(true);
                $table->boolean('is_addon')->default(false);
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::connection('mysql')->hasTable('platform_licenses')) {
            Schema::connection('mysql')->create('platform_licenses', function (Blueprint $table) {
                $table->id();
                $table->string('license_key', 64)->unique();
                $table->string('holder_name', 150);
                $table->unsignedBigInteger('school_id')->nullable();
                $table->enum('tier', ['starter', 'growth', 'enterprise', 'custom'])->default('enterprise');
                $table->enum('status', ['active', 'suspended', 'expired', 'revoked'])->default('active');
                $table->unsignedInteger('max_schools')->default(1);
                $table->unsignedInteger('max_students')->default(5000);
                $table->unsignedInteger('max_staff')->default(500);
                $table->json('enabled_modules_json');
                $table->timestamp('issued_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamp('last_verified_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->index(['school_id', 'status'], 'idx_pl_school_status');
            });
        }
    }

    public function down(): void
    {
        Schema::connection('mysql')->dropIfExists('platform_licenses');
        Schema::connection('mysql')->dropIfExists('platform_modules');
    }
};
