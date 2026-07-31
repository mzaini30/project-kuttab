@php
    $items = [
        ['route' => 'm.dashboard', 'label' => 'Beranda', 'icon' => 'M3 12l9-9 9 9M5 10v10h14V10'],
        ['route' => 'm.santri', 'label' => 'Santri', 'icon' => 'M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m10-4a4 4 0 11-8 0 4 4 0 018 0z'],
        ['route' => 'm.profil', 'label' => 'Profil', 'icon' => 'M5.12 17.8A9 9 0 1118.88 17.8M12 11a3 3 0 100-6 3 3 0 000 6z'],
    ];
@endphp

{{-- Navigasi bawah: jempol mudah menjangkau, aman dari home indicator iOS. --}}
<nav class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white/95 backdrop-blur
            pb-[env(safe-area-inset-bottom)]">
    <div class="mx-auto flex max-w-lg">
        @foreach ($items as $item)
            @php $active = request()->routeIs($item['route']); @endphp
            <a href="{{ route($item['route']) }}"
               @class([
                   'flex flex-1 flex-col items-center gap-1 py-2.5 text-[11px] font-medium',
                   'text-kuttab-700' => $active,
                   'text-slate-400' => ! $active,
               ])>
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
                </svg>
                {{ $item['label'] }}
            </a>
        @endforeach
    </div>
</nav>
