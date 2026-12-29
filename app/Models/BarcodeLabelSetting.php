<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BarcodeLabelSetting extends Model
{
    protected $fillable = [
        'fields',
        'cols',
        'rows',
        'zpl',
    ];

    protected function casts(): array
    {
        return [
            'fields' => 'array',
            'zpl' => 'array',
            'cols' => 'integer',
            'rows' => 'integer',
        ];
    }
}