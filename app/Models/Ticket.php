<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    use Auditable;

    protected $fillable = [
        'code',
        'title',
        'device_name',
        'reporter_name',
        'requester_position',
        'room_name',
        'location_id',
        'damage_type_id',
        'damage_text',
        'service_type_id',
        'priority',
        'priority_overridden',
        'priority_override_note',
        'description',
        'requester_id',
        'unit_id',
        'status_id',
        'primary_technician_id',
        'sla_due_at',
        'sla_paused_minutes',
        'sla_paused_at',
        'completed_at',
        'customer_rating',
        'customer_feedback',
    ];

    protected function casts(): array
    {
        return [
            'priority_overridden' => 'boolean',
            'sla_due_at' => 'datetime',
            'sla_paused_at' => 'datetime',
            'completed_at' => 'datetime',
            'sla_paused_minutes' => 'integer',
            'customer_rating' => 'integer',
        ];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function damageType(): BelongsTo
    {
        return $this->belongsTo(DamageType::class);
    }

    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(ServiceType::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(TicketStatus::class, 'status_id');
    }

    public function primaryTechnician(): BelongsTo
    {
        return $this->belongsTo(Technician::class, 'primary_technician_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(TicketLog::class)->latest('created_at')->latest('id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TicketAssignment::class);
    }

    public function replacedParts(): HasMany
    {
        return $this->hasMany(TicketReplacedPart::class)->orderBy('id');
    }

    public function warehouseDisbursements(): HasMany
    {
        return $this->hasMany(WarehouseDisbursement::class)->orderBy('id');
    }

    public function getCategoryDisplayAttribute(): string
    {
        if ($this->damageType?->name && $this->damage_text) {
            return $this->damageType->name.' ('.$this->damage_text.')';
        }

        return $this->damageType?->name ?? $this->damage_text ?? '-';
    }

    public function getDisplayRoomAttribute(): string
    {
        return $this->room_name ?: ($this->location?->name ?? '-');
    }

    public function getDisplayReporterAttribute(): string
    {
        return $this->reporter_name ?: ($this->requester?->name ?? '-');
    }

    public static function priorityForPosition(string $position): string
    {
        $map = config('service_hardware.positions', []);

        return $map[$position] ?? 'Rendah';
    }

    public static function generateNextCode(): string
    {
        $year = now()->format('Y');
        $prefix = "SRV/{$year}/";
        $latest = static::where('code', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('code');

        $nextNumber = 1;
        if ($latest) {
            $parts = explode('/', $latest);
            $nextNumber = ((int) end($parts)) + 1;
        }

        return sprintf('%s%05d', $prefix, $nextNumber);
    }
}
