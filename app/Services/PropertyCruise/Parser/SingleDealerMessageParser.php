<?php

namespace App\Services\PropertyCruise\Parser;

use Carbon\Carbon;
use Normalizer;

/**
 * High-accuracy dealer WhatsApp message parser for Property Cruise CRM.
 * Handles Unicode stylized text, markdown escapes, multi-phase sections,
 * size headings, block-first & plot-first formats, combined plots, and trailing feature lines.
 */
class SingleDealerMessageParser
{
    public function __construct(private readonly DhaReferenceData $reference) {}

    public function parse(string $message): array
    {
        $normalizedText = $this->normalizeRawText($message);
        $phase = $this->reference->detectPhase($normalizedText);
        $subProject = $this->reference->detectSubProject($normalizedText, $phase);
        $phones = $this->extractPhones($normalizedText);
        $primaryPhone = $phones[0] ?? null;
        $additionalPhones = array_slice($phones, 1);
        $dealer = $this->extractDealerName($normalizedText, $primaryPhone);
        $estate = $this->extractEstateName($normalizedText);
        $date = Carbon::now(config('property_cruise_parser.timezone', 'Asia/Karachi'))->format('d/m/Y');

        $inventory = [];
        $currentPhase = $phase;
        $currentSubProject = $subProject;
        $currentSize = null;
        $pendingFeatures = [];
        $pendingRemarks = [];

        $lines = preg_split('/\n+/', $normalizedText) ?: [];
        foreach ($lines as $rawLine) {
            $line = trim(strip_tags($rawLine), " \t\n\r\0\x0B*`•-[]");
            $line = trim(preg_replace('/\s+/', ' ', $line) ?? $line);
            if ($line === '') {
                continue;
            }

            // Detect phase / subproject section headers
            $linePhase = $this->reference->detectPhase($line);
            if ($linePhase) {
                $currentPhase = $linePhase;
                $currentSubProject = $this->reference->detectSubProject($line, $linePhase) ?? null;
                $currentSize = null;
                $pendingFeatures = [];
                $pendingRemarks = [];
            } else {
                $lineSub = $this->reference->detectSubProject($line, $currentPhase);
                if ($lineSub && ! preg_match('/\d+\s*(?:lac|crore|cr)/i', $line)) {
                    $currentSubProject = $lineSub;
                }
            }

            // Detect standalone size heading (e.g. "10 Marla", "2 Kanal Pair", "(4 Marla Commercial)")
            $detectedHeadingSize = null;
            $headingRemarks = [];
            if ($this->isSizeHeading($line, $detectedHeadingSize, $headingRemarks)) {
                $currentSize = $detectedHeadingSize;
                if (! empty($headingRemarks)) {
                    $pendingRemarks = array_values(array_unique(array_merge($pendingRemarks, $headingRemarks)));
                }
                continue;
            }

            $parsed = $this->parseListingLine($line);
            if ($parsed) {
                $features = array_values(array_unique(array_merge($pendingFeatures, $parsed['features'])));
                $remarks = array_values(array_unique(array_merge($pendingRemarks, $parsed['remarks'])));
                $pendingFeatures = [];
                $pendingRemarks = [];

                $size = $parsed['size'] ?? $currentSize;
                $combinationType = $this->detectCombinationType($parsed['plot'], $line);

                $inventory[] = [
                    'Date' => $date,
                    'Phase' => $this->formatPhaseDisplay($currentPhase, $currentSubProject),
                    'Block' => $parsed['block'],
                    'Plot No.' => $parsed['plot'],
                    'Demand' => $parsed['demand'],
                    'Size' => $size,
                    'Corner/Road' => $features ? implode(', ', $features) : null,
                    'Name' => $dealer,
                    'Estate Name' => $estate,
                    'Contact Number' => $primaryPhone,
                    'Remarks' => $remarks ? implode('; ', $remarks) : null,
                    '_meta' => [
                        'sub_project' => $currentSubProject,
                        'additional_contacts' => $additionalPhones,
                        'combination_type' => $combinationType,
                        'ambiguous_demand' => $parsed['ambiguous_demand'],
                        'review_status' => ($parsed['ambiguous_demand'] || ! $currentPhase || ! $primaryPhone) ? 'needs_review' : 'pending_review',
                    ],
                ];
                continue;
            }

            // Trailing feature/road/remark line belonging to the immediately preceding listing
            $contFeatures = [];
            $contRemarks = [];
            $contSize = null;
            if (! empty($inventory) && $this->isContinuationDetailLine($line, $contFeatures, $contRemarks, $contSize)) {
                $lastIdx = count($inventory) - 1;
                if ($contSize && empty($inventory[$lastIdx]['Size'])) {
                    $inventory[$lastIdx]['Size'] = $contSize;
                }
                if (! empty($contFeatures)) {
                    $existingF = $inventory[$lastIdx]['Corner/Road'] ? explode(', ', $inventory[$lastIdx]['Corner/Road']) : [];
                    $inventory[$lastIdx]['Corner/Road'] = implode(', ', array_values(array_unique(array_merge($existingF, $contFeatures))));
                }
                if (! empty($contRemarks)) {
                    $existingR = $inventory[$lastIdx]['Remarks'] ? explode('; ', $inventory[$lastIdx]['Remarks']) : [];
                    $inventory[$lastIdx]['Remarks'] = implode('; ', array_values(array_unique(array_merge($existingR, $contRemarks))));
                }
            }
        }

        $reviewReasons = [];
        if (! $currentPhase) {
            $reviewReasons[] = 'phase_missing_or_ambiguous';
        }
        if (! $inventory) {
            $reviewReasons[] = 'listing_lines_not_detected';
        }
        if (! $primaryPhone) {
            $reviewReasons[] = 'dealer_phone_not_detected';
        }

        return [
            'raw_message' => trim($message),
            'phase' => $phase,
            'sub_project' => $subProject,
            'dealer' => [
                'name' => $dealer,
                'estate_name' => $estate,
                'phone' => $primaryPhone,
                'additional_contacts' => $additionalPhones,
            ],
            'inventory' => $inventory,
            'review_required' => true,
            'review_reasons' => $reviewReasons ?: ['human_verification_required'],
        ];
    }

    private function normalizeRawText(string $text): string
    {
        if (class_exists(Normalizer::class)) {
            $nfkc = Normalizer::normalize($text, Normalizer::FORM_KC);
            if ($nfkc !== false) {
                $text = $nfkc;
            }
        }

        $text = str_replace(["\r\n", "\r"], "\n", $text);
        // Strip WhatsApp markdown backslash escapes (\@, \*, \_, \#)
        $text = str_replace(['\\@', '\\*', '\\_', '\\#'], ['@', '*', '_', '#'], $text);
        // Strip decorative emojis while keeping numbers/text
        $text = preg_replace('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}\x{200D}\x{FE0F}\x{00A0}]/u', ' ', $text) ?? $text;
        // Normalize small-caps unicode letters if any remain
        $smallCaps = ['ᴀ'=>'a','ʙ'=>'b','ᴄ'=>'c','ᴅ'=>'d','ᴇ'=>'e','ғ'=>'f','ɢ'=>'g','ʜ'=>'h','ɪ'=>'i','ᴊ'=>'j','ᴋ'=>'k','ʟ'=>'l','ᴍ'=>'m','ɴ'=>'n','ᴏ'=>'o','ᴘ'=>'p','ǫ'=>'q','ʀ'=>'r','s'=>'s','ᴛ'=>'t','ᴜ'=>'u','ᴠ'=>'v','ᴡ'=>'w','x'=>'x','ʏ'=>'y','ᴢ'=>'z'];
        return strtr($text, $smallCaps);
    }

