<?php

namespace App\Services;

use App\Models\FosterSponsorship;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Reminder WA wali asuh GOTAPS — dipakai bersama oleh command terjadwal
 * (gotaps:send-reminders) dan aksi kirim manual di panel Humas.
 *
 * Jadwalnya sengaja disamakan dengan reminder tagihan SPP agar polanya
 * mudah dijelaskan ke pengelola: H-3, hari-H, lalu tiap 3 hari selama
 * setoran siklus berjalan belum masuk. Kirim manual selalu boleh.
 */
class FosterReminderService
{
    /**
     * Kandidat yang sudah terbaca sepanjang request ini.
     *
     * @var Collection<int, FosterSponsorship>|null
     */
    protected ?Collection $remindable = null;

    public function __construct(protected WatzapService $watzap) {}

    /**
     * Ikatan asuh yang jatuh jadwal reminder hari ini dan belum direminder hari ini.
     *
     * @return Collection<int, FosterSponsorship>
     */
    public function dueForScheduledReminder(): Collection
    {
        return $this->remindable()
            ->filter(fn (FosterSponsorship $s): bool => $this->isOnScheduleToday($s) && ! $this->remindedToday($s))
            ->values();
    }

    /**
     * Kandidat reminder, dibaca sekali saja per request.
     *
     * Satu halaman bisa menanyakan daftar ini beberapa kali — badge sidebar,
     * kueri tabel, lalu penyaringnya — dan badge-nya ikut dirender di setiap
     * halaman panel admin, bukan cuma halaman Reminder Wali Asuh.
     *
     * @return Collection<int, FosterSponsorship>
     */
    public function remindable(): Collection
    {
        return $this->remindable ??= $this->remindableQuery()->get();
    }

    /**
     * Lupakan hasil yang sudah dibaca — dipanggil setelah pengiriman mengubah
     * status, dan oleh perintah terjadwal yang berjalan lebih lama dari satu
     * request web.
     */
    public function forget(): void
    {
        $this->remindable = null;
    }

    /**
     * Kandidat reminder: masih berjalan, siklusnya terjadwal, dan setoran
     * siklus berjalan belum lunas. Dipakai juga oleh halaman Reminder Wali Asuh.
     *
     * @return Builder<FosterSponsorship>
     */
    public function remindableQuery(): Builder
    {
        return FosterSponsorship::query()
            ->aktif()
            ->where('cycle', '!=', 'insidental')
            ->whereDate('start_date', '<=', today())
            ->where(fn ($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', today()))
            ->with(['fosterGuardian', 'student', 'contributions']);
    }

    /**
     * ID ikatan asuh yang siklus berjalannya belum lunas.
     *
     * Perhitungan sisa tagihan bergantung pada kunci periode yang dihitung
     * di PHP (beda rumus per siklus), jadi penyaringannya tidak bisa murni
     * SQL. Jumlah wali asuh kecil, sehingga menyaring koleksi masih wajar.
     *
     * @return array<int, int>
     */
    public function outstandingSponsorshipIds(): array
    {
        return $this->remindable()
            ->reject(fn (FosterSponsorship $s): bool => $this->isSettled($s))
            ->pluck('id')
            ->all();
    }

    /**
     * Sudah lunas untuk siklus berjalan? Yang lunas tidak perlu ditagih.
     */
    public function isSettled(FosterSponsorship $sponsorship, ?Carbon $date = null): bool
    {
        return $sponsorship->outstandingInPeriod($date) === 0;
    }

    public function isOnScheduleToday(FosterSponsorship $sponsorship): bool
    {
        if ($this->isSettled($sponsorship)) {
            return false;
        }

        $days = $this->daysUntilDue($sponsorship);

        if ($days === null) {
            return false;
        }

        if ($days === 3 || $days === 0) {
            return true;
        }

        return $days < 0 && abs($days) % 3 === 0;
    }

    public function remindedToday(FosterSponsorship $sponsorship): bool
    {
        return $sponsorship->last_reminder_at?->isToday() ?? false;
    }

    /**
     * Selisih hari ke jatuh tempo siklus berjalan: positif = masih X hari lagi,
     * 0 = hari ini, negatif = sudah lewat X hari.
     */
    public function daysUntilDue(FosterSponsorship $sponsorship): ?int
    {
        $due = $sponsorship->dueDateFor();

        if (! $due) {
            return null;
        }

        return (int) round(($due->startOfDay()->timestamp - Carbon::today()->timestamp) / 86400);
    }

    public function messageFor(FosterSponsorship $sponsorship): string
    {
        $days = $this->daysUntilDue($sponsorship);
        $dueDate = $sponsorship->dueDateFor()?->translatedFormat('d M Y');
        $outstanding = number_format((float) $sponsorship->outstandingInPeriod(), 0, ',', '.');
        $periode = $sponsorship->periodLabel();
        $santri = $sponsorship->student?->name ?? 'santri asuh';
        $waliAsuh = $sponsorship->fosterGuardian?->name ?? 'Bapak/Ibu';

        $waktu = match (true) {
            $days === null => "untuk periode {$periode}",
            $days > 0 => "jatuh tempo {$days} hari lagi ({$dueDate})",
            $days === 0 => "jatuh tempo *hari ini* ({$dueDate})",
            default => 'sudah *lewat jatuh tempo* '.abs($days)." hari (jatuh tempo {$dueDate})",
        };

        return "Assalamu'alaikum, {$waliAsuh}.\n\n"
            ."Program GOTAPS Kuttab Baitul Izzah mengingatkan pembiayaan santri asuh *{$santri}* "
            ."periode *{$periode}* sebesar *Rp{$outstanding}* {$waktu}.\n\n"
            .'Jazakumullahu khairan atas keistiqamahan Bapak/Ibu dalam menyantuni santri.';
    }

    /**
     * Kirim reminder ke nomor WA wali asuh.
     *
     * @return array{sent: int, failed: int, phones: int}
     */
    public function remind(FosterSponsorship $sponsorship): array
    {
        $phone = $this->watzap->normalizePhone($sponsorship->fosterGuardian?->phone);

        if (! $phone) {
            return ['sent' => 0, 'failed' => 0, 'phones' => 0];
        }

        $sent = $this->watzap->send($phone, $this->messageFor($sponsorship));

        if ($sent) {
            // increment(): kirim manual dari panel bisa bersamaan dengan
            // perintah terjadwal, jadi hitungannya jangan dibaca dulu di PHP.
            $sponsorship->increment('reminder_count', 1, ['last_reminder_at' => now()]);

            $this->forget();
        }

        return ['sent' => $sent ? 1 : 0, 'failed' => $sent ? 0 : 1, 'phones' => 1];
    }
}
