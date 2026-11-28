<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarehouseDisbursement extends Model
{
    use Auditable;

    protected $fillable = [
        'code',
        'ticket_id',
        'ticket_log_id',
        'unit_id',
        'room_name',
        'category',
        'part_name',
        'quantity',
        'old_part_status',
        'note',
        'requested_by',
        'verification_status',
        'verified_by',
        'verified_at',
        'verification_note',
        'disbursed_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'verified_at' => 'datetime',
            'disbursed_at' => 'datetime',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function ticketLog(): BelongsTo
    {
        return $this->belongsTo(TicketLog::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('verification_status', 'disetujui');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('verification_status', 'menunggu');
    }

    public function getOldPartStatusLabelAttribute(): string
    {
        return config('service_hardware.old_part_statuses.'.$this->old_part_status, $this->old_part_status);
    }

    public function getVerificationStatusLabelAttribute(): string
    {
        return config('service_hardware.warehouse_verification_statuses.'.$this->verification_status, $this->verification_status);
    }

    public static function generateNextCode(): string
    {
        $year = now()->format('Y');
        $prefix = "GDG/{$year}/";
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
