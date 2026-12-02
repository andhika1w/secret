@extends('layouts.app')

@section('title', 'Arsip Dokumen & Surat')

@section('content')
    @php
        $bukaModalUnggah = $errors->hasAny(['judul', 'periode', 'kategori', 'visibilitas', 'divisi_id', 'berkas']);
    @endphp

    <div class="space-y-6">
        @include('arsip-dokumen.partials.hero')

        @include('arsip-dokumen.partials.stats')

        {{-- Filter & Daftar Dokumen --}}
        <section class="rounded-2xl border border-[var(--line)] bg-white p-4 shadow-sm sm:p-6">
            @include('arsip-dokumen.partials.filter')

            @include('arsip-dokumen.partials.daftar')
        </section>
    </div>

    {{-- Modal Unggah Arsip --}}
    @if ($bisaUnggah)
        @include('arsip-dokumen.partials.unggah')
    @endif
@endsection
