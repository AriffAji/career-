<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Masuk') - SI-CAREER</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="text-center mb-6">
            <h1 class="text-2xl font-bold text-slate-800">SI-CAREER</h1>
            <p class="text-sm text-slate-500">Sistem Informasi Career dan Administrasi Pegawai</p>
        </div>
        <div class="bg-white rounded-xl shadow p-6">
            <x-alert />
            @yield('content')
        </div>
    </div>
</body>
</html>