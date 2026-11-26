<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['kunci', 'nilai', 'keterangan', 'diperbarui_oleh'])]
class PengaturanSistem extends Model
{
    protected $table = 'pengaturan_sistem';

    public static function nilai(string $kunci, ?string $default = null): ?string
    {
        $row = self::query()->where('kunci', $kunci)->first(['nilai']);

        return $row !== null ? $row->nilai : $default;
    }

    public static function bool(string $kunci, bool $default = false): bool
    {
        $nilai = self::nilai($kunci);

        if ($nilai === null) {
            return $default;
        }

        return in_array(strtolower(trim($nilai)), ['1', 'true', 'yes', 'on'], true);
    }
}
