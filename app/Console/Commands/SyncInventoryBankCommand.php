<?php

namespace App\Console\Commands;

use App\Services\Inventory\GoogleSheetsInventoryService;
use Illuminate\Console\Command;

class SyncInventoryBankCommand extends Command
{
    protected $signature = 'inventory:sync {--force : Force re-sync all rows regardless of hash}';

    protected $description = 'Synchronize Super Admin Inventory Bank from Google Sheets';

    public function handle(GoogleSheetsInventoryService $inventoryService): int
    {
        $state = $inventoryService->syncNow(null, (bool) $this->option('force'));

        if ($state->sync_status === 'failed') {
            $this->error('Inventory sync failed: ' . $state->last_sync_error);
            return self::FAILURE;
        }

        $this->info("Synced {$state->total_synced_count} inventory records (+{$state->last_added_count} added, {$state->last_updated_count} updated, {$state->last_deleted_count} removed).");
        return self::SUCCESS;
    }
}
