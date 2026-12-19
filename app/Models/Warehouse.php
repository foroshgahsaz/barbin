<?php

namespace App\Models;

use App\Enums\WarehousePurpose;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends Model
{
    protected $fillable = [
        'code',
        'name',
        'is_central',
        'purpose',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_central' => 'boolean',
            'is_active' => 'boolean',
            'purpose' => WarehousePurpose::class,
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

    public static function incomplete(): ?self
    {
        return self::query()
            ->where('purpose', WarehousePurpose::Incomplete)
            ->where('is_active', true)
            ->orderBy('id')
            ->first();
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