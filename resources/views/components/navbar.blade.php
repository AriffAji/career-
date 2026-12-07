<header class="h-16 bg-white border-b border-slate-200 flex items-center justify-between px-4 lg:px-6">
    <button @click="sidebar = true" class="lg:hidden p-2 rounded hover:bg-slate-100" aria-label="Menu">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
    </button>
    <div class="hidden lg:block"></div>

    <div class="relative" x-data="{ open: false }">
        <button @click="open = !open" class="flex items-center gap-2 text-sm">
            <span class="w-8 h-8 rounded-full bg-slate-800 text-white flex items-center justify-center">
                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
            </span>
            <span class="hidden sm:block">{{ auth()->user()->name }}</span>
        </button>
        <div x-show="open" x-cloak @click.outside="open = false"
             class="absolute right-0 mt-2 w-48 bg-white border border-slate-200 rounded-lg shadow py-1 z-50">
            <a href="{{ route('account.password') }}" class="block px-4 py-2 text-sm hover:bg-slate-50">Ubah Password</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-slate-50">Keluar</button>
            </form>
        </div>
    </div>
</header>
