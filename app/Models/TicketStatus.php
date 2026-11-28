<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TicketStatus extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'step_order',
        'is_terminal',
        'pauses_sla',
        'color_token',
    ];

    protected function casts(): array
    {
        return [
            'step_order' => 'integer',
            'is_terminal' => 'boolean',
            'pauses_sla' => 'boolean',
        ];
    }
}