    private function formatPhaseDisplay(?string $phase, ?string $subProject): ?string
    {
        if (! $phase) {
            return null;
        }
        if ($phase === '9' && $subProject) {
            return '9 ' . $subProject;
        }
        if ($phase === '8' && $subProject) {
            return '8 ' . $subProject;
        }
        return $phase;
    }

    private function isSizeHeading(string $line, ?string &$size, array &$remarks): bool
    {
        $size = null;
        $remarks = [];
        if (preg_match('/[@=]|\b\d+\s*(?:lac|crore|cr)\b/i', $line) && ! preg_match('/^\(.*\)$/', $line)) {
            return false;
        }

        if (preg_match('/^(?:🛑\s*)?(?:\d+(?:\.\d+)?\s*(?:kanal|marla)|one\s+kanal|two\s+kanal)(?:\s+(?:plot|plots|pair|commercial))?$/i', $line, $m)) {
            $size = $this->normalizeSizeText($line);
            return true;
        }

        if (preg_match('/^\(([^)]+)\)$/', $line, $m)) {
            $inner = $m[1];
            if (preg_match('/(\d+(?:\.\d+)?\s*(?:kanal|marla)|one\s+kanal)/i', $inner, $sm)) {
                $size = $this->normalizeSizeText($sm[1]);
                if (preg_match('/\bcommercial\b/i', $inner)) {
                    $remarks[] = 'Commercial';
                }
                if (preg_match('/\b(\d{2,3})\s*ft/i', $inner, $rm)) {
                    $remarks[] = $rm[1] . ' FT Road';
                }
                return true;
            }
            if (preg_match('/\b(ndc\s*ready|front\s*back\s*pair)\b/i', $inner, $rm)) {
                $remarks[] = ucwords(strtolower($rm[1]));
                return true;
            }
        }

        return false;
    }

    private function isContinuationDetailLine(string $line, array &$features, array &$remarks, ?string &$size): bool
    {
        $features = [];
        $remarks = [];
        $size = null;

        if (preg_match('/[@=]|\b\d+\s*(?:lac|crore|cr)\b/i', $line)) {
            return false;
        }
        if (mb_strlen($line) > 55) {
            return false;
        }

        $matched = false;
        if (preg_match('/(\d+(?:\.\d+)?\s*(?:kanal|marla))/i', $line, $sm)) {
            $size = $this->normalizeSizeText($sm[1]);
            $matched = true;
        }
        if (preg_match('/\bcorner\b/i', $line)) {
            $features[] = 'Corner';
            $matched = true;
        }
        if (preg_match('/\bnear\s*(?:to\s*)?park\b/i', $line)) {
            $features[] = 'Near Park';
            $matched = true;
        }
        if (preg_match('/\bpark\s*facing\b/i', $line)) {
            $features[] = 'Park Facing';
            $matched = true;
        }
        if (preg_match('/\b(\d{2,3})\s*[\'\"]?\s*(?:ft|rd|road)\b/i', $line, $rm)) {
            $features[] = $rm[1] . 'FT Road';
            $matched = true;
        }
        if (preg_match('/\b(meeting\s*possible|no\s*db|transformer|front\s*back\s*pair|ndc\s*ready)\b/i', $line, $rm)) {
            $remarks[] = trim($line, '. ');
            $matched = true;
        }

        return $matched;
    }

