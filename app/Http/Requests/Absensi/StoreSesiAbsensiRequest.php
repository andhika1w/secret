<?php

declare(strict_types=1);

namespace App\Http\Requests\Absensi;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSesiAbsensiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->peran->bisaKelolaAbsensi() ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'mode_sesi' => ['required', 'string', Rule::in(['mandiri', 'agenda'])],
            'agenda_id' => ['nullable', 'required_if:mode_sesi,agenda', 'integer', 'exists:agenda,id'],
            'divisi_id' => ['nullable', 'integer', 'exists:divisi,id'],
            'lokasi' => ['nullable', 'string', 'max:200'],
            'judul_sesi' => ['required', 'string', 'max:150'],
            'waktu_buka' => ['required', 'date'],
            'waktu_tutup' => ['required', 'date', 'after:waktu_buka'],
            'kode_token' => ['nullable', 'string', 'max:20'],
            'wajib_wifi_kampus' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'agenda_id.required_if' => 'Pilih agenda kegiatan terlebih dahulu jika ingin mengaitkan agenda.',
            'judul_sesi.required' => 'Judul sesi presensi wajib diisi.',
            'waktu_buka.required' => 'Waktu buka sesi wajib diisi.',
            'waktu_tutup.required' => 'Waktu tutup sesi wajib diisi.',
            'waktu_tutup.after' => 'Waktu tutup harus setelah waktu buka.',
        ];
    }
}
