<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouse_disbursements', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->foreignId('ticket_id')->nullable()->constrained('tickets')->nullOnDelete();
            $table->foreignId('ticket_log_id')->nullable()->constrained('ticket_logs')->nullOnDelete();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->string('room_name', 150);
            $table->string('category', 60);
            $table->string('part_name', 180);
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->string('old_part_status', 30)->default('dikembalikan');
            $table->text('note')->nullable();
            $table->foreignId('requested_by')->constrained('users');
            $table->string('verification_status', 20)->default('menunggu');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('verification_note')->nullable();
            $table->timestamp('disbursed_at')->nullable();
            $table->timestamps();

            $table->index(['verification_status', 'created_at']);
            $table->index(['unit_id', 'verification_status']);
            $table->index(['ticket_id', 'created_at']);
            $table->index('category');
            $table->index('old_part_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouse_disbursements');
    }
};
