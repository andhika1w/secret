@php
    $bukuData = $daftarBukuAngkatan ?? [];
@endphp

@if ($bukuData !== [])
    <div
        id="buku-angkatan"
        x-data="bukuAnggota({{ \Illuminate\Support\Js::from($bukuData) }})"
        x-ref="shell"
        tabindex="0"
        class="mt-16 flex w-full justify-center focus:outline-none"
    >
        <div x-ref="stage" class="bti-reader-stage w-full">
            <div
                :class="{
                    'is-cover-front-closed': isFrontCoverClosed,
                    'is-cover-back-closed': isBackCoverClosed,
                }"
                class="bti-stage-viewport"
            >
                <div x-ref="bookHost"></div>
            </div>
        </div>
    </div>
@endif
