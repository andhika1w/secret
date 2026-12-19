<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'identitas' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'identitas.required' => 'Email atau NIM wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ];
    }

    /**
     * Memvalidasi kredensial berbasis email atau NIM dengan rate limiter per identitas akun.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $identitas = trim((string) $this->input('identitas'));
        $field = filter_var($identitas, FILTER_VALIDATE_EMAIL) ? 'email' : 'nim';
        $identitasQuery = $field === 'email' ? Str::lower($identitas) : $identitas;
        $password = (string) $this->input('password');
        $remember = $this->boolean('remember');

        $user = User::query()->where($field, $identitasQuery)->first();

        if ($user === null || ! Hash::check($password, $user->password)) {
            RateLimiter::hit($this->throttleKey(), 900);

            throw ValidationException::withMessages([
                'identitas' => 'Email/NIM atau kata sandi tidak sesuai.',
            ]);
        }

        if (! $user->aktif) {
            RateLimiter::hit($this->throttleKey(), 900);

            throw ValidationException::withMessages([
                'identitas' => 'Akun Anda sedang dinonaktifkan. Hubungi Sekretaris atau Ketua.',
            ]);
        }

        if (! Auth::attempt([$field => $identitasQuery, 'password' => $password], $remember)) {
            RateLimiter::hit($this->throttleKey(), 900);

            throw ValidationException::withMessages([
                'identitas' => 'Email/NIM atau kata sandi tidak sesuai.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Batas percobaan login (5 kali per 15 menit) dikunci per identitas akun, bukan per IP,
     * agar pengguna di Wi-Fi kampus (NAT bersama) tidak saling memblokir.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        $seconds = RateLimiter::availableIn($this->throttleKey());
        $minutes = (int) ceil($seconds / 60);

        throw ValidationException::withMessages([
            'identitas' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$minutes} menit.",
        ]);
    }

    public function throttleKey(): string
    {
        return 'login:'.Str::transliterate(Str::lower(trim((string) $this->input('identitas'))));
    }
}
