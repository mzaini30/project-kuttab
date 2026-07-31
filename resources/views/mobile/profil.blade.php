<x-mobile.layout title="Profil">
    <x-slot:header>
        <div class="text-sm font-semibold">Profil</div>
    </x-slot:header>

    <section class="mb-4 rounded-2xl bg-white p-5 text-center shadow-sm">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-kuttab-50 text-xl font-bold text-kuttab-700">
            {{ Str::of($user->name)->explode(' ')->take(2)->map(fn ($p) => Str::substr($p, 0, 1))->implode('') }}
        </div>
        <h2 class="mt-3 text-base font-bold text-slate-900">{{ $user->name }}</h2>
        <p class="text-sm text-slate-500">{{ $user->email }}</p>
        <span class="mt-2 inline-block rounded-full bg-kuttab-50 px-3 py-1 text-xs font-semibold text-kuttab-700">
            {{ $user->isSuperAdmin() ? 'Super Admin' : 'Guru / Tutor' }}
        </span>
    </section>

    {{-- Tombol pasang aplikasi hanya muncul bila browser menawarkannya. --}}
    <div x-data="{
            prompt: null,
            init() {
                window.addEventListener('beforeinstallprompt', (e) => {
                    e.preventDefault();
                    this.prompt = e;
                });
            },
            async install() {
                if (! this.prompt) return;
                this.prompt.prompt();
                await this.prompt.userChoice;
                this.prompt = null;
            },
         }"
         x-show="prompt" x-cloak class="mb-4">
        <button @click="install()"
                class="w-full rounded-2xl bg-kuttab-600 px-4 py-3.5 text-sm font-semibold text-white shadow-sm">
            Pasang Aplikasi di Layar Utama
        </button>
    </div>

    <div class="mb-4 overflow-hidden rounded-2xl bg-white shadow-sm">
        <a href="/guru" class="flex items-center justify-between px-4 py-3.5 text-sm text-slate-700 active:bg-slate-50">
            Buka Portal Guru (web lengkap)
            <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
            </svg>
        </a>
    </div>

    <form method="POST" action="{{ route('m.logout') }}">
        @csrf
        <button type="submit"
                class="w-full rounded-2xl bg-white px-4 py-3.5 text-sm font-semibold text-red-600 shadow-sm active:bg-red-50">
            Keluar
        </button>
    </form>

    <p class="mt-6 text-center text-xs text-slate-400">
        Sistem Homeschooling — Kuttab Baitul Izzah
    </p>
</x-mobile.layout>
