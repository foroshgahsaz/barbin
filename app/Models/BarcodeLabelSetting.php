<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BarcodeLabelSetting extends Model
{
    protected $fillable = [
        'fields',
        'cols',
        'rows',
    ];

    protected function casts(): array
    {
        return [
            'fields' => 'array',
            'cols' => 'integer',
            'rows' => 'integer',
        ];
    }
}