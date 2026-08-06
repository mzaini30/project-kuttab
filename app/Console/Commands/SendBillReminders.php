<?php

namespace App\Console\Commands;

use App\Models\Bill;
use App\Services\BillReminderService;
use Illuminate\Console\Command;

class SendBillReminders extends Command
{
    protected $signature = 'billing:send-reminders';

    protected $description = 'Kirim reminder WA untuk tagihan belum lunas: H-3, hari-H, lalu tiap 3 hari selama menunggak.';

    public function handle(BillReminderService $reminders): int
    {
        $bills = $reminders->dueForScheduledReminder();

        if ($bills->isEmpty()) {
            $this->info('Tidak ada tagihan yang jatuh jadwal reminder hari ini.');

            return self::SUCCESS;
        }

        $sentBills = 0;
        $skippedNoPhone = 0;
        $failedPhones = 0;
        $sentPhones = 0;

        foreach ($bills as $bill) {
            /** @var Bill $bill */
            $result = $reminders->remind($bill);

            if ($result['phones'] === 0) {
                $skippedNoPhone++;

                continue;
            }

            $sentPhones += $result['sent'];
            $failedPhones += $result['failed'];

            if ($result['sent'] > 0) {
                $sentBills++;
            }
        }

        $this->info("Reminder selesai: {$sentBills} tagihan terkirim ({$sentPhones} nomor), {$failedPhones} nomor gagal, {$skippedNoPhone} tagihan dilewati (wali tanpa no. HP).");

        return self::SUCCESS;
    }
}
