<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QRTemplate extends Model
{
    use HasFactory;

    protected $table = 'qr_templates';

    protected $fillable = [
        'name',
        'description',
        'design_config',
        'is_favorite',
    ];

    protected function casts(): array
    {
        return [
            'design_config' => 'array',
            'is_favorite' => 'boolean',
        ];
    }
}
