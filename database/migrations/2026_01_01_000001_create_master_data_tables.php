<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 60)->unique();
            $table->string('name');
            $table->string('short_name', 120)->nullable();
            $table->string('level', 40)->default('bagian');
            $table->foreignId('parent_id')->nullable()->constrained('units')->nullOnDelete();
            $table->string('path', 500)->default('');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_satker')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['parent_id', 'sort_order']);
            $table->index('path');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('nrp_nip', 50)->nullable()->unique()->after('name');
            $table->string('position', 120)->nullable()->after('password');
            $table->string('rank', 80)->nullable()->after('position');
            $table->foreignId('unit_id')->nullable()->after('rank')->constrained('units')->nullOnDelete();
            $table->foreignId('supervisor_id')->nullable()->after('unit_id')->constrained('users')->nullOnDelete();
            $table->string('phone', 40)->nullable()->after('supervisor_id');
            $table->string('role', 40)->default('user')->after('phone');
            $table->boolean('is_active')->default(true)->after('role');
            $table->text('two_factor_secret')->nullable()->after('is_active');
            $table->text('two_factor_recovery_codes')->nullable()->after('two_factor_secret');
            $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_recovery_codes');

            $table->index(['role', 'is_active']);
            $table->index('unit_id');
        });

        Schema::create('technicians', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type', 30)->default('internal');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('skills')->nullable();
            $table->string('phone', 40)->nullable();
            $table->unsignedInteger('max_load')->default(5);
            $table->decimal('rating', 3, 2)->default(0.00);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'type']);
        });

        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 60)->nullable()->unique();
            $table->string('name');
            $table->string('level', 30)->default('Gedung');
            $table->foreignId('parent_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('path', 500)->default('');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['parent_id', 'level']);
            $table->index('path');
        });

        Schema::create('damage_types', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 60)->unique();
            $table->string('name');
            $table->string('category', 80)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['category', 'is_active']);
        });

        Schema::create('service_types', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 60)->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_types');
        Schema::dropIfExists('damage_types');
        Schema::dropIfExists('locations');
        Schema::dropIfExists('technicians');

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['unit_id']);
            $table->dropForeign(['supervisor_id']);
            $table->dropColumn([
                'nrp_nip', 'position', 'rank', 'unit_id', 'supervisor_id',
                'phone', 'role', 'is_active', 'two_factor_secret',
                'two_factor_recovery_codes', 'two_factor_confirmed_at',
            ]);
        });

        Schema::dropIfExists('units');
    }
};
