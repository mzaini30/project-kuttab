{{-- Reminder Wali Asuh GOTAPS — seluruh isinya dirender oleh tabel di ReminderWaliAsuh::table(). --}}
<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">Cara kerja reminder</x-slot>

        <p class="text-sm text-gray-600 dark:text-gray-400">
            Reminder WhatsApp terkirim otomatis setiap hari pukul 08.30 WIB pada
            <strong>H-3</strong>, <strong>hari jatuh tempo</strong>, lalu <strong>tiap 3 hari</strong>
            selama setoran siklus berjalan belum masuk — pola yang sama dengan reminder SPP.
            Baris di bawah adalah wali asuh yang siklus berjalannya belum lunas; kirim manual boleh
            kapan saja lewat tombol <em>Kirim Reminder WA</em>.
        </p>
    </x-filament::section>

    {{ $this->table }}
</x-filament-panels::page>
