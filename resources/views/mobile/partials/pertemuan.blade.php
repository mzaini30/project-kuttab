{{-- Pemilih nomor pertemuan/penilaian. Var: $max, $index, $url (tanpa query) --}}
<div class="mb-4 -mx-4 overflow-x-auto px-4">
    <div class="flex gap-2">
        @for ($i = 0; $i < $max; $i++)
            <a href="{{ $url }}?ke={{ $i }}"
               @class([
                   'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-sm font-semibold',
                   'bg-kuttab-600 text-white' => $i === $index,
                   'bg-white text-slate-500 shadow-sm' => $i !== $index,
               ])>{{ $i + 1 }}</a>
        @endfor
    </div>
</div>
