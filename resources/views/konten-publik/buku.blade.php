@extends('layouts.app')

@section('title', 'Kelola Buku Divisi')

@section('content')
    <div class="space-y-5">
        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700">
                <ul class="list-inside list-disc space-y-0.5">
                    @foreach ($errors->all() as $pesanError)
                        <li>{{ $pesanError }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @include('konten-publik.partials.buku')
    </div>
@endsection
