<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Divisi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Divisi>
 */
class DivisiFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kode' => strtoupper(fake()->unique()->lexify('DIV-???')),
            'nama' => fake()->words(2, true),
            'deskripsi' => fake()->sentence(),
            'aktif' => true,
        ];
    }
}
