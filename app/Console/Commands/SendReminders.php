<?php

namespace App\Console\Commands;

use App\Services\Reminders\ReminderService;
use Illuminate\Console\Command;

/** UPDATE-03 W5: every 5 minutes — dispatches the due reminders onto the queue. */
class SendReminders extends Command
{
    protected $signature = 'khota:reminders {--now : send synchronously (tests / manual)}';

    protected $description = 'Send due reminders (bundled, only what is still undone)';

    public function handle(ReminderService $svc): int
    {
        if ($this->option('now')) {
            $this->info('reminders sent: '.$svc->sendDue());

            return self::SUCCESS;
        }
        dispatch(fn () => app(ReminderService::class)->sendDue())->onQueue('default');
        $this->info('queued');

        return self::SUCCESS;
    }
}
