<?php

namespace App\Models;

use App\Enums\CartonHalfRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CatalogProductCartonContent extends Model
{
    protected $fillable = [
        'product_code',
        'half_role',
    ];

    protected function casts(): array
    {
        return [
            'half_role' => CartonHalfRole::class,
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(CatalogProductCartonContentLine::class)->orderBy('sort_order');
    }

    public function isDefined(): bool
    {
        return $this->lines()->exists();
    }
}