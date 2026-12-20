<?php

namespace App\Services\PropertyCruise\Parser;

use Carbon\Carbon;

class DealerMessageParser
{
    public function __construct(
        private readonly DhaReferenceData $reference,
        private readonly SingleDealerMessageParser $singleMessageParser,
    ) {}

    public function parse(string $rawText): array
    {
        $messages = $this->splitMessages($rawText);
        $parsedMessages = [];
        $allRows = [];

        foreach ($messages as $index => $messageText) {
            if (trim($messageText) === '') {
                continue;
            }

            $parsed = $this->singleMessageParser->parse($messageText);
            $parsed['message_index'] = count($parsedMessages) + 1;
            $parsedMessages[] = $parsed;

            foreach ($parsed['inventory'] as $row) {
                $allRows[] = $row;
            }
        }

        return [
            'parser_version' => '1.2.0',
            'timezone' => config('property_cruise_parser.timezone', 'Asia/Karachi'),
            'message_separator' => '\\###, ###, or --- (standalone line)',
            'message_count' => count($parsedMessages),
            'inventory_count' => count($allRows),
            'review_required' => collect($parsedMessages)->contains(fn ($m) => $m['review_required']),
            'messages' => $parsedMessages,
            'inventory' => $allRows,
        ];
    }

    private function splitMessages(string $rawText): array
    {
        $regex = config('property_cruise_parser.message_separator_regex', '/^[\t ]*(?:\\\\?###|---)[\t ]*$/m');
        // Split only on a complete separator line, never on hyphens embedded in plot numbers/text.
        return preg_split($regex, str_replace(["\r\n", "\r"], "\n", $rawText)) ?: [];
    }
}
