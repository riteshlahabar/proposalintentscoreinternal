<?php

namespace App\Console\Commands;

use App\Support\PushConfig;
use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;
use Throwable;

class PushKeysCommand extends Command
{
    protected $signature = 'push:keys';

    protected $description = 'Print new browser notification keys for .env (nothing is saved)';

    public function handle(): int
    {
        try {
            $keys = VAPID::createVapidKeys();
        } catch (Throwable $e) {
            $this->error('Could not create the keys: '.$e->getMessage());
            $this->line('On Windows, set OPENSSL_CONF to PHP\'s openssl.cnf (for example C:\php83\extras\ssl\openssl.cnf) and try again.');

            return self::FAILURE;
        }

        if (PushConfig::ready()) {
            $this->warn('Keys are already set in .env. Replacing them stops notifications on every device until its user opens the portal again.');
        }

        $this->line('Add these lines to .env:');
        $this->newLine();
        $this->line('VAPID_PUBLIC_KEY='.$keys['publicKey']);
        $this->line('VAPID_PRIVATE_KEY='.$keys['privateKey']);
        $this->line('VAPID_SUBJECT='.config('app.url'));
        $this->newLine();
        $this->warn('Do this once only. Never make new keys once they are in use, and keep the private key secret.');

        return self::SUCCESS;
    }
}
