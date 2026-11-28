<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketCostApproval extends Model
{
    use Auditable;

    protected $fillable = [
        'ticket_id',
        'amount',
        'approval_level',
        'requested_by',
        'approver_id',
        'status',
        'due_at',
        'decided_at',
        'decision_note',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'approval_level' => 'integer',
            'due_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }
}
