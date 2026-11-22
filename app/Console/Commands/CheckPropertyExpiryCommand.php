<?php

namespace App\Console\Commands;

use App\Services\Marketplace\PropertyExpiryService;
use Illuminate\Console\Command;

class CheckPropertyExpiryCommand extends Command
{
    protected $signature = 'properties:check-expiry';
    protected $description = 'Scan properties, mark expired listings, and dispatch owner notifications';

    public function handle(PropertyExpiryService $service): int
    {
        $this->info('Scanning properties for expiration...');

        $expiredCount = $service->checkAndExpireProperties();

        $this->info("Completed. {$expiredCount} properties expired.");

        return Command::SUCCESS;
    }
}

