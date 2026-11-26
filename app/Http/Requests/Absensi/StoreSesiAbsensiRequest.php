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
            'mode_agenda' => ['required', 'string', Rule::in(['baru', 'pilih'])],
            'agenda_id' => ['nullable', 'required_if:mode_agenda,pilih', 'integer', 'exists:agenda,id'],
            'judul_agenda' => ['nullable', 'required_if:mode_agenda,baru', 'string', 'max:200'],
            'lokasi_agenda' => ['nullable', 'required_if:mode_agenda,baru', 'string', 'max:200'],
            'divisi_id' => ['nullable', 'integer', 'exists:divisi,id'],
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
            'agenda_id.required_if' => 'Pilih agenda kegiatan terlebih dahulu.',
            'judul_agenda.required_if' => 'Judul agenda baru wajib diisi.',
            'lokasi_agenda.required_if' => 'Lokasi kegiatan wajib diisi.',
            'judul_sesi.required' => 'Judul sesi presensi wajib diisi.',
            'waktu_buka.required' => 'Waktu buka sesi wajib diisi.',
            'waktu_tutup.required' => 'Waktu tutup sesi wajib diisi.',
            'waktu_tutup.after' => 'Waktu tutup harus setelah waktu buka.',
        ];
    }
}
