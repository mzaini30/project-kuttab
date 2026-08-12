{{-- Detail satu pengumuman, dibuka dari widget dashboard tiap peran. --}}
@php
    /** @var \App\Models\Announcement $record */
    $lampiran = $record->attachmentUrl();
@endphp

<div class="space-y-4">
    <div class="flex flex-wrap items-center gap-2 text-sm">
        <span class="rounded-md bg-gray-100 px-2 py-0.5 text-gray-700 dark:bg-gray-700 dark:text-gray-200">
            {{ \App\Models\Announcement::categoryOptions()[$record->category] ?? $record->category }}
        </span>

        @if ($record->campus)
            <span class="text-gray-500 dark:text-gray-400">{{ $record->campus->name }}</span>
        @endif

        @if ($record->published_at)
            <span class="text-gray-500 dark:text-gray-400">
                Tayang {{ $record->published_at->translatedFormat('d F Y, H:i') }}
            </span>
        @endif

        @if ($record->expires_at)
            <span class="text-gray-500 dark:text-gray-400">
                &middot; berlaku sampai {{ $record->expires_at->translatedFormat('d F Y') }}
            </span>
        @endif
    </div>

    {{-- Sudah disanitasi di Announcement::bodyHtml() — daftar putih tag,
         seluruh atribut dibuang kecuali href yang skemanya aman.

         Gaya ditulis di sini, bukan lewat kelas `prose`: plugin
         @tailwindcss/typography tidak dipasang proyek ini, sehingga preflight
         Tailwind membuat heading, daftar, dan paragraf kehilangan formatnya.
         Tagnya sedikit dan tetap, jadi menatanya sendiri lebih ringan daripada
         menambah dependensi beserta pembangunan asetnya. --}}
    <div class="pengumuman-isi text-sm text-gray-700 dark:text-gray-200">
        {!! $record->bodyHtml() !!}
    </div>

    <style>
        .pengumuman-lampiran:hover { text-decoration: underline; }
        .pengumuman-isi p { margin: 0 0 .75rem; line-height: 1.6; }
        .pengumuman-isi p:last-child { margin-bottom: 0; }
        .pengumuman-isi h1,
        .pengumuman-isi h2,
        .pengumuman-isi h3 { font-weight: 600; margin: 1rem 0 .5rem; line-height: 1.3; }
        .pengumuman-isi h1 { font-size: 1.125rem; }
        .pengumuman-isi h2 { font-size: 1.05rem; }
        .pengumuman-isi h3 { font-size: 1rem; }
        .pengumuman-isi ul,
        .pengumuman-isi ol { margin: 0 0 .75rem; padding-left: 1.5rem; }
        .pengumuman-isi ul { list-style: disc; }
        .pengumuman-isi ol { list-style: decimal; }
        .pengumuman-isi li { margin: .25rem 0; }
        .pengumuman-isi strong, .pengumuman-isi b { font-weight: 600; }
        .pengumuman-isi em, .pengumuman-isi i { font-style: italic; }
        .pengumuman-isi u { text-decoration: underline; }
        .pengumuman-isi s { text-decoration: line-through; }
        .pengumuman-isi a { color: rgb(37 99 235); text-decoration: underline; }
        .pengumuman-isi blockquote {
            border-left: 3px solid rgb(209 213 219);
            padding-left: .75rem;
            margin: 0 0 .75rem;
            color: rgb(107 114 128);
        }
        .pengumuman-isi code,
        .pengumuman-isi pre {
            font-family: ui-monospace, monospace;
            font-size: .8125rem;
            background: rgb(243 244 246);
            border-radius: .25rem;
        }
        .pengumuman-isi code { padding: .1rem .3rem; }
        .pengumuman-isi pre { padding: .5rem .75rem; overflow-x: auto; margin: 0 0 .75rem; }
        .dark .pengumuman-isi a { color: rgb(96 165 250); }
        .dark .pengumuman-isi blockquote { border-color: rgb(75 85 99); color: rgb(156 163 175); }
        .dark .pengumuman-isi code,
        .dark .pengumuman-isi pre { background: rgb(55 65 81); }
    </style>

    @if ($lampiran)
        <div class="border-t border-gray-200 pt-3 dark:border-gray-700">
            <a
                href="{{ $lampiran }}"
                target="_blank"
                rel="noopener noreferrer"
                {{-- hover:underline tidak ikut terbangun di CSS Filament, jadi
                     digarisbawahi lewat blok gaya di bawah. --}}
                class="pengumuman-lampiran inline-flex items-center gap-1.5 text-sm font-medium text-primary-600 dark:text-primary-400"
            >
                <x-heroicon-o-paper-clip class="h-4 w-4" />
                Unduh lampiran
            </a>
        </div>
    @endif

    @if ($record->author)
        <p class="text-xs text-gray-500 dark:text-gray-400">
            Diumumkan oleh {{ $record->author->name }}
        </p>
    @endif
</div>
