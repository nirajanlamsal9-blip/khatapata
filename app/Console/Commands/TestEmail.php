<?php

namespace App\Console\Commands;

use App\Mail\Letter;
use App\Support\Site;
use Illuminate\Console\Command;

class TestEmail extends Command
{
    protected $signature = 'khata:test-email {email}';

    protected $description = 'Check the MAIL_ settings in .env';

    public function handle(): int
    {
        $to = $this->argument('email');
        if (! Site::mailOn()) {
            $this->warn('Email is not set up yet. Set MAIL_MAILER=smtp and the other MAIL_ lines in .env. The README shows how.');

            return self::FAILURE;
        }
        if (! Letter::welcome('friend', 'your business')->sendTo($to)) {
            $this->error('Not sent. The reason is in storage/logs/laravel.log');

            return self::FAILURE;
        }
        $this->info("Sent to $to. Check the inbox, and the spam folder.");

        return self::SUCCESS;
    }
}
