<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'agenda_id',
    'user_id',
    'status',
    'didaftar_pada',
])]
class PendaftaranAgenda extends Model
{
    public const STATUS_TERDAFTAR = 'terdaftar';

    public const STATUS_BATAL = 'batal';

    protected $table = 'pendaftaran_agenda';

    /**
     * @return BelongsTo<Agenda, $this>
     */
    public function agenda(): BelongsTo
    {
        return $this->belongsTo(Agenda::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'didaftar_pada' => 'datetime',
        ];
    }
}
