<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'email',
    'aktif',
    'berlangganan_pada',
])]
class Subscriber extends Model
{
    protected $table = 'subscribers';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'berlangganan_pada' => 'datetime',
        ];
    }
}
