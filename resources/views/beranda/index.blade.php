@extends('layouts.publik')

@section('hero_bleed', '1')
@section('title', 'Biro TI — Organisasi Mahasiswa Informatika')
@section('description', 'Halaman resmi Biro TI: profil organisasi mahasiswa informatika, visi misi, program kerja unggulan, galeri, pengurus inti, dan pengumuman terbaru.')

@section('content')
    @include('beranda.partials.hero')

    <div class="relative overflow-x-clip">
        <div class="container mx-auto w-full max-w-5xl space-y-16 px-4 py-12 sm:px-6 sm:py-16">
            @include('beranda.partials.tentang')
            @include('beranda.partials.sejarah')
            @include('beranda.partials.visi-misi')
            @include('beranda.partials.program')
            @include('beranda.partials.galeri')
            @include('beranda.partials.pengurus-inti')
            @include('beranda.partials.buku-divisi')
            @include('beranda.partials.pengumuman')
        </div>
    </div>
@endsection