    private function parseListingLine(string $line): ?array
    {
        $demand = null;
        $ambiguousDemand = false;

        // 1. Explicit slash shorthand like "@ 12/25" (flag ambiguous, never guess decimal)
        if (preg_match('/[@=]\s*(\d+)\/(\d+)\b/', $line, $sm)) {
            $ambiguousDemand = true;
            $demand = (int) ($sm[1] . $sm[2]);
        } elseif (preg_match('/[@=]\s*\.*(\d+(?:\.\d+)?)\s*(crores?|cr|lacs?|lakhs?|k)?/i', $line, $dm)) {
            $demand = $this->convertDemandToLac((float) $dm[1], $dm[2] ?? 'lac');
        } elseif (preg_match('/\|\s*(\d{2,4})\s*lac/i', $line, $dm)) {
            $demand = (int) $dm[1];
        } elseif (preg_match('/\b(\d+(?:\.\d+)?)\s*(crores?|cr|lacs?|lakhs?)\b/i', $line, $dm)) {
            // Handles "B. 268. 720lac" or "CCA1#84@20crores"
            $demand = $this->convertDemandToLac((float) $dm[1], $dm[2]);
        }

        if ($demand === null) {
            return null;
        }

        $block = $plot = null;

        // Pattern A: CCA# formats: "CCA1#84@20crores", "CCA6#22&39@950 lacs"
        if (preg_match('/^(CCA\d*)#(\d+(?:[\/+&]\d+)*)\s*(?:,|@|=|\b)/i', $line, $m)) {
            $block = strtoupper($m[1]);
            $plot = str_replace('&', '+', $m[2]);
        // Pattern B: Block first with space/dot/hyphen/underscore before plot, optional comma before @:
        // e.g. "A-44@715", "A-405,@ 6 Crore", "B. 268. 720lac", "L.. 331@... 200", "C. 370/. 371. 1650lac", "N-510 +511, @ 13 Crore"
        } elseif (preg_match('/^([A-Z]{1,3}\d?)\s*[-_. ]+\s*(\d+(?:\/\.?\s*\d+)?(?:\s*(?:\+|&|,)\s*\d+(?:\/\d+)?)*)\s*(?:,|\.|\s)*(?:@|=|\d+(?:\.\d+)?\s*(?:lac|crore|cr))/i', $line, $m)) {
            $block = strtoupper($m[1]);
            $plot = preg_replace('/\s+/', '', str_replace(['&', '/.'], ['+', '/'], $m[2]));
            $plot = str_replace(',', '+', $plot);
        // Pattern C: Plot first with hyphen OR space before Block: "379-A @ 550", "470 W @ 575", "3601/18 Y @ 465", "3601/24+ 3601/25 Y @ 720"
        } elseif (preg_match('/^(\d+(?:\/\d+)?(?:\s*\+\s*\d+(?:\/\d+)?)*)\s*(?:[-–]|\s+)\s*([A-Z]{1,3}\d?)\s*(?:,|\s)*(?:@|=|\d+\s*(?:lac|crore|cr))/i', $line, $m)) {
            $plot = preg_replace('/\s+/', '', $m[1]);
            $block = strtoupper($m[2]);
        }

        if (! $plot || ! $block) {
            return null;
        }

        $size = null;
        if (preg_match('/(\d+(?:\.\d+)?\s*(?:\+\s*\d+\s*)?(?:marlas?|kanal))/i', $line, $sm)) {
            $size = $this->normalizeSizeText($sm[1]);
        } elseif (preg_match('/\((\d+(?:\.\d+)?)M\b/i', $line, $sm)) {
            $size = $sm[1] . ' Marla';
        }

        $features = [];
        if (preg_match('/\bcorner\b|\bcor\./i', $line)) {
            $features[] = 'Corner';
        }
        if (preg_match('/\bpark\s*facing\b|\bfacing\s*park\b/i', $line)) {
            $features[] = 'Park Facing';
        }
        if (preg_match('/\bnear\s*(?:to\s*)?park\b/i', $line)) {
            $features[] = 'Near Park';
        }
        if (preg_match('/\bmain\s*(?:road|rd|boulevard|blvd)\b/i', $line)) {
            $features[] = 'Main Road';
        }
        if (preg_match('/\b(\d{2,3})\s*[\'\"]?\s*(?:ft|feet)?\.?\s*(?:wide\s*)?(?:road|rd)\b/i', $line, $rm)) {
            $features[] = $rm[1] . 'FT Road';
        }

        $remarks = [];
        foreach ([
            'NDC', 'DB Pole Clear', 'DP Pole Clear', 'DB/Pole Clear', 'Paper available',
            'Affidavit', 'Paid', 'Non possession', 'Commercial', 'Direct', 'Possession',
            'Excess Paid', 'Almost Final', 'Almost', 'Biana', 'Meeting Possible',
            'Overseas Transfer', 'Front Back', 'Transformer Clear',
        ] as $term) {
            if (stripos($line, $term) !== false) {
                $remarks[] = $term;
            }
        }

        return [
            'block' => $block,
            'plot' => $plot,
            'demand' => $demand,
            'ambiguous_demand' => $ambiguousDemand,
            'size' => $size,
            'features' => array_values(array_unique($features)),
            'remarks' => array_values(array_unique($remarks)),
        ];
    }

