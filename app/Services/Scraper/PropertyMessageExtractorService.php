<?php

namespace App\Services\Scraper;

use App\Models\ScraperBatch;
use App\Models\ScraperExtractedProperty;
use App\Models\ScraperMessage;
use App\Services\PropertyCruise\Parser\DealerMessageParser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class PropertyMessageExtractorService
{
    /**
     * Split raw pasted WhatsApp text into individual dealer messages using ---------- separator.
     *
     * @return array<int, string>
     */
    public function splitMessages(string $rawInput): array
    {
        $regex = config('property_cruise_parser.message_separator_regex', '/^[\t ]*(?:\\\\?###|-{3,})[\t ]*$/m');
        $parts = preg_split($regex, str_replace(["\r\n", "\r"], "\n", $rawInput)) ?: [];
        $messages = [];

        foreach ($parts as $part) {
            $trimmed = trim($part);
            if ($trimmed !== '') {
                $messages[] = $trimmed;
            }
        }

        return $messages;
    }

    /**
     * Process a batch of raw WhatsApp text, persist ScraperMessage + ScraperExtractedProperty rows.
     *
     * @return array{batch_uuid: string, messages: array<int, ScraperMessage>}
     */
    public function processBatch(string $rawInput, ?int $userId = null): array
    {
        $chunks = $this->splitMessages($rawInput);
        $batchUuid = (string) Str::uuid();
        $batch = ScraperBatch::create([
            'user_id' => $userId,
            'batch_reference' => 'SCR-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5)),
            'batch_uuid' => $batchUuid,
            'raw_content' => $rawInput,
            'total_messages' => count($chunks),
            'total_properties' => 0,
            'extraction_status' => 'processing',
        ]);

        $savedMessages = [];
        $totalProps = 0;
        $needsReview = false;

        foreach ($chunks as $idx => $rawMessage) {
            $msg = $this->extractAndStoreMessage($rawMessage, $batch, $idx + 1, $userId);
            $savedMessages[] = $msg;
            $totalProps += (int) $msg->extracted_count;
            if ($msg->status === 'needs_review') {
                $needsReview = true;
            }
        }

        $batch->update([
            'total_properties' => $totalProps,
            'extraction_status' => $needsReview ? 'needs_review' : 'completed',
        ]);

        return [
            'batch' => $batch->fresh(),
            'batch_uuid' => $batchUuid,
            'messages' => $savedMessages,
        ];
    }

    /**
     * Save raw messages as drafts without running extraction yet.
     *
     * @return array{batch: ScraperBatch, batch_uuid: string, messages: array<int, ScraperMessage>}
     */
    public function saveDraftBatch(string $rawInput, ?int $userId = null): array
    {
        $chunks = $this->splitMessages($rawInput);
        $batchUuid = (string) Str::uuid();
        $batch = ScraperBatch::create([
            'user_id' => $userId,
            'batch_reference' => 'DRF-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5)),
            'batch_uuid' => $batchUuid,
            'raw_content' => $rawInput,
            'total_messages' => count($chunks),
            'total_properties' => 0,
            'extraction_status' => 'draft',
        ]);

        $drafts = [];

        foreach ($chunks as $idx => $rawMessage) {
            $drafts[] = ScraperMessage::create([
                'user_id' => $userId,
                'batch_id' => $batch->id,
                'batch_uuid' => $batchUuid,
                'message_index' => $idx + 1,
                'raw_message' => $rawMessage,
                'status' => 'draft',
                'received_at' => now(),
            ]);
        }

        return [
            'batch' => $batch->fresh(),
            'batch_uuid' => $batchUuid,
            'messages' => $drafts,
        ];
    }

    /**
     * Re-run extraction on an existing ScraperMessage (preserving raw_message).
     */
    public function reExtractMessage(ScraperMessage $message): ScraperMessage
    {
        return DB::transaction(function () use ($message) {
            // Only remove un-saved / un-converted rows when re-extracting
            $message->extractedProperties()
                ->whereNull('inventory_property_id')
                ->whereNull('converted_lead_id')
                ->delete();

            return $this->runExtractionIntoMessage($message);
        });
    }

    protected function extractAndStoreMessage(string $rawMessage, ScraperBatch $batch, int $index, ?int $userId): ScraperMessage
    {
        $message = ScraperMessage::create([
            'user_id' => $userId,
            'batch_id' => $batch->id,
            'batch_uuid' => $batch->batch_uuid,
            'message_index' => $index,
            'raw_message' => $rawMessage,
            'status' => 'draft',
            'received_at' => now(),
        ]);

        return $this->runExtractionIntoMessage($message);
    }

    protected function runExtractionIntoMessage(ScraperMessage $message): ScraperMessage
    {
        $rawMessage = $message->raw_message;
        $engine = 'smart_parser';
        $result = null;
        $errorMsg = null;

        $provider = config('ai.provider', 'auto');
        $geminiKey = config('ai.gemini_api_key');
        $openaiKey = config('ai.openai_api_key');

        try {
            if (($provider === 'gemini' || ($provider === 'auto' && ! empty($geminiKey))) && ! empty($geminiKey)) {
                $result = $this->extractViaGemini($rawMessage, (string) $geminiKey);
                $engine = 'gemini';
            } elseif (($provider === 'openai' || ($provider === 'auto' && ! empty($openaiKey))) && ! empty($openaiKey)) {
                $result = $this->extractViaOpenAI($rawMessage, (string) $openaiKey);
                $engine = 'openai';
            }
        } catch (Throwable $e) {
            $errorMsg = $e->getMessage();
            Log::warning('AI Property Extraction API failed, falling back to smart parser', [
                'message_id' => $message->id,
                'error' => $errorMsg,
            ]);
        }

        if (! is_array($result) || empty($result['properties'])) {
            $result = $this->extractViaSmartParser($rawMessage);
            $engine = 'smart_parser';
        }

        $dealerName = $this->cleanNullable($result['dealer_name'] ?? null);
        $dealerPhone = $this->cleanNullable($result['dealer_phone'] ?? null);
        $estateName = $this->cleanNullable($result['estate_agency'] ?? null);
        $dateReceived = now()->format('d/m/Y');

        $hasNeedsReview = false;
        $createdCount = 0;

        DB::transaction(function () use ($message, $result, $dealerName, $dealerPhone, $estateName, $dateReceived, &$hasNeedsReview, &$createdCount) {
            foreach ($result['properties'] as $prop) {
                $normalized = $this->normalizeExtractedProperty($prop, $dealerName, $dealerPhone, $estateName, $dateReceived);
                if ($normalized['extraction_status'] === 'Needs Review') {
                    $hasNeedsReview = true;
                }

                ScraperExtractedProperty::create(array_merge($normalized, [
                    'batch_id' => $message->batch_id,
                    'scraper_message_id' => $message->id,
                ]));
                $createdCount++;
            }

            $message->update([
                'status' => $createdCount === 0 ? 'needs_review' : ($hasNeedsReview ? 'needs_review' : 'extracted'),
                'dealer_name' => $dealerName,
                'dealer_phone' => $dealerPhone,
                'estate_name' => $estateName,
                'extracted_count' => $message->extractedProperties()->count(),
                'extraction_engine' => $message->extraction_engine ?: null,
            ]);
        });

        $message->update([
            'extraction_engine' => $engine,
            'extraction_error' => $errorMsg,
        ]);

        return $message->fresh('extractedProperties');
    }

    /**
     * Call Google Gemini API with structured JSON output.
     *
     * @return array<string, mixed>
     */
    protected function extractViaGemini(string $rawMessage, string $apiKey): array
    {
        $model = config('ai.gemini_model', 'gemini-2.0-flash');
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . urlencode($apiKey);

        $http = Http::timeout(30);
        if (! filter_var(config('ai.verify_ssl', true), FILTER_VALIDATE_BOOLEAN)) {
            $http = $http->withoutVerifying();
        }

        $response = $http->post($url, [
            'contents' => [
                ['parts' => [['text' => $this->buildAiPrompt($rawMessage)]]],
            ],
            'generationConfig' => [
                'temperature' => 0.1,
                'responseMimeType' => 'application/json',
            ],
        ]);

        if (! $response->successful()) {
            throw new \RuntimeException('Gemini HTTP ' . $response->status() . ': ' . $response->body());
        }

        $text = $response->json('candidates.0.content.parts.0.text');
        $decoded = json_decode((string) $text, true);

        if (! is_array($decoded) || ! isset($decoded['properties'])) {
            throw new \RuntimeException('Invalid JSON structure from Gemini API.');
        }

        return $decoded;
    }

    /**
     * Call OpenAI API with JSON object mode.
     *
     * @return array<string, mixed>
     */
    protected function extractViaOpenAI(string $rawMessage, string $apiKey): array
    {
        $model = config('ai.openai_model', 'gpt-4o-mini');
        $http = Http::timeout(30)->withToken($apiKey);
        if (! filter_var(config('ai.verify_ssl', true), FILTER_VALIDATE_BOOLEAN)) {
            $http = $http->withoutVerifying();
        }

        $response = $http->post('https://api.openai.com/v1/chat/completions', [
            'model' => $model,
            'temperature' => 0.1,
            'response_format' => ['type' => 'json_object'],
            'messages' => [
                ['role' => 'system', 'content' => 'You are an expert Pakistani real estate data extraction engine. Return strict JSON only.'],
                ['role' => 'user', 'content' => $this->buildAiPrompt($rawMessage)],
            ],
        ]);

        if (! $response->successful()) {
            throw new \RuntimeException('OpenAI HTTP ' . $response->status() . ': ' . $response->body());
        }

        $text = $response->json('choices.0.message.content');
        $decoded = json_decode((string) $text, true);

        if (! is_array($decoded) || ! isset($decoded['properties'])) {
            throw new \RuntimeException('Invalid JSON structure from OpenAI API.');
        }

        return $decoded;
    }

    protected function buildAiPrompt(string $rawMessage): string
    {
        return <<<PROMPT
Extract structured real estate property inventory from this single WhatsApp dealer message.
Rules:
1. Never invent missing values. Use null for missing strings/numbers, and "Unknown" for unknown possession/ndc_status.
2. Preserve exact plot identifiers like "3677/9", "1244+45", "2568+2569". If it's a pair (e.g. 1244+45), also set property_pair to "1244+45".
3. Identify dealer_name, dealer_phone, and estate_agency if present anywhere in the message.
4. Track project/phase sections (e.g., Phase 6, Phase 7, Phase 8, DHA 9 Prism, DHA 9 Town, Broadway Commercial, Ex Park View).
5. Return ONLY JSON matching this schema:
{
  "dealer_name": "string|null",
  "dealer_phone": "string|null",
  "estate_agency": "string|null",
  "properties": [
    {
      "project": "string|null",
      "phase": "string|null",
      "block": "string|null",
      "plot_number": "string|null",
      "property_pair": "string|null",
      "size": "string|null",
      "property_type": "Residential|Commercial|Unknown",
      "demand": number|null,
      "demand_unit": "Lac|Crore|null",
      "corner": "Corner|null",
      "facing": "string|null",
      "road_width": "string|null",
      "possession": "Available|Non-possession|Unknown",
      "ndc_status": "Ready|Apply|Unknown",
      "documents": "string|null",
      "remarks": "string|null",
      "source_line": "string"
    }
  ]
}

Message:
{$rawMessage}
PROMPT;
    }

    /**
     * Intelligent deterministic parser for Pakistani real-estate WhatsApp messages.
     * Handles unstructured formats, emojis, Hinglish/Urdu terms, multi-section headers, and pair plots.
     *
     * @return array<string, mixed>
     */
    public function extractViaSmartParser(string $rawMessage): array
    {
        // 1. Run v1.3 DealerMessageParser (DhaReferenceData + SingleDealerMessageParser)
        $v13 = app(DealerMessageParser::class)->parse($rawMessage);
        $v13Msg = $v13['messages'][0] ?? null;

        $lines = preg_split('/\r\n|\r|\n/', $rawMessage) ?: [];
        $dealerInfo = $this->detectDealerInfo($lines);

        if ($v13Msg) {
            if (! empty($v13Msg['dealer']['name'])) {
                $cleanName = trim(preg_replace('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}\x{200D}\x{FE0F}]/u', '', (string) $v13Msg['dealer']['name']) ?? '');
                if ($cleanName !== '') {
                    $dealerInfo['dealer_name'] = $cleanName;
                }
            }
            if (! empty($v13Msg['dealer']['phone'])) {
                $dealerInfo['dealer_phone'] = $v13Msg['dealer']['phone'];
            }
            if (! empty($v13Msg['dealer']['estate_name'])) {
                $dealerInfo['estate_agency'] = $v13Msg['dealer']['estate_name'];
            }
        }

        $properties = [];
        $coveredPlots = [];

        foreach (($v13['inventory'] ?? []) as $row) {
            $plot = $row['Plot No.'] ?? null;
            $block = $row['Block'] ?? null;
            $phaseNum = $row['Phase'] ?? null;
            $subProj = $row['_meta']['sub_project'] ?? null;
            $cornerRoad = (string) ($row['Corner/Road'] ?? '');
            $remarksStr = (string) ($row['Remarks'] ?? '');

            if ($plot) {
                $coveredPlots[strtoupper(($block ?? '') . ':' . $plot)] = true;
            }

            $properties[] = [
                'project' => $subProj ? ($subProj === 'Prism' ? 'DHA 9 Prism' : ($subProj === 'Town' ? 'DHA 9 Town' : $subProj)) : 'DHA',
                'phase' => $phaseNum ? ('Phase ' . $phaseNum) : null,
                'block' => $block,
                'plot_number' => $plot,
                'property_pair' => ($plot && str_contains($plot, '+')) ? $plot : null,
                'size' => $row['Size'] ? $this->formatSize((string) $row['Size']) : null,
                'property_type' => stripos($remarksStr, 'Commercial') !== false || stripos((string) $subProj, 'Broadway') !== false || stripos((string) $subProj, 'CBW') !== false ? 'Commercial' : 'Residential',
                'demand' => $row['Demand'],
                'demand_unit' => $row['Demand'] !== null ? 'Lac' : null,
                'corner' => stripos($cornerRoad, 'Corner') !== false ? 'Corner' : null,
                'facing' => stripos($cornerRoad, 'Park Facing') !== false ? 'Park Facing' : (stripos($cornerRoad, 'Near Park') !== false ? 'Near Park' : null),
                'park_facing' => stripos($cornerRoad, 'Park Facing') !== false,
                'road_facing' => stripos($cornerRoad, 'Road') !== false,
                'two_side_open' => false,
                'road_width' => preg_match('/(\d{2,3})FT/i', $cornerRoad, $rm) ? ($rm[1] . ' FT') : null,
                'possession' => stripos($remarksStr, 'Non possession') !== false ? 'Non-possession' : (stripos($remarksStr, 'Possession') !== false ? 'Available' : 'Unknown'),
                'ndc_status' => stripos($remarksStr, 'NDC') !== false ? 'Ready' : 'Unknown',
                'transfer_status' => 'Unknown',
                'documents' => stripos($remarksStr, 'Paper') !== false ? 'Paper available' : (stripos($remarksStr, 'Affidavit') !== false ? 'Affidavit' : null),
                'remarks' => $remarksStr !== '' ? $remarksStr : null,
                'source_line' => trim(($block ?? '') . ' ' . ($plot ?? '') . ' @ ' . ($row['Demand'] ?? '')),
            ];
        }

        // 2. Fallback pass for non-standard lines (e.g. "T (3 kanal 17marla Tow side open) @ 3250 Lac" or Block header inheritance)
        $currentProject = 'DHA';
        $currentPhase = $v13Msg['phase'] ? ('Phase ' . $v13Msg['phase']) : null;
        $currentBlock = null;
        $currentPropertyType = 'Residential';

        foreach ($lines as $rawLine) {
            $line = trim(preg_replace('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}\x{200D}\x{FE0F}]/u', ' ', $rawLine) ?? $rawLine);
            $line = preg_replace('/^(?:\d+[.)]\s*|[*•●▪\-]+\s+)/', '', $line) ?? $line;
            $line = trim(preg_replace('/\s+/', ' ', $line) ?? $line);

            if ($line === '' || mb_strlen($line) < 2) {
                continue;
            }
            if ($this->isContactOrGreetingLine($line, $dealerInfo)) {
                continue;
            }
            if ($this->isSectionHeader($line, $currentProject, $currentPhase, $currentBlock, $currentPropertyType)) {
                continue;
            }

            $segments = [$line];
            if (str_contains($line, '|') || str_contains($line, ';')) {
                $segments = array_values(array_filter(array_map('trim', preg_split('/[|;]+/', $line) ?: [])));
            } elseif (substr_count($line, '@') >= 2 || substr_count($line, '=') >= 2) {
                $segments = array_values(array_filter(array_map('trim', explode(',', $line))));
            }

            foreach ($segments as $segment) {
                $parsed = $this->parsePropertyLine($segment, $currentProject, $currentPhase, $currentBlock, $currentPropertyType);
                if ($parsed !== null) {
                    $key = strtoupper(($parsed['block'] ?? '') . ':' . ($parsed['plot_number'] ?? ''));
                    if ($parsed['plot_number'] && isset($coveredPlots[$key])) {
                        continue;
                    }
                    $properties[] = $parsed;
                }
            }
        }

        return [
            'dealer_name' => $dealerInfo['dealer_name'],
            'dealer_phone' => $dealerInfo['dealer_phone'],
            'estate_agency' => $dealerInfo['estate_agency'],
            'properties' => $properties,
        ];
    }

    /**
     * @param  array<int, string>  $lines
     * @return array{dealer_name: ?string, dealer_phone: ?string, estate_agency: ?string}
     */
    protected function detectDealerInfo(array $lines): array
    {
        $dealerName = null;
        $dealerPhone = null;
        $estateAgency = null;

        $cleanedLines = array_values(array_map(function ($l) {
            $l = preg_replace('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', ' ', $l) ?? $l;
            return trim(preg_replace('/\s+/', ' ', $l) ?? $l);
        }, $lines));

        foreach ($cleanedLines as $idx => $line) {
            if ($line === '') {
                continue;
            }

            // Detect phone number (supports spaces/dashes like 0321 473 9748 or +92-321-9450484)
            if (! $dealerPhone && preg_match('/(?:\+?92|0092|0)?[\s\-]*(3\d{2}[\s\-]*\d{3}[\s\-]*\d{4})\b/', $line, $m)) {
                $digits = preg_replace('/\D+/', '', $m[0]);
                if (strlen($digits) === 10 && str_starts_with($digits, '3')) {
                    $digits = '0' . $digits;
                }
                $dealerPhone = $digits;

                // If name is on the same line before the phone
                $before = trim(str_replace($m[0], '', $line), " \t:-•|");
                if ($before !== '' && ! preg_match('/\d/', $before) && ! $this->looksLikeGreetingOrProperty($before)) {
                    $dealerName = $dealerName ?: $before;
                } elseif ($idx > 0) {
                    // Check previous non-empty line for dealer name
                    for ($p = $idx - 1; $p >= max(0, $idx - 2); $p--) {
                        $prev = trim($cleanedLines[$p], " \t:-•|");
                        if ($prev === '' || preg_match('/[@=]|lac|crore|\d{2,}/i', $prev)) {
                            continue;
                        }
                        if ($this->looksLikeAgency($prev)) {
                            $estateAgency = $estateAgency ?: $prev;
                            continue;
                        }
                        if (! $this->looksLikeGreetingOrProperty($prev)) {
                            $dealerName = $dealerName ?: $prev;
                            break;
                        }
                    }
                }
            }

            // Explicit estate/agency detection
            if (! $estateAgency && $this->looksLikeAgency($line) && ! preg_match('/[@=]|lac|crore/i', $line)) {
                $estateAgency = $line;
            }

            // Explicit dealer title prefixes anywhere in non-property lines
            if (! $dealerName && preg_match('/^(?:ch|mian|rana|malik|sh|sheikh|haji|syed|sardar|muhammad|mohammad|m\.|contact|dealer|agent)\b[\s:.\-]*(.+)$/i', $line, $nm)) {
                if (! preg_match('/[@=]|lac|crore|phase|block|plot|kanal|marla/i', $line)) {
                    $dealerName = trim($line, " \t:-•|");
                }
            }
        }

        return [
            'dealer_name' => $dealerName,
            'dealer_phone' => $dealerPhone,
            'estate_agency' => $estateAgency,
        ];
    }

    protected function looksLikeAgency(string $line): bool
    {
        return (bool) preg_match('/\b(estate|estates|properties|associates|builders|marketing|dealers|realty|realtors|enterprises)\b/i', $line);
    }

    protected function looksLikeGreetingOrProperty(string $line): bool
    {
        return (bool) preg_match('/\b(alhamdulillah|bismillah|assalam|salam|zatii|zati|biyana|bayana|direct|phase|block|plot|kanal|marla|lac|lacs|crore|commercial|residential|prism|town|park view|broadway)\b/i', $line);
    }

    protected function isContactOrGreetingLine(string $line, array $dealerInfo): bool
    {
        if (preg_match('/^(?:mob|cell|call|ph|phone|wa|w\.a|whatsapp|contact)?[\s:.\-]*(?:\+?92|0092|0)?[\s\-]*3\d{2}[\s\-]*\d{3}[\s\-]*\d{4}$/i', $line)) {
            return true;
        }
        if ($dealerInfo['dealer_name'] && strcasecmp($line, $dealerInfo['dealer_name']) === 0) {
            return true;
        }
        if ($dealerInfo['estate_agency'] && strcasecmp($line, $dealerInfo['estate_agency']) === 0) {
            return true;
        }
        if (preg_match('/^(?:alhamdulillah|bismillah|assalam|jazakallah|thanks|regards)/i', $line) && ! preg_match('/\d/', $line)) {
            return true;
        }

        return false;
    }

    protected function isSectionHeader(string $line, ?string &$project, ?string &$phase, ?string &$block, ?string &$propertyType): bool
    {
        // Only treat as section header if it does NOT contain a price/demand (@ / = / lac / crore)
        if (preg_match('/[@=]|\b(lac|lacs|lakh|crore|cr)\b/i', $line)) {
            return false;
        }

        if (preg_match('/^block[\s\-:]*([A-Z]{1,3})$/i', $line, $bm)) {
            $block = strtoupper($bm[1]);
            return true;
        }

        if (preg_match('/\b(broadway\s*commercial)\b/i', $line)) {
            $project = 'DHA';
            $phase = 'Phase 8';
            $block = null;
            $propertyType = 'Commercial';
            return true;
        }

        if (preg_match('/\b(ex[\s\-]*park\s*view|park\s*view)\b/i', $line)) {
            $project = 'Ex Park View';
            $phase = 'Phase 8';
            $block = null;
            $propertyType = 'Residential';
            return true;
        }

        if (preg_match('/\b(?:dha\s*)?(?:phase\s*)?9\s*prism\b/i', $line)) {
            $project = 'DHA 9 Prism';
            $phase = 'Phase 9 Prism';
            $block = null;
            $propertyType = 'Residential';
            return true;
        }

        if (preg_match('/\b(?:dha\s*)?(?:phase\s*)?9\s*town\b/i', $line)) {
            $project = 'DHA 9 Town';
            $phase = 'Phase 9 Town';
            $block = null;
            $propertyType = 'Residential';
            return true;
        }

        if (preg_match('/^(?:dha\s*)?(?:phase|ph|p)[\s\-]*([0-9]{1,2}[a-z]?)(?:\s+(commercial|residential))?$/i', $line, $m)) {
            $project = 'DHA';
            $phase = 'Phase ' . strtoupper($m[1]);
            $block = null;
            $propertyType = ! empty($m[2]) ? ucfirst(strtolower($m[2])) : 'Residential';
            return true;
        }

        if (preg_match('/^(commercial|residential)$/i', $line, $m)) {
            $propertyType = ucfirst(strtolower($m[1]));
            return true;
        }

        return false;
    }

    /**
     * Parse an individual property line into structured fields.
     *
     * @return array<string, mixed>|null
     */
    protected function parsePropertyLine(string $line, ?string $defaultProject, ?string $defaultPhase, ?string $defaultBlock, ?string $defaultType): ?array
    {
        // Must have at least a block+number, standalone plot+demand, size, or demand indicator
        $hasDemand = (bool) preg_match('/[@=]|\b\d+(?:\.\d+)?\s*(?:lac|lacs|lakh|crore|cr|l)\b|\b(?:demand|rate|price)[\s:]*\d+/i', $line);
        $hasBlockPlot = (bool) preg_match('/\b[A-Z]{1,3}[\s_\-\/]+\d+(?:[\/+]\d+)?\b/i', $line);
        $hasSize = (bool) preg_match('/\b\d+(?:\.\d+)?\s*(?:kanal|marla|k|m)\b/i', $line);

        if (! $hasDemand && ! $hasBlockPlot && ! $hasSize) {
            return null;
        }

        $project = $defaultProject ?: 'DHA';
        $phase = $defaultPhase;
        $propertyType = $defaultType ?: 'Residential';

        // Inline phase/project overrides
        if (preg_match('/\b(?:phase|ph|p)[\s\-]*([0-9]{1,2})\b/i', $line, $pm)) {
            $phase = 'Phase ' . $pm[1];
        }
        if (preg_match('/\b(commercial|cca|plaza|shop|semi[\s\-]*commercial)\b/i', $line)) {
            $propertyType = 'Commercial';
        }

        // Demand & Unit extraction: "@ 3250 Lac", "@65Lacs", "= 225lac", "3.25 Cr", "Demand 325", "325L"
        $demand = null;
        $demandUnit = null;
        if (preg_match('/(?:[@=]\s*)?(\d+(?:\.\d+)?)\s*(lacs?|lakhs?|crores?|cr|l)\b/i', $line, $dm)) {
            $demand = (float) $dm[1];
            $demandUnit = str_starts_with(strtolower($dm[2]), 'c') ? 'Crore' : 'Lac';
        } elseif (preg_match('/(?:[@=]|demand|rate|price)[\s:]*(\d+(?:\.\d+)?)\b/i', $line, $dm)) {
            $demand = (float) $dm[1];
            $demandUnit = 'Lac';
        }

        // Size extraction: "(3 kanal 17marla ...)", "21.5 Marla", "1K", "10M"
        $size = null;
        if (preg_match('/(\d+(?:\.\d+)?\s*kanal(?:\s*\d+(?:\.\d+)?\s*marla)?)/i', $line, $sm)) {
            $size = $this->formatSize($sm[1]);
        } elseif (preg_match('/(\d+(?:\.\d+)?\s*marla)/i', $line, $sm)) {
            $size = $this->formatSize($sm[1]);
        } elseif (preg_match('/\b(\d+(?:\.\d+)?)\s*(k|m)\b/i', $line, $sm)) {
            $unit = strtolower($sm[2]) === 'k' ? 'Kanal' : 'Marla';
            $size = $sm[1] . ' ' . $unit;
        }

        // Block & Plot Number extraction
        // Handles: "V 1244+45", "Y 2568+2569", "Y_5252", "T_3677/9", "T-320", "F/660", "W 88", or inherited block "320 @ 575"
        $block = $defaultBlock;
        $plotNumber = null;
        $propertyPair = null;

        if (preg_match('/\b([A-Z]{1,3})[\s_\-]+(\d+(?:\.\d+)?(?:[\/+]\d+)+|\d+[A-Z]?)\b/i', $line, $bm)) {
            $candidateBlock = strtoupper($bm[1]);
            if (! in_array($candidateBlock, ['PH', 'FT', 'RS', 'NO', 'OF', 'AT'], true)) {
                $block = $candidateBlock;
                $plotNumber = $bm[2];
                if (str_contains($plotNumber, '+')) {
                    $propertyPair = $plotNumber;
                }
            }
        } elseif (preg_match('/\b([A-Z]{1,2})\/(\d+(?:[\/+]\d+)?)\b/i', $line, $bm)) {
            $block = strtoupper($bm[1]);
            $plotNumber = $bm[2];
            if (str_contains($plotNumber, '+')) {
                $propertyPair = $plotNumber;
            }
        } elseif (preg_match('/^([A-Z]{1,3})\s*\(/i', $line, $bm)) {
            $block = strtoupper($bm[1]);
        } elseif (preg_match('/\bblock[\s\-:]*([A-Z]{1,3})\b/i', $line, $bm)) {
            $block = strtoupper($bm[1]);
        } elseif ($defaultBlock && preg_match('/^(?:plot[\s\-:#]*)?(\d+(?:[\/+]\d+)?)\b/i', $line, $pm)) {
            $plotNumber = $pm[1];
            if (str_contains($plotNumber, '+')) {
                $propertyPair = $plotNumber;
            }
        }

        // Corner, Facing, Road Width
        $corner = preg_match('/\bcorner\b/i', $line) ? 'Corner' : null;
        $parkFacing = (bool) preg_match('/\bpark\s*facing\b/i', $line);
        $twoSideOpen = (bool) preg_match('/\b(?:two|tow|2)\s*side\s*open\b/i', $line);
        $roadFacing = (bool) preg_match('/\b(?:main\s*(?:road|boulevard|blvd)|road\s*facing|\d{2,3}\s*(?:ft|feet|\'\s*r))\b/i', $line);

        $facing = null;
        if ($twoSideOpen) {
            $facing = 'Two Side Open';
        } elseif (preg_match('/\b(?:three|3)\s*side\s*open\b/i', $line)) {
            $facing = 'Three Side Open';
        } elseif ($parkFacing) {
            $facing = 'Park Facing';
        } elseif ($roadFacing) {
            $facing = 'Road Facing';
        }

        $roadWidth = null;
        if (preg_match('/\b(\d{2,3})\s*(?:ft|feet|\'\s*r)\b/i', $line, $rm)) {
            $roadWidth = $rm[1] . ' FT';
        }

        // Possession, NDC, Transfer, Documents
        $possession = 'Unknown';
        if (preg_match('/\bnon[\s\-]*poss(?:ession)?\b/i', $line)) {
            $possession = 'Non-possession';
        } elseif (preg_match('/\b(?:poss(?:ession)?|kabza)\b/i', $line)) {
            $possession = 'Available';
        }

        $ndcStatus = 'Unknown';
        if (preg_match('/\bndc\s*(?:ready|clear|ok)\b/i', $line)) {
            $ndcStatus = 'Ready';
        } elseif (preg_match('/\bndc\s*apply\b/i', $line)) {
            $ndcStatus = 'Apply';
        }

        $transferStatus = 'Unknown';
        if (preg_match('/\b(?:ready\s*for\s*transfer|direct\s*transfer|transfer\s*ready)\b/i', $line)) {
            $transferStatus = 'Ready';
        } elseif (preg_match('/\bopen\s*transfer\b/i', $line)) {
            $transferStatus = 'Open Transfer';
        }

        $documents = null;
        if (preg_match('/\b(?:papers\s*available|allotment|transfer\s*letter|files?\s*ready)\b/i', $line, $docm)) {
            $documents = ucfirst(strtolower($docm[0]));
        }

        // Remarks
        $remarksParts = [];
        if (preg_match('/\b(?:zatii|zati)\s*biyana\b/i', $line)) {
            $remarksParts[] = 'Zatii Biyana';
        } elseif (preg_match('/\bbiyana\b/i', $line)) {
            $remarksParts[] = 'Biyana';
        }
        if (preg_match('/\bdirect\b/i', $line)) {
            $remarksParts[] = 'Direct';
        }
        if (preg_match('/\bhot\b/i', $line)) {
            $remarksParts[] = 'Hot';
        }

        return [
            'project' => $project,
            'phase' => $phase,
            'block' => $block,
            'plot_number' => $plotNumber,
            'property_pair' => $propertyPair,
            'size' => $size,
            'property_type' => $propertyType,
            'demand' => $demand,
            'demand_unit' => $demandUnit,
            'corner' => $corner,
            'facing' => $facing,
            'park_facing' => $parkFacing,
            'road_facing' => $roadFacing,
            'two_side_open' => $twoSideOpen,
            'road_width' => $roadWidth,
            'possession' => $possession,
            'ndc_status' => $ndcStatus,
            'transfer_status' => $transferStatus,
            'documents' => $documents,
            'remarks' => ! empty($remarksParts) ? implode(', ', $remarksParts) : null,
            'source_line' => $line,
        ];
    }

    protected function formatSize(string $rawSize): string
    {
        $s = preg_replace('/\s+/', ' ', trim($rawSize)) ?? trim($rawSize);
        $s = preg_replace('/(\d)(kanal|marla)/i', '$1 $2', $s) ?? $s;
        $s = preg_replace_callback('/\b(kanal|marla)\b/i', fn ($m) => ucfirst(strtolower($m[1])), $s) ?? $s;
        return $s;
    }

    /**
     * Normalize extracted row & compute uncertain fields + extraction status.
     *
     * @return array<string, mixed>
     */
    protected function normalizeExtractedProperty(
        array $prop,
        ?string $dealerName,
        ?string $dealerPhone,
        ?string $estateName,
        string $dateReceived
    ): array {
        $phase = $this->cleanNullable($prop['phase'] ?? null);
        $block = $this->cleanNullable($prop['block'] ?? null);
        $plotNumber = $this->cleanNullable($prop['plot_number'] ?? null);
        $propertyPair = $this->cleanNullable($prop['property_pair'] ?? null);
        if (! $propertyPair && $plotNumber && str_contains($plotNumber, '+')) {
            $propertyPair = $plotNumber;
        }

        $demand = isset($prop['demand']) && is_numeric($prop['demand']) ? round((float) $prop['demand'], 2) : null;
        $demandUnit = $this->cleanNullable($prop['demand_unit'] ?? null);
        if ($demand !== null && ! $demandUnit) {
            $demandUnit = 'Lac';
        }

        $size = $this->cleanNullable($prop['size'] ?? null);
        $finalDealerName = $this->cleanNullable($prop['dealer_name'] ?? null) ?? $dealerName;
        $finalDealerPhone = $this->cleanNullable($prop['dealer_phone'] ?? null) ?? $dealerPhone;

        // Expand pair plots into original_data without splitting the record
        $pairPlots = [];
        if ($propertyPair && str_contains($propertyPair, '+')) {
            $segments = array_values(array_filter(array_map('trim', explode('+', $propertyPair))));
            if (count($segments) === 2 && strlen($segments[1]) < strlen($segments[0])) {
                $prefix = substr($segments[0], 0, strlen($segments[0]) - strlen($segments[1]));
                $segments[1] = $prefix . $segments[1];
            }
            $pairPlots = $segments;
        }

        // Confidence scoring & quality control flagging
        $score = 100;
        $uncertain = [];
        if (! $phase) {
            $uncertain[] = 'phase';
            $score -= 20;
        }
        if (! $block) {
            $uncertain[] = 'block';
            $score -= 10;
        }
        if (! $plotNumber && ! $size) {
            $uncertain[] = 'plot_number';
            $score -= 25;
        }
        if ($demand === null) {
            $uncertain[] = 'demand';
            $score -= 25;
        }
        if (! $finalDealerPhone || ! preg_match('/^\d{10,13}$/', preg_replace('/\D+/', '', $finalDealerPhone))) {
            $uncertain[] = 'dealer_phone';
            $score -= 10;
        }
        if (! $finalDealerName) {
            $uncertain[] = 'dealer_name';
            $score -= 10;
        }

        $score = max(10, min(100, $score));
        $confidence = $score >= 80 ? 'High' : ($score >= 55 ? 'Medium' : 'Low');

        $remarks = $this->cleanNullable($prop['remarks'] ?? null);
        $sourceLine = $this->cleanNullable($prop['source_line'] ?? null);
        if (! empty($uncertain) && ! $remarks && $sourceLine) {
            $remarks = $sourceLine;
        }

        return [
            'date_received' => $dateReceived,
            'message_date' => $dateReceived,
            'extraction_date' => now(),
            'project' => $this->cleanNullable($prop['project'] ?? null) ?? 'DHA',
            'phase' => $phase,
            'block' => $block,
            'plot_number' => $plotNumber,
            'property_pair' => $propertyPair,
            'size' => $size,
            'property_type' => $this->cleanNullable($prop['property_type'] ?? null) ?? 'Residential',
            'demand' => $demand,
            'demand_unit' => $demandUnit,
            'corner' => $this->cleanNullable($prop['corner'] ?? null),
            'facing' => $this->cleanNullable($prop['facing'] ?? null),
            'park_facing' => (bool) ($prop['park_facing'] ?? false),
            'road_facing' => (bool) ($prop['road_facing'] ?? false),
            'two_side_open' => (bool) ($prop['two_side_open'] ?? false),
            'road_width' => $this->cleanNullable($prop['road_width'] ?? null),
            'possession' => $this->cleanNullable($prop['possession'] ?? null) ?? 'Unknown',
            'ndc_status' => $this->cleanNullable($prop['ndc_status'] ?? null) ?? 'Unknown',
            'transfer_status' => $this->cleanNullable($prop['transfer_status'] ?? null) ?? 'Unknown',
            'documents' => $this->cleanNullable($prop['documents'] ?? null),
            'dealer_name' => $finalDealerName,
            'dealer_phone' => $finalDealerPhone,
            'estate_agency' => $this->cleanNullable($prop['estate_agency'] ?? null) ?? $estateName,
            'remarks' => $remarks,
            'source_line' => $sourceLine,
            'original_data' => [
                'raw_extracted' => $prop,
                'pair_plots' => $pairPlots,
            ],
            'extraction_status' => empty($uncertain) ? 'Extracted' : 'Needs Review',
            'extraction_confidence' => $confidence,
            'confidence_score' => $score,
            'uncertain_fields' => $uncertain,
            'is_verified' => false,
            'inventory_conversion_status' => 'Not Converted',
        ];
    }

    protected function cleanNullable(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim((string) $value);
        return ($trimmed === '' || $trimmed === '-' || strtolower($trimmed) === 'null') ? null : $trimmed;
    }
}
