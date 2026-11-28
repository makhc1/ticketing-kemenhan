<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 50)->unique();
            $table->string('name', 80);
            $table->unsignedTinyInteger('step_order')->nullable();
            $table->boolean('is_terminal')->default(false);
            $table->boolean('pauses_sla')->default(false);
            $table->string('color_token', 30)->default('slate');
            $table->timestamps();
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('title');
            $table->string('device_name');
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->foreignId('damage_type_id')->nullable()->constrained('damage_types')->nullOnDelete();
            $table->string('damage_text')->nullable();
            $table->foreignId('service_type_id')->constrained('service_types');
            $table->string('priority', 20)->default('Sedang');
            $table->text('description');
            $table->foreignId('requester_id')->constrained('users');
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->foreignId('status_id')->constrained('ticket_statuses');
            $table->foreignId('primary_technician_id')->nullable()->constrained('technicians')->nullOnDelete();
            $table->decimal('estimated_cost', 14, 2)->default(0);
            $table->decimal('sparepart_cost', 14, 2)->default(0);
            $table->decimal('service_cost', 14, 2)->default(0);
            $table->decimal('other_cost', 14, 2)->default(0);
            $table->decimal('total_cost', 14, 2)->default(0);
            $table->string('funding_source', 120)->nullable();
            $table->timestamp('sla_due_at')->nullable();
            $table->unsignedInteger('sla_paused_minutes')->default(0);
            $table->timestamp('sla_paused_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedTinyInteger('customer_rating')->nullable();
            $table->text('customer_feedback')->nullable();
            $table->timestamps();

            $table->index(['status_id', 'created_at']);
            $table->index(['unit_id', 'status_id']);
            $table->index(['priority', 'sla_due_at']);
        });

        Schema::create('ticket_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
            $table->foreignId('from_status_id')->nullable()->constrained('ticket_statuses')->nullOnDelete();
            $table->foreignId('to_status_id')->constrained('ticket_statuses');
            $table->foreignId('actor_id')->constrained('users');
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['ticket_id', 'created_at']);
        });

        Schema::create('ticket_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
            $table->foreignId('ticket_log_id')->nullable()->constrained('ticket_logs')->nullOnDelete();
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type', 120);
            $table->unsignedInteger('file_size')->default(0);
            $table->foreignId('uploaded_by')->constrained('users');
            $table->timestamps();
        });

        Schema::create('ticket_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
            $table->foreignId('technician_id')->constrained('technicians')->cascadeOnDelete();
            $table->string('role_label', 40)->default('Teknisi Utama');
            $table->string('status', 30)->default('ditugaskan');
            $table->timestamp('target_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->foreignId('assigned_by')->constrained('users');
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['technician_id', 'status']);
        });

        Schema::create('ticket_cost_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
            $table->decimal('amount', 14, 2);
            $table->unsignedTinyInteger('approval_level')->default(1);
            $table->foreignId('requested_by')->constrained('users');
            $table->foreignId('approver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30)->default('menunggu');
            $table->timestamp('due_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamps();

            $table->index(['status', 'due_at']);
        });

        Schema::create('ticket_costs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
            $table->string('cost_type', 30);
            $table->string('description');
            $table->decimal('amount', 14, 2);
            $table->string('funding_source', 120)->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_costs');
        Schema::dropIfExists('ticket_cost_approvals');
        Schema::dropIfExists('ticket_assignments');
        Schema::dropIfExists('ticket_attachments');
        Schema::dropIfExists('ticket_logs');
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('ticket_statuses');
    }
};
