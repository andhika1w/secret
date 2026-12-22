@extends('layouts.publik')

@section('hero_bleed', '1')
@section('title', 'Biro TI — Organisasi Mahasiswa Informatika')
@section('description', 'Halaman resmi Biro TI: profil organisasi mahasiswa informatika, visi misi, program kerja unggulan, pengumuman terbaru, testimoni, dan pertanyaan umum.')

@section('content')
    @include('beranda.partials.hero')

    <div class="relative overflow-x-clip">
        <div class="container mx-auto w-full max-w-5xl space-y-16 px-4 py-12 sm:px-6 sm:py-16">
            @include('beranda.partials.tentang')
            @include('beranda.partials.visi-misi')
            @include('beranda.partials.program')
            @include('beranda.partials.galeri')
            @include('beranda.partials.pengumuman')
        </div>
    </div>

    @include('beranda.partials.testimoni')

    <div class="relative overflow-x-clip">
        <div class="container mx-auto w-full max-w-5xl px-4 py-14 sm:px-6 sm:py-16">
            @include('beranda.partials.faq')
        </div>
    </div>
@endsection

@section('footer_newsletter')
    @include('beranda.partials.newsletter')
@endsection
