<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') - SI-CAREER</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 text-slate-800" x-data="{ sidebar: false }">
    <x-sidebar />
    <div x-show="sidebar" x-cloak @click="sidebar = false" class="fixed inset-0 bg-black/40 z-30 lg:hidden"></div>

    <div class="lg:pl-64 min-h-screen flex flex-col">
        <x-navbar />
        <main class="flex-1 p-4 lg:p-6">
            <x-alert />
            @yield('content')
        </main>
    </div>
</body>
</html>
