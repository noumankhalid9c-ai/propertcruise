<?php

namespace App\Jobs;

use App\Services\Inventory\GoogleSheetsInventoryService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncInventoryBankJob implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $uniqueFor = 60;

    public function __construct(
        public bool $force = false,
        public ?int $triggeredByUserId = null
    ) {}

    public function handle(GoogleSheetsInventoryService $inventoryService): void
    {
        $inventoryService->syncNow(null, $this->force, $this->triggeredByUserId);
    }
}
