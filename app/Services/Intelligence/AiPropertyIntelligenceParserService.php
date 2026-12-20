<?php

namespace App\Services\Intelligence;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class AiPropertyIntelligenceParserService
{
    /**
     * Pure extraction: returns structured JSON payload without touching DB or business rules.
     *
     * @return array{engine: string, properties: array<int, array<string, mixed>>, error: ?string}
     */
    public function parse(string $rawMessage): array
    {
        $provider = config('ai.provider', 'auto');
        $geminiKey = config('ai.gemini_api_key');
        $openaiKey = config('ai.openai_api_key');
        $error = null;

        try {
            if (($provider === 'gemini' || ($provider === 'auto' && ! empty($geminiKey))) && ! empty($geminiKey)) {
                $props = $this->parseViaGemini($rawMessage, (string) $geminiKey);
                return ['engine' => 'gemini', 'properties' => $props, 'error' => null];
            }

            if (($provider === 'openai' || ($provider === 'auto' && ! empty($openaiKey))) && ! empty($openaiKey)) {
                $props = $this->parseViaOpenAI($rawMessage, (string) $openaiKey);
                return ['engine' => 'openai', 'properties' => $props, 'error' => null];
            }
        } catch (Throwable $e) {
            $error = $e->getMessage();
            Log::warning('AI Intelligence Parser failed, falling back to deterministic parser', ['error' => $error]);
        }

        return [
            'engine' => 'smart_parser',
            'properties' => $this->parseDeterministically($rawMessage),
            'error' => $error,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function parseViaGemini(string $rawMessage, string $apiKey): array
    {
        $model = config('ai.gemini_model', 'gemini-2.0-flash');
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . urlencode($apiKey);

        $http = Http::timeout(30);
        if (! filter_var(config('ai.verify_ssl', true), FILTER_VALIDATE_BOOLEAN)) {
            $http = $http->withoutVerifying();
        }

        $res = $http->post($url, [
            'contents' => [['parts' => [['text' => $this->buildPrompt($rawMessage)]]]],
            'generationConfig' => ['temperature' => 0.1, 'responseMimeType' => 'application/json'],
        ]);

        if (! $res->successful()) {
            throw new \RuntimeException('Gemini HTTP ' . $res->status());
        }

        $decoded = json_decode((string) $res->json('candidates.0.content.parts.0.text'), true);
        if (! is_array($decoded) || ! isset($decoded['properties']) || ! is_array($decoded['properties'])) {
            throw new \RuntimeException('Invalid Gemini JSON schema.');
        }

        return $decoded['properties'];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function parseViaOpenAI(string $rawMessage, string $apiKey): array
    {
        $model = config('ai.openai_model', 'gpt-4o-mini');
        $http = Http::timeout(30)->withToken($apiKey);
        if (! filter_var(config('ai.verify_ssl', true), FILTER_VALIDATE_BOOLEAN)) {
            $http = $http->withoutVerifying();
        }

        $res = $http->post('https://api.openai.com/v1/chat/completions', [
            'model' => $model,
            'temperature' => 0.1,
            'response_format' => ['type' => 'json_object'],
            'messages' => [
                ['role' => 'system', 'content' => 'Extract global real estate listings into strict JSON. Never invent missing data.'],
                ['role' => 'user', 'content' => $this->buildPrompt($rawMessage)],
            ],
        ]);

        if (! $res->successful()) {
            throw new \RuntimeException('OpenAI HTTP ' . $res->status());
        }

        $decoded = json_decode((string) $res->json('choices.0.message.content'), true);
        if (! is_array($decoded) || ! isset($decoded['properties']) || ! is_array($decoded['properties'])) {
            throw new \RuntimeException('Invalid OpenAI JSON schema.');
        }

        return $decoded['properties'];
    }

    protected function buildPrompt(string $rawMessage): string
    {
        return <<<PROMPT
Extract all property listings from this real estate message.
Rules:
1. Never invent missing information. Keep unknown values null.
2. Never guess an ambiguous block.
3. Preserve original plot number exactly (e.g. "3601/18", "1244+45", "Y-3601/18").
4. Separate size from plot number.
5. Preserve original_price_text, numeric_amount, price_unit (Lac, Crore, Thousand, Million, Billion), currency (PKR, AED, USD, etc.).
6. Support multiple phases and multiple agents in one message.
7. Return ONLY JSON: {"properties":[{
  "location":{"country":null,"state":null,"city":null,"society":null,"phase":null,"block":null,"sector":null},
  "property":{"plot_number":null,"property_type":"Plot","size_value":null,"size_unit":null,"size_raw":null,"intent":"sale","is_corner":false,"possession_status":"unknown","road_width":null,"park_facing":false,"mosque_facing":false,"main_road_facing":false,"extra_features":[]},
  "price":{"original_price_text":null,"numeric_amount":null,"price_unit":null,"currency":null},
  "contact":{"agent_name":null,"phone":null,"whatsapp":null,"agency_name":null},
  "source_evidence":"exact line"
}]}

Message:
{$rawMessage}
PROMPT;
    }

    /**
     * Deterministic multi-region parser supporting Pakistan, UAE, and international real estate formats.
     *
     * @return array<int, array<string, mixed>>
     */
    public function parseDeterministically(string $rawMessage): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $rawMessage) ?: [];
        $defaultAgent = $this->extractMessageContact($lines);

        $ctx = [
            'country' => null,
            'state' => null,
            'city' => null,
            'society' => null,
            'phase' => null,
            'block' => null,
            'sector' => null,
            'intent' => 'sale',
            'currency' => null,
        ];

        // Infer default country/city only when explicitly mentioned anywhere in message
        if (preg_match('/\b(dubai|uae|abu\s*dhabi|sharjah|aed|dirham)\b/i', $rawMessage)) {
            $ctx['country'] = 'United Arab Emirates';
            $ctx['city'] = preg_match('/\babu\s*dhabi\b/i', $rawMessage) ? 'Abu Dhabi' : 'Dubai';
            $ctx['currency'] = 'AED';
        } elseif (preg_match('/\b(dha|bahria|lahore|karachi|islamabad|punjab|pakistan|lac|lacs|crore|marla|kanal|pkr)\b/i', $rawMessage)) {
            $ctx['country'] = 'Pakistan';
            $ctx['state'] = preg_match('/\b(dha|lahore|bahria)\b/i', $rawMessage) ? 'Punjab' : null;
            $ctx['city'] = preg_match('/\bkarachi\b/i', $rawMessage) ? 'Karachi' : (preg_match('/\bislamabad\b/i', $rawMessage) ? 'Islamabad' : 'Lahore');
            $ctx['currency'] = 'PKR';
        }

        $results = [];
        $activeAgent = $defaultAgent;

        foreach ($lines as $rawLine) {
            $line = trim(preg_replace('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}\x{200D}\x{FE0F}]/u', ' ', $rawLine) ?? $rawLine);
            $line = trim(preg_replace('/\s+/', ' ', $line) ?? $line);
            if ($line === '' || mb_strlen($line) < 3) {
                continue;
            }

            // Inline agent switch if a new phone appears mid-message
            if (preg_match('/(?:\+?92|0092|\+?971|0)?[\s\-]*(3\d{2}[\s\-]*\d{3}[\s\-]*\d{4}|5\d[\s\-]*\d{7})\b/', $line, $pm) && ! preg_match('/[@=]|\b(lac|crore|million|aed|pkr)\b/i', $line)) {
                $activeAgent = [
                    'agent_name' => $this->extractNameFromLine($line, $pm[0]) ?: $activeAgent['agent_name'],
                    'phone' => $this->cleanPhoneRaw($pm[0]),
                    'whatsapp' => $this->cleanPhoneRaw($pm[0]),
                    'agency_name' => $activeAgent['agency_name'],
                ];
                continue;
            }

            // Section headers: "DHA Phase 7", "DHA 7", "Bahria Town Sector C", "Downtown Dubai"
            if ($this->updateContextFromHeader($line, $ctx)) {
                continue;
            }

            $parsed = $this->parseLine($line, $ctx, $activeAgent);
            if ($parsed !== null) {
                $results[] = $parsed;
            }
        }

        return $results;
    }

    protected function updateContextFromHeader(string $line, array &$ctx): bool
    {
        if (preg_match('/[@=]|\b(lac|lacs|crore|cr|million|billion|aed|usd|pkr)\b/i', $line)) {
            return false;
        }

        $matched = false;
        if (preg_match('/\b(dha|defence)\b/i', $line)) {
            $ctx['society'] = 'DHA';
            $matched = true;
        } elseif (preg_match('/\b(bahria\s*town|bahria)\b/i', $line)) {
            $ctx['society'] = 'Bahria Town';
            $matched = true;
        } elseif (preg_match('/\b(downtown\s*dubai|dubai\s*marina|palm\s*jumeirah)\b/i', $line, $sm)) {
            $ctx['society'] = ucwords(strtolower($sm[1]));
            $matched = true;
        }

        if (preg_match('/\b(?:phase|ph)\s*([0-9]{1,2}[a-z]?(?:\s*(?:prism|town))?)\b/i', $line, $pm)) {
            $ctx['phase'] = 'Phase ' . ucwords(strtolower(trim($pm[1])));
            $ctx['block'] = null;
            $matched = true;
        } elseif (preg_match('/\bdha\s+([0-9]{1,2})\b/i', $line, $pm)) {
            $ctx['society'] = 'DHA';
            $ctx['phase'] = 'Phase ' . $pm[1];
            $ctx['block'] = null;
            $matched = true;
        }

        if (preg_match('/\bsector\s*([A-Z0-9]+)\b/i', $line, $sec)) {
            $ctx['sector'] = 'Sector ' . strtoupper($sec[1]);
            $matched = true;
        }

        if (preg_match('/^block[\s\-:]*([A-Z]{1,3})$/i', $line, $bm)) {
            $ctx['block'] = strtoupper($bm[1]);
            $matched = true;
        }

        if (preg_match('/\b(wanted|required|looking\s*for)\b/i', $line) && ! preg_match('/\d{2,}/', $line)) {
            $ctx['intent'] = 'wanted';
            $matched = true;
        } elseif (preg_match('/\b(for\s*rent|rental)\b/i', $line) && ! preg_match('/\d{2,}/', $line)) {
            $ctx['intent'] = 'rent';
            $matched = true;
        }

        return $matched;
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function parseLine(string $line, array $ctx, array $agent): ?array
    {
        $hasDemand = (bool) preg_match('/[@=]|\b\d+(?:\.\d+)?\s*(?:lac|lacs|lakh|crore|cr|million|billion|thousand|aed|usd|pkr)\b/i', $line);
        $hasPlot = (bool) preg_match('/\b[A-Z]{1,3}[\s_\-\/]+\d+(?:[\/+]\d+)?\b/i', $line);
        $hasSize = (bool) preg_match('/\b\d+(?:\.\d+)?\s*(?:kanal|marla|sqft|sq\s*ft|sqyd|sq\s*yd|k|m)\b/i', $line);

        if (! $hasDemand && ! $hasPlot && ! $hasSize) {
            return null;
        }

        $loc = [
            'country' => $ctx['country'],
            'state' => $ctx['state'],
            'city' => $ctx['city'],
            'society' => $ctx['society'],
            'phase' => $ctx['phase'],
            'block' => $ctx['block'],
            'sector' => $ctx['sector'],
        ];

        // Inline location overrides
        if (preg_match('/\b(?:dha)\s*(?:phase|ph)?\s*([0-9]{1,2})\b/i', $line, $m)) {
            $loc['society'] = 'DHA';
            $loc['phase'] = 'Phase ' . $m[1];
        }

        // Plot & Block extraction (e.g. "Y-3601/18", "U-1290/15", "X-1552/58", "Y Block Plot 3601/18")
        $plotNumber = null;
        if (preg_match('/\b([A-Z]{1,3})\s+Block\s+(?:Plot\s*)?(\d+(?:[\/+]\d+)?)\b/i', $line, $bm)) {
            $loc['block'] = strtoupper($bm[1]);
            $plotNumber = $bm[2];
        } elseif (preg_match('/\b([A-Z]{1,3})[\s_\-]+(\d+(?:\.\d+)?(?:[\/+]\d+)+|\d+[A-Z]?)\b/i', $line, $bm)) {
            $cand = strtoupper($bm[1]);
            if (! in_array($cand, ['PH', 'FT', 'RS', 'NO', 'OF', 'AT'], true)) {
                $loc['block'] = $cand;
                $plotNumber = $bm[2];
            }
        }

        // Size separation
        $sizeValue = null;
        $sizeUnit = null;
        $sizeRaw = null;
        if (preg_match('/(\d+(?:\.\d+)?)\s*(kanal|marla|sqft|sq\s*ft|sqyd|sq\s*yd|k|m)\b/i', $line, $sm)) {
            $sizeValue = (float) $sm[1];
            $u = strtolower(str_replace(' ', '', $sm[2]));
            $sizeUnit = match ($u) {
                'k', 'kanal' => 'Kanal',
                'm', 'marla' => 'Marla',
                'sqft' => 'SqFt',
                'sqyd' => 'SqYd',
                default => ucfirst($u),
            };
            $sizeRaw = $sizeValue . ' ' . $sizeUnit;
        }

        // Price extraction (preserve original text, never guess unit)
        $origPrice = null;
        $numAmount = null;
        $priceUnit = null;
        $currency = $ctx['currency'] ?? 'PKR';
        if (preg_match('/\b(aed|usd|pkr|gbp)\b/i', $line, $cm)) {
            $currency = strtoupper($cm[1]);
        }

        if (preg_match('/(?:[@=]|demand|price)?\s*(\d+(?:\.\d+)?)\s*(lacs?|lakhs?|crores?|cr|millions?|billions?|thousands?)\b/i', $line, $pm)) {
            $origPrice = trim($pm[1] . ' ' . $pm[2]);
            $numAmount = (float) $pm[1];
            $priceUnit = ucfirst(strtolower($pm[2]));
        } elseif (preg_match('/[@=]\s*(\d+(?:\.\d+)?)\b/', $line, $pm)) {
            $origPrice = $pm[1];
            $numAmount = (float) $pm[1];
            $priceUnit = null; // Unknown unit flagged for PriceNormalizationService
        }

        // Intent
        $intent = $ctx['intent'] ?? 'sale';
        if (preg_match('/\b(wanted|required|chahiye)\b/i', $line) && ! preg_match('/offer\s*required/i', $line)) {
            $intent = 'wanted';
        } elseif (preg_match('/\b(for\s*rent|rent|kiraya)\b/i', $line)) {
            $intent = 'rent';
        }

        // Property Type
        $propType = 'Plot';
        if (preg_match('/\b(commercial|shop|plaza|office|cca)\b/i', $line)) {
            $propType = 'Commercial';
        } elseif (preg_match('/\b(house|villa|kothi|bungalow|home)\b/i', $line)) {
            $propType = 'House';
        } elseif (preg_match('/\b(apartment|flat)\b/i', $line)) {
            $propType = 'Apartment';
        }

        // Features
        $possession = 'unknown';
        if (preg_match('/\bnon[\s\-]*poss(?:ession)?\b/i', $line)) {
            $possession = 'non_possession';
        } elseif (preg_match('/\b(poss(?:ession)?|kabza)\b/i', $line)) {
            $possession = 'possession';
        }

        $roadWidth = null;
        if (preg_match('/\b(\d{2,3})\s*(?:ft|feet)\b/i', $line, $rw)) {
            $roadWidth = $rw[1] . ' FT';
        }

        return [
            'location' => $loc,
            'property' => [
                'plot_number' => $plotNumber,
                'property_type' => $propType,
                'size_value' => $sizeValue,
                'size_unit' => $sizeUnit,
                'size_raw' => $sizeRaw,
                'intent' => $intent,
                'is_corner' => (bool) preg_match('/\bcorner\b/i', $line),
                'possession_status' => $possession,
                'road_width' => $roadWidth,
                'park_facing' => (bool) preg_match('/\bpark\s*facing\b/i', $line),
                'mosque_facing' => (bool) preg_match('/\bmosque\s*facing\b/i', $line),
                'main_road_facing' => (bool) preg_match('/\bmain\s*(?:road|boulevard|blvd)\b/i', $line),
                'extra_features' => preg_match('/offer\s*required/i', $line) ? ['Offer Required'] : [],
            ],
            'price' => [
                'original_price_text' => $origPrice,
                'numeric_amount' => $numAmount,
                'price_unit' => $priceUnit,
                'currency' => $currency,
            ],
            'contact' => $agent,
            'source_evidence' => $line,
        ];
    }

    /**
     * @param  array<int, string>  $lines
     * @return array{agent_name: ?string, phone: ?string, whatsapp: ?string, agency_name: ?string}
     */
    protected function extractMessageContact(array $lines): array
    {
        $name = null;
        $phone = null;
        $agency = null;

        foreach ($lines as $idx => $raw) {
            $line = trim(preg_replace('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', ' ', $raw) ?? $raw);
            if (! $phone && preg_match('/(?:\+?92|0092|\+?971|0)?[\s\-]*(3\d{2}[\s\-]*\d{3}[\s\-]*\d{4}|5\d[\s\-]*\d{7})\b/', $line, $m)) {
                $phone = $this->cleanPhoneRaw($m[0]);
                $name = $this->extractNameFromLine($line, $m[0]);
                if (! $name && $idx > 0) {
                    $prev = trim(preg_replace('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', ' ', $lines[$idx - 1]) ?? '');
                    if ($prev !== '' && ! preg_match('/[@=]|\d{2,}|phase|block|dha|lac|crore/i', $prev)) {
                        $name = $prev;
                    }
                }
            }
            if (! $agency && preg_match('/\b(estate|properties|associates|builders|marketing|realty)\b/i', $line) && ! preg_match('/[@=]|lac|crore/i', $line)) {
                $agency = $line;
            }
        }

        return [
            'agent_name' => $name,
            'phone' => $phone,
            'whatsapp' => $phone,
            'agency_name' => $agency,
        ];
    }

    protected function extractNameFromLine(string $line, string $phoneMatch): ?string
    {
        $before = trim(str_replace($phoneMatch, '', $line), " \t:-•|");
        return ($before !== '' && ! preg_match('/\d/', $before)) ? $before : null;
    }

    protected function cleanPhoneRaw(string $raw): string
    {
        return trim(preg_replace('/\s+/', '', $raw) ?? $raw);
    }
}
