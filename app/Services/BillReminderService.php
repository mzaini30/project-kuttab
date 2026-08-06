<?php

namespace App\Services;

use App\Models\Bill;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * Reminder WA tagihan/SPP — dipakai bersama oleh command terjadwal
 * (billing:send-reminders) dan aksi kirim manual di Filament (BillResource).
 *
 * Jadwal otomatis: H-3, hari-H, lalu tiap 3 hari selama masih menunggak.
 * Kirim manual selalu boleh, di luar jadwal itu.
 */
class BillReminderService
{
    public function __construct(protected WatzapService $watzap)
    {
    }

    /**
     * Tagihan yang jatuh pada salah satu titik jadwal reminder hari ini,
     * dan belum sempat direminder hari ini juga (jaga-jaga scheduler
     * terpicu dobel).
     *
     * @return Collection<int, Bill>
     */
    public function dueForScheduledReminder(): Collection
    {
        return Bill::query()
            ->whereIn('status', ['unpaid', 'pending'])
            ->whereNotNull('due_date')
            ->with(['student.guardians', 'feeType'])
            ->get()
            ->filter(fn (Bill $bill): bool => $this->isOnScheduleToday($bill) && ! $this->remindedToday($bill));
    }

    public function isOnScheduleToday(Bill $bill): bool
    {
        $days = $this->daysUntilDue($bill);

        if ($days === null) {
            return false;
        }

        if ($days === 3 || $days === 0) {
            return true;
        }

        return $days < 0 && abs($days) % 3 === 0;
    }

    public function remindedToday(Bill $bill): bool
    {
        return $bill->last_reminder_at?->isToday() ?? false;
    }

    /**
     * Selisih hari ke jatuh tempo: positif = masih X hari lagi, 0 = hari ini,
     * negatif = sudah lewat X hari.
     */
    public function daysUntilDue(Bill $bill): ?int
    {
        if (! $bill->due_date) {
            return null;
        }

        $today = Carbon::today();
        $due = Carbon::parse($bill->due_date)->startOfDay();

        return (int) round(($due->timestamp - $today->timestamp) / 86400);
    }

    /**
     * @return array<int, string>
     */
    public function guardianPhones(Bill $bill): array
    {
        return $bill->student->guardians
            ->pluck('phone')
            ->map(fn (?string $phone) => $this->watzap->normalizePhone($phone))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    public function messageFor(Bill $bill): string
    {
        $days = $this->daysUntilDue($bill);
        $dueDate = $bill->due_date?->translatedFormat('d M Y');
        $amount = number_format((float) $bill->amount, 0, ',', '.');

        $waktu = match (true) {
            $days === null => "jatuh tempo {$dueDate}",
            $days > 0 => "jatuh tempo {$days} hari lagi ({$dueDate})",
            $days === 0 => "jatuh tempo *hari ini* ({$dueDate})",
            default => "sudah *lewat jatuh tempo* ".abs($days)." hari (jatuh tempo {$dueDate})",
        };

        return "Assalamu'alaikum, Bapak/Ibu wali dari *{$bill->student->name}*.\n\n"
            ."Tagihan *{$bill->feeType?->name}* — {$bill->label} sebesar *Rp{$amount}* {$waktu}.\n\n"
            .'Mohon segera melakukan pembayaran. Jazakumullahu khairan.';
    }

    /**
     * Kirim reminder untuk satu tagihan ke semua wali yang punya nomor HP.
     *
     * @return array{sent: int, failed: int, phones: int}
     */
    public function remind(Bill $bill): array
    {
        $phones = $this->guardianPhones($bill);
        $message = $this->messageFor($bill);

        $sent = 0;
        $failed = 0;

        foreach ($phones as $phone) {
            if ($this->watzap->send($phone, $message)) {
                $sent++;
            } else {
                $failed++;
            }
        }

        if ($sent > 0) {
            $bill->update([
                'last_reminder_at' => now(),
                'reminder_count' => $bill->reminder_count + 1,
            ]);
        }

        return ['sent' => $sent, 'failed' => $failed, 'phones' => count($phones)];
    }
}
