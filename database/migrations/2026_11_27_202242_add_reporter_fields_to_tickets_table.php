<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table): void {
            $table->string('reporter_name', 120)->nullable()->after('device_name');
            $table->string('requester_position', 60)->nullable()->after('reporter_name');
            $table->string('room_name', 150)->nullable()->after('requester_position');
            $table->boolean('priority_overridden')->default(false)->after('priority');
            $table->string('priority_override_note', 255)->nullable()->after('priority_overridden');

            $table->index('requester_position');
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table): void {
            $table->dropIndex(['requester_position']);
            $table->dropColumn([
                'reporter_name',
                'requester_position',
                'room_name',
                'priority_overridden',
                'priority_override_note',
            ]);
        });
    }
};
