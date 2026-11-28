<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_replaced_parts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
            $table->foreignId('ticket_log_id')->nullable()->constrained('ticket_logs')->nullOnDelete();
            $table->string('category', 40);
            $table->string('part_name', 180);
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->foreignId('recorded_by')->constrained('users');
            $table->timestamps();

            $table->index(['ticket_id', 'created_at']);
            $table->index('category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_replaced_parts');
    }
};
