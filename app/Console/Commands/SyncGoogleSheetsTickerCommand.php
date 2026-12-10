<?php

namespace App\Console\Commands;

use App\Services\Ticker\GoogleSheetsTickerService;
use Illuminate\Console\Command;

class SyncGoogleSheetsTickerCommand extends Command
{
    protected $signature = 'ticker:sync {--force : Force database update even if spreadsheet hash is unchanged}';

    protected $description = 'Synchronize live slides from the configured Google Spreadsheet';

    public function handle(GoogleSheetsTickerService $service): int
    {
        $this->info('Starting Google Sheets ticker synchronization...');
        $setting = $service->syncNow(null, (bool) $this->option('force'));

        if ($setting->last_sync_status === 'success') {
            $this->info("Synced {$setting->last_synced_count} slides from tab [{$setting->worksheet_name}].");
            return self::SUCCESS;
        }

        $this->error('Sync failed: ' . ($setting->last_sync_error ?? 'Unknown error'));
        return self::FAILURE;
    }
}
