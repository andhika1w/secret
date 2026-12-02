@extends('layouts.app')

@section('title', 'Data Anggota & Divisi')

@section('content')
    <div class="space-y-6">
        @include('anggota-divisi.partials.header')

        {{-- Antrean Persetujuan Hapus Anggota (Tampil untuk Superadmin & Ketua) --}}
        @if ($bisaCrud && $permintaanHapusPending->isNotEmpty())
            @include('anggota-divisi.partials.hapus')
        @endif

        {{-- Section: Pantau & Kelola Seluruh Divisi --}}
        @if ($bisaCrud)
            @include('anggota-divisi.partials.divisi')
        @endif

        {{-- Section: Data Anggota & Pengurus --}}
        <section class="rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm sm:p-6">
            @include('anggota-divisi.partials.filter')

            @if ($bisaCrud)
                @include('anggota-divisi.partials.tambah')
            @endif

            @include('anggota-divisi.partials.daftar')
        </section>
    </div>

    @if ($bisaCrud)
        @include('anggota-divisi.partials.script')
    @endif
@endsection
