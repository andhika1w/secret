<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 Akses Ditolak &mdash; Biro TI</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo-biro-ti.jpg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="m-0 flex h-dvh w-full items-center justify-center overflow-hidden bg-white p-4">
    <img
        src="{{ asset('images/error-403.jpg') }}"
        alt="Error 403 Forbidden — Akses ditolak"
        width="1024"
        height="576"
        fetchpriority="high"
        class="max-h-full max-w-full object-contain"
    >
</body>
</html>
