<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationPreference extends Model
{
    protected $fillable = [
        'user_id',
        'event_key',
        'via_inapp',
        'via_email',
        'via_wa',
    ];

    protected function casts(): array
    {
        return [
            'via_inapp' => 'boolean',
            'via_email' => 'boolean',
            'via_wa' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
