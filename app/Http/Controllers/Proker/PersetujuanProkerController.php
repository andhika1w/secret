<?php

declare(strict_types=1);

namespace App\Http\Controllers\Proker;

use App\Http\Controllers\Controller;
use App\Models\Lpj;
use App\Models\Proker;
use App\Services\PersetujuanBerjenjangService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PersetujuanProkerController extends Controller
{
    public function __construct(
        private readonly PersetujuanBerjenjangService $persetujuanService,
    ) {}

    public function putuskanProker(Request $request, Proker $proker): RedirectResponse
    {
        $validated = $request->validate(
            [
                'keputusan' => ['required', 'string', Rule::in(['disetujui', 'revisi', 'ditolak'])],
                'catatan' => ['nullable', 'string', 'max:2000'],
            ],
            [
                'keputusan.required' => 'Keputusan persetujuan wajib dipilih.',
                'keputusan.in' => 'Keputusan persetujuan tidak valid.',
            ],
        );

        $this->persetujuanService->prosesKeputusan(
            entitas: $proker,
            aktor: $request->user(),
            keputusan: $validated['keputusan'],
            catatan: $validated['catatan'] ?? null,
            request: $request,
            labelEntitas: 'Proker',
        );

        $pesan = match ($validated['keputusan']) {
            'disetujui' => 'Keputusan persetujuan Proker berhasil dicatat.',
            'revisi' => 'Proker dikembalikan kepada pengusul untuk revisi.',
            default => 'Proker ditandai ditolak beserta catatan alasan.',
        };

        return redirect()
            ->route('proker.show', $proker)
            ->with('status', $pesan);
    }

    public function putuskanLpj(Request $request, Lpj $lpj): RedirectResponse
    {
        $lpj->loadMissing('proker');

        $validated = $request->validate(
            [
                'keputusan' => ['required', 'string', Rule::in(['disetujui', 'revisi', 'ditolak'])],
                'catatan' => ['nullable', 'string', 'max:2000'],
            ],
            [
                'keputusan.required' => 'Keputusan persetujuan wajib dipilih.',
                'keputusan.in' => 'Keputusan persetujuan tidak valid.',
            ],
        );

        $this->persetujuanService->prosesKeputusan(
            entitas: $lpj,
            aktor: $request->user(),
            keputusan: $validated['keputusan'],
            catatan: $validated['catatan'] ?? null,
            request: $request,
            labelEntitas: 'LPJ',
        );

        $pesan = match ($validated['keputusan']) {
            'disetujui' => 'Keputusan persetujuan LPJ berhasil dicatat.',
            'revisi' => 'LPJ dikembalikan kepada pengusul untuk revisi.',
            default => 'LPJ ditandai ditolak beserta catatan alasan.',
        };

        return redirect()
            ->route('proker.show', $lpj->proker)
            ->with('status', $pesan);
    }
}
