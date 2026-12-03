<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSubscriberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('email')) {
            $this->merge([
                'email' => strtolower(trim((string) $this->input('email'))),
            ]);
        }
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email:rfc', 'max:150', 'unique:subscribers,email'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Alamat surel wajib diisi sebelum berlangganan.',
            'email.email' => 'Format alamat surel tidak valid. Pastikan penulisannya benar.',
            'email.max' => 'Alamat surel maksimal 150 karakter.',
            'email.unique' => 'Alamat surel ini sudah terdaftar sebagai pelanggan buletin kami.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'email' => 'alamat surel',
        ];
    }
}
