<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_attachments', function (Blueprint $table): void {
            $table->string('category', 30)->default('general')->after('ticket_log_id');
            $table->index(['ticket_id', 'category']);
        });
    }

    public function down(): void
    {
        Schema::table('ticket_attachments', function (Blueprint $table): void {
            $table->dropIndex(['ticket_id', 'category']);
            $table->dropColumn('category');
        });
    }
};
