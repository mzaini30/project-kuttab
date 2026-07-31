<x-mobile.layout title="Masuk">
    <div class="flex min-h-[80vh] flex-col justify-center">
        <div class="mb-8 text-center">
            <img src="{{ asset('logo.png') }}" alt="Kuttab Baitul Izzah" class="mx-auto h-20">
            <h1 class="mt-5 text-xl font-bold text-slate-900">E-Rapot Guru</h1>
            <p class="mt-1 text-sm text-slate-500">Masuk untuk mengisi nilai santri</p>
        </div>

        <form method="POST" action="{{ route('m.login') }}" class="space-y-4 rounded-2xl bg-white p-5 shadow-sm">
            @csrf

            <div>
                <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">Email</label>
                <input id="email" name="email" type="email" inputmode="email" autocomplete="username"
                       value="{{ old('email') }}" required autofocus
                       class="w-full rounded-xl border-slate-300 px-4 py-3 text-base focus:border-kuttab-500 focus:ring-kuttab-500">
            </div>

            <div x-data="{ show: false }">
                <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">Kata Sandi</label>
                <div class="relative">
                    <input id="password" name="password" :type="show ? 'text' : 'password'"
                           autocomplete="current-password" required
                           class="w-full rounded-xl border-slate-300 px-4 py-3 pr-12 text-base focus:border-kuttab-500 focus:ring-kuttab-500">
                    <button type="button" @click="show = !show"
                            class="absolute inset-y-0 right-0 px-4 text-sm font-medium text-slate-500"
                            x-text="show ? 'Sembunyi' : 'Lihat'"></button>
                </div>
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remember" value="1"
                       class="rounded border-slate-300 text-kuttab-600 focus:ring-kuttab-500">
                Tetap masuk di perangkat ini
            </label>

            <button type="submit"
                    class="w-full rounded-xl bg-kuttab-600 px-4 py-3.5 text-base font-semibold text-white active:bg-kuttab-700">
                Masuk
            </button>
        </form>

        <p class="mt-6 text-center text-xs text-slate-400">
            Orang tua silakan memakai portal <a href="/ortu" class="underline">/ortu</a>
        </p>
    </div>

    <x-slot:nav></x-slot:nav>
</x-mobile.layout>
