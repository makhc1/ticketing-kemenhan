<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Technician extends Model
{
    use Auditable;

    protected $fillable = [
        'name',
        'type',
        'user_id',
        'skills',
        'phone',
        'max_load',
        'rating',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'max_load' => 'integer',
            'rating' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TicketAssignment::class);
    }

    public function primaryTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'primary_technician_id');
    }
}