    private function convertDemandToLac(float $amount, string $unit): int
    {
        $u = strtolower(trim($unit));
        if (in_array($u, ['crore', 'crores', 'cr'], true)) {
            return (int) round($amount * 100);
        }
        if ($u === 'k') {
            return (int) round($amount / 100);
        }
        return (int) round($amount);
    }

    private function normalizeSizeText(string $raw): string
    {
        $s = preg_replace('/\s+/', ' ', trim($raw)) ?? trim($raw);
        $s = str_ireplace(['one kanal', 'two kanal', 'marlas'], ['1 Kanal', '2 Kanal', 'Marla'], $s);
        return preg_replace_callback('/\b(kanal|marla)\b/i', fn ($m) => ucfirst(strtolower($m[1])), $s) ?? $s;
    }

    private function detectCombinationType(string $plot, string $line): ?string
    {
        if (str_contains($plot, '+')) {
            $count = count(explode('+', $plot));
            $base = match ($count) {
                2 => 'Pair',
                3 => 'Triplet',
                4 => 'Four-Plot Combination',
                default => 'Combined',
            };
            if (preg_match('/front\s*back/i', $line)) {
                return $base . ' (Front-Back)';
            }
            return $base;
        }
        return null;
    }

    /**
     * @return array<int, string>
     */
    private function extractPhones(string $text): array
    {
        if (! preg_match_all('/(?<!\d)(?:\+?92|0)?[-\s()]*3\d{2}[-\s()]*\d{3}[-\s()]*\d{4}(?!\d)/', $text, $m)) {
            return [];
        }
        $numbers = [];
        foreach ($m[0] as $raw) {
            $digits = preg_replace('/\D+/', '', $raw);
            if (str_starts_with($digits, '92')) {
                $digits = '0' . substr($digits, 2);
            }
            $numbers[] = $digits;
        }
        return array_values(array_unique($numbers));
    }

    private function extractDealerName(string $text, ?string $phone): ?string
    {
        $lines = array_values(array_filter(array_map('trim', explode("\n", $text))));
        foreach (array_slice(array_reverse($lines), 0, 12) as $line) {
            $line = trim($line, "* _\t•[]");
            if ($line === '' || preg_match('/\d{5,}|estate|properties|marketing|network|phase|dha|plot|marla|kanal|lac|crore|today\'?s\s+jang/i', $line)) {
                continue;
            }
            if (mb_strlen($line) >= 3 && mb_strlen($line) <= 45) {
                return $line;
            }
        }
        return null;
    }

    private function extractEstateName(string $text): ?string
    {
        $lines = array_values(array_filter(array_map('trim', explode("\n", $text))));
        foreach (array_reverse($lines) as $line) {
            $line = trim($line, "* _\t•[]");
            if (preg_match('/\b(estate|estates|properties|associates|linker\'?s|marketing network|real estate|zamin est)\b/i', $line) && ! preg_match('/trusted|partner|details|direct deals/i', $line)) {
                return $line;
            }
        }
        return null;
    }
}
