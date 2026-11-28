<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Location extends Model
{
    use Auditable;

    protected $fillable = [
        'kode',
        'name',
        'level',
        'parent_id',
        'path',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Location $location): void {
            $parentPath = '';
            if ($location->parent_id) {
                $parent = static::find($location->parent_id);
                $parentPath = $parent?->path ?? '';
            }
            $segment = $location->kode ?: str($location->name)->slug('_')->upper()->toString();
            $location->path = trim($parentPath.'/'.$segment, '/');
        });
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }
}
