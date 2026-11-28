<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Unit extends Model
{
    use Auditable;

    protected $fillable = [
        'kode',
        'name',
        'short_name',
        'level',
        'parent_id',
        'path',
        'sort_order',
        'is_satker',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_satker' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Unit $unit): void {
            $parentPath = '';
            if ($unit->parent_id) {
                $parent = static::find($unit->parent_id);
                $parentPath = $parent?->path ?? '';
            }
            $unit->path = trim($parentPath.'/'.$unit->kode, '/');
        });
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('name');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function satkerAccount(): HasOne
    {
        return $this->hasOne(User::class)->where('role', 'satker');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function warehouseDisbursements(): HasMany
    {
        return $this->hasMany(WarehouseDisbursement::class);
    }
}
