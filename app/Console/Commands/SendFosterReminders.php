<?php

namespace App\Console\Commands;

use App\Models\FosterSponsorship;
use App\Services\FosterReminderService;
use Illuminate\Console\Command;

class SendFosterReminders extends Command
{
    protected $signature = 'gotaps:send-reminders';

    protected $description = 'Kirim reminder WA ke wali asuh GOTAPS: H-3, hari-H, lalu tiap 3 hari selama setoran siklus berjalan belum masuk.';

    public function handle(FosterReminderService $reminders): int
    {
        $sponsorships = $reminders->dueForScheduledReminder();

        if ($sponsorships->isEmpty()) {
            $this->info('Tidak ada wali asuh yang jatuh jadwal reminder hari ini.');

            return self::SUCCESS;
        }

        $sent = 0;
        $failed = 0;
        $skippedNoPhone = 0;

        foreach ($sponsorships as $sponsorship) {
            /** @var FosterSponsorship $sponsorship */
            $result = $reminders->remind($sponsorship);

            if ($result['phones'] === 0) {
                $skippedNoPhone++;

                continue;
            }

            $sent += $result['sent'];
            $failed += $result['failed'];
        }

        $this->info("Reminder GOTAPS selesai: {$sent} terkirim, {$failed} gagal, {$skippedNoPhone} dilewati (wali asuh tanpa no. HP).");

        return self::SUCCESS;
    }
}
