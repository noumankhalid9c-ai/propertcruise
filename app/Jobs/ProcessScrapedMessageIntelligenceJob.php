<?php

namespace App\Jobs;

use App\Models\ScraperMessage;
use App\Services\Intelligence\PropertyIntelligencePipelineService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessScrapedMessageIntelligenceJob implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $tries = 3;

    public int $uniqueFor = 120;

    public function __construct(public int $scraperMessageId) {}

    public function uniqueId(): string
    {
        return 'intel_msg_' . $this->scraperMessageId;
    }

    public function handle(PropertyIntelligencePipelineService $pipeline): void
    {
        $message = ScraperMessage::find($this->scraperMessageId);
        if ($message) {
            $pipeline->processMessage($message);
        }
    }
}
