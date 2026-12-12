<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends Model
{
    protected $fillable = [
        'code',
        'name',
        'is_central',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_central' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function cartonUnits(): HasMany
    {
        return $this->hasMany(CartonUnit::class);
    }

    public static function central(): ?self
    {
        return self::query()->where('is_central', true)->where('is_active', true)->orderBy('id')->first();
    }

    protected static function booted(): void
    {
        static::saved(function (self $warehouse): void {
            if ($warehouse->is_central) {
                self::query()->whereKeyNot($warehouse->id)->update(['is_central' => false]);
            }
        });
    }
}