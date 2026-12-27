<?php

namespace App\Services\Parser;

use App\Models\InventoryActivityLog;
use App\Models\InventoryProperty;
use App\Models\InventorySyncState;
use App\Models\ParserBatch;
use App\Models\ParserMessage;
use App\Models\ParserRecord;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Normalizer;

class DhaMessageParserService
{
    public const VERSION = '2.1.0';

    public function __construct(
        protected DhaLocationRegistryService $locationRegistry,
        protected DhaDemandNormalizerService $demandNormalizer,
        protected DhaDealerExtractorService $dealerExtractor,
    ) {}

    /**
     * Stage 2: Split ONLY on standalone "---" lines (or standalone "\###" / "\###\" / "###" when legacyMode is enabled).
     *
     * @return array<int, string>
     */
    public function splitMessages(string $rawInput, bool $legacyMode = false): array
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", $rawInput);
        // Strip invisible directional/zero-width chars when evaluating standalone separator lines
        $normalized = preg_replace('/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{FEFF}]/u', '', $normalized) ?? $normalized;
        $regex = $legacyMode
            ? '/^[\t ]*(?:---|\\\\?###\\\\?)[\t ]*$/m'
            : '/^[\t ]*---[\t ]*$/m';

        $parts = preg_split($regex, $normalized) ?: [];
        return array_values(array_filter(array_map('trim', $parts), fn ($p) => $p !== ''));
    }

    /**
     * Stage 1–12: Parse raw input, store Batch + Messages + Pending Review Records (never auto-inserts to inventory).
     */
    public function parseAndStore(string $rawInput, string $sourceType = 'paste', bool $legacyMode = false, ?int $userId = null, ?int $companyId = null): ParserBatch
    {
        $chunks = $this->splitMessages($rawInput, $legacyMode);
        $batch = ParserBatch::create([
            'company_id' => $companyId,
            'user_id' => $userId,
            'batch_code' => 'PRS-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5)),
            'source_type' => $sourceType,
            'raw_content' => $this->utf8Safe($rawInput) ?? '',
            'total_messages' => count($chunks),
            'total_records' => 0,
            'parser_version' => self::VERSION,
            'status' => 'pending_review',
        ]);

        $totalRecords = 0;
        $createdRecordIds = [];

        DB::transaction(function () use ($chunks, $batch, $userId, $companyId, &$totalRecords, &$createdRecordIds) {
            foreach ($chunks as $idx => $rawMessage) {
                $normText = $this->normalizeText($rawMessage);
                $dealer = $this->dealerExtractor->extract($normText);

                $msg = ParserMessage::create([
                    'company_id' => $companyId,
                    'batch_id' => $batch->id,
                    'user_id' => $userId,
                    'message_index' => $idx + 1,
                    'raw_message' => $this->utf8Safe($rawMessage) ?? '',
                    'dealer_name' => $this->utf8Safe($dealer['dealer_name']),
                    'estate_name' => $this->utf8Safe($dealer['estate_name']),
                    'contact_number' => $dealer['contact_number'],
                    'additional_contacts' => $dealer['additional_contacts'],
                    'status' => 'pending_review',
                    'received_at' => now('Asia/Karachi'),
                ]);

                $records = $this->extractMessageRecords($normText, $dealer);
                foreach ($records as $rec) {
                    $created = ParserRecord::create(array_merge($rec, [
                        'company_id' => $companyId,
                        'batch_id' => $batch->id,
                        'parser_message_id' => $msg->id,
                    ]));
                    $createdRecordIds[] = $created->id;
                    $totalRecords++;
                }
            }

            $batch->update(['total_records' => $totalRecords]);
        });

        if (! empty($createdRecordIds)) {
            $this->commitApprovedToInventory($createdRecordIds, $userId, $companyId);
            $batch->update(['status' => 'approved']);
        }

        return $batch->fresh(['messages', 'records']);
    }

    /**
     * Stage 13: Save ONLY approved ParserRecords into existing Inventory Bank inside a transaction.
     *
     * @param  array<int, int>  $recordIds
     * @return array{saved: int, skipped_already: int}
     */
    public function commitApprovedToInventory(array $recordIds, ?int $userId = null, ?int $companyId = null): array
    {
        $syncState = InventorySyncState::current();
        $saved = 0;
        $skipped = 0;

        DB::transaction(function () use ($recordIds, $syncState, $userId, $companyId, &$saved, &$skipped) {
            $records = ParserRecord::whereIn('id', $recordIds)->lockForUpdate()->get();

            foreach ($records as $rec) {
                if ($rec->inventory_property_id) {
                    $skipped++;
                    continue;
                }

                $targetCompanyId = $rec->company_id ?? $companyId;
                $sheetId = $targetCompanyId ? ('agency_' . $targetCompanyId) : $syncState->spreadsheet_id;

                $sourceRowId = 'parser:' . $rec->id;
                $sourceData = [
                    'Date' => $rec->listing_date ?: now('Asia/Karachi')->format('d/m/Y'),
                    'Phase' => $rec->phase_label ?? '',
                    'Block' => $rec->block_code ?? '',
                    'Plot No.' => $rec->plot_number ?? '',
                    'Demand' => $rec->demand_lac !== null ? (string) (float) $rec->demand_lac : '',
                    'Size' => $rec->size ?? '',
                    'Corner/Road' => $rec->corner_road ?? '',
                    'Name' => $rec->dealer_name ?? '',
                    'Estate Name' => $rec->estate_name ?? '',
                    'Contact Number' => $rec->contact_number ?? '',
                    'Remarks' => $rec->remarks ?? '',
                    'WHATAPP' => 'Send WhatsApp',
                    'Status' => 'Available',
                ];

                $inventory = InventoryProperty::create([
                    'company_id' => $targetCompanyId,
                    'source_sheet_id' => $sheetId,
                    'source_worksheet' => 'DHA Parser',
                    'source_row_id' => $sourceRowId,
                    'source_row_number' => ((int) InventoryProperty::where('source_sheet_id', $sheetId)->max('source_row_number')) + 1,
                    'source_origin' => 'dha_parser',
                    'content_hash' => hash('sha256', json_encode($sourceData, JSON_UNESCAPED_UNICODE)),
                    'source_data' => $sourceData,
                    'sheet_date' => $sourceData['Date'],
                    'phase' => $rec->phase_label,
                    'block' => $rec->block_code,
                    'plot_no' => $rec->plot_number,
                    'demand' => $rec->demand_lac,
                    'size' => $rec->size,
                    'property_type' => $rec->property_type,
                    'corner_road' => $rec->corner_road,
                    'dealer_name' => $rec->dealer_name,
                    'estate' => $rec->estate_name,
                    'phone_number' => $rec->contact_number,
                    'remarks' => $rec->remarks,
                    'sheet_status' => 'Available',
                    'search_text' => mb_strtolower(implode(' | ', array_filter($sourceData))),
                    'internal_status' => 'Available',
                    'last_synced_at' => now(),
                ]);

                $rec->update([
                    'review_status' => 'approved',
                    'inventory_property_id' => $inventory->id,
                    'approved_by_user_id' => $userId,
                    'approved_at' => now(),
                ]);

                InventoryActivityLog::create([
                    'inventory_property_id' => $inventory->id,
                    'user_id' => $userId,
                    'action' => 'parser_approved',
                    'new_value' => 'Available',
                    'description' => "Approved from DHA Parser record #{$rec->id} ({$rec->phase_label} {$rec->block_code}-{$rec->plot_number}).",
                ]);

                $saved++;
            }
        });

        return ['saved' => $saved, 'skipped_already' => $skipped];
    }

    /**
     * Stages 4–11: Context-aware multi-line extraction per message.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function extractMessageRecords(string $normText, array $dealer): array
    {
        $lines = preg_split('/\n+/', $normText) ?: [];
        $currentPhase = null;
        $currentSub = null;
        $ambiguousPhase = false;
        $externalSociety = null;
        $currentBlock = null;
        $currentSize = null;
        $commercialSection = false;
        $justChangedPhase = false;
        $listingDate = $this->extractMessageDate($normText);
        $sigLines = array_flip($dealer['signature_lines'] ?? []);

        $records = [];

        foreach ($lines as $lineIdx => $rawLine) {
            if (isset($sigLines[$lineIdx])) {
                continue;
            }

            $line = preg_replace('/^[\s*_•▪●\-–—━_=|\[\]()\\\\]+|[\s*_•▪●\-–—━_=|\\\\]+$/u', '', $rawLine) ?? $rawLine;
            $line = trim(preg_replace('/\s+/', ' ', $line) ?? $line);
            if ($line === '' || preg_match('/^https?:\/\//i', $line)) {
                continue;
            }

            // Skip promotional / dealer header lines so they don't alter phase or extract bogus plots
            if (preg_match('/\b(?:follow\s+what\'?s\s+app|specialist\s+dha\s+phase|today\'?s?\s+j[au]ng|for\s+details|urgent\s+sale|daily\s+fresh|direct\s+plots|all\s+plot\s+direct|plots\s+with\s+papers)\b/i', $line)) {
                continue;
            }

            // Skip commercial / residential section headings while tracking commercial mode
            if (preg_match('/^(?:commercial|commercial\s+plots?)$/i', $line)) {
                $commercialSection = true;
                $justChangedPhase = true;
                continue;
            }
            if (preg_match('/^(?:residential|residential\s+plots?)$/i', $line)) {
                $commercialSection = false;
                $justChangedPhase = true;
                continue;
            }

            // Check standalone Block heading (e.g. "BLOCK A", "U Block")
            $blockHeading = $this->locationRegistry->detectStandaloneBlockHeading($line);
            if ($blockHeading) {
                $currentBlock = $blockHeading;
                $justChangedPhase = true;
                continue;
            }

            // Stage 4 & 5A: Inline Phase prefix on same line (e.g. "6/MB-185/62@800", "9p/H-34@310", "9Town D 693/72@153", "Phase 1 G-89@1225")
            $lineForPlot = $line;
            $inline = $this->locationRegistry->extractInlinePhasePrefix($line);
            if ($inline && $inline['phase']) {
                $currentPhase = $inline['phase'];
                $currentSub = $inline['subproject'];
                $ambiguousPhase = $inline['ambiguous_phase'];
                $externalSociety = null;
                $currentBlock = null;
                $justChangedPhase = false;
                $lineForPlot = $inline['remainder'];
            } else {
                // Stage 4 & 5B: Standard Phase / Subproject heading or line
                $locRes = $this->locationRegistry->detectPhaseAndSubproject($line);
                if ($locRes['external_society']) {
                    $externalSociety = $locRes['external_society'];
                    $currentPhase = null;
                    $currentSub = null;
                    $ambiguousPhase = false;
                    $currentSize = null;
                    $currentBlock = null;
                    $justChangedPhase = true;
                    continue;
                }
                if ($locRes['phase']) {
                    $currentPhase = $locRes['phase'];
                    $currentSub = $locRes['subproject'];
                    $ambiguousPhase = $locRes['ambiguous_phase'];
                    $externalSociety = null;
                    $currentBlock = null;
                    $justChangedPhase = true;
                    $commercialSection = $locRes['commercial_hint'] || ($currentSub?->category === 'commercial');

                    // Pure heading line check (e.g., "Phase 7", "DHA 9 Towan", "Phase-8 IVY", "9 Town commercia", "DHA Phase 5 M Extension – 10 Marla")
                    $hasListingPayload = preg_match('/[@=]/', $line)
                        || (preg_match('/\b\d{2,4}\s*(?:lac|lacs|crore|cr|cror|caror)\b/i', $line) && preg_match('/\b[A-Z]{1,3}\d?\s*[-.\s]\s*\d+/i', $line));
                    if (! $hasListingPayload) {
                        $currentSize = $this->extractSize($line);
                        continue;
                    }
                    $justChangedPhase = false;
                }
            }

            // Decide between Forward Size Heading (after phase switch or "pair plot"/"commercial") vs Trailing Size Continuation on previous listing
            if ($this->isStandaloneSizeHeading($lineForPlot)) {
                $trimmedRaw = ltrim($rawLine);
                $isTrailingDetail = ! $justChangedPhase
                    && ! empty($records)
                    && empty($records[count($records) - 1]['size'])
                    && (
                        preg_match('/\bcorner\b/i', $lineForPlot)
                        || (str_starts_with($trimmedRaw, '(') && ! str_ends_with(rtrim($trimmedRaw), ')'))
                        || ! preg_match('/\b(?:plots?|pair|commercial)\b/i', $lineForPlot)
                    );
                $isForwardHeading = ! $isTrailingDetail;
                if ($isForwardHeading) {
                    $headingSize = $this->extractSize($lineForPlot);
                    if ($headingSize) {
                        $currentSize = $headingSize;
                    }
                    if (preg_match('/\bcommercial\b/i', $lineForPlot)) {
                        $commercialSection = true;
                    }
                    continue;
                }
                // Otherwise attach trailing bare size (e.g. "25 Marla", "12.5 Marla", "21.5 Marla", "2 kanal") onto preceding listing!
                $this->applyContinuationLine($records[count($records) - 1], $lineForPlot);
                continue;
            }

            // Skip header-style lines that contain 10-11 digit phones or pure date lines
            if (! empty($this->dealerExtractor->extractPhones($lineForPlot)) && ! preg_match('/[@=]/', $lineForPlot)) {
                continue;
            }

            // Stage 7–9: Block + Plot + Demand + Size + Features + Remarks
            $blockPlot = $this->locationRegistry->extractBlockAndPlot($lineForPlot, $currentPhase, $currentSub, $currentBlock);
            $demandInfo = $this->demandNormalizer->normalize($lineForPlot, $blockPlot['plot_number']);

            // If line does NOT identify a listing, check if it's a continuation detail line for the previous property!
            if (! $blockPlot['block_code'] || (! $blockPlot['plot_number'] && $demandInfo['demand_lac'] === null && ! $demandInfo['offer_required'])) {
                if (! empty($records)) {
                    $this->applyContinuationLine($records[count($records) - 1], $line);
                }
                continue;
            }

            $justChangedPhase = false;

            $explicitSize = $this->extractSize($lineForPlot);
            $inheritedSize = $currentSize;
            if ($inheritedSize && stripos($inheritedSize, 'pair') !== false && ! str_contains((string) $blockPlot['plot_number'], '+') && ! preg_match('/\bpair\b/i', $lineForPlot)) {
                $inheritedSize = null;
            }
            $size = $explicitSize ?? $inheritedSize;
            $features = $this->extractFeatures($lineForPlot);
            $remarks = $this->extractRemarks($lineForPlot, $demandInfo['offer_required'], $demandInfo['is_final']);
            $combType = $this->detectCombinationType($blockPlot['plot_number'], $lineForPlot);
            $resolvedSub = $blockPlot['subproject'] ?? $currentSub;

            $phaseLabel = $externalSociety
                ?: ($resolvedSub ? $resolvedSub->canonical_name : $currentPhase?->canonical_name);

            $propType = $this->classifyPropertyType(
                $lineForPlot,
                $blockPlot['block_code'],
                $resolvedSub,
                $currentPhase?->code,
                $commercialSection
            );

            // Stage 10–11: Validation & Confidence Scoring
            $warnings = [];
            $score = 100;
            if ($externalSociety) {
                $warnings[] = "Outside DHA Lahore ({$externalSociety})";
                $score -= 20;
            } elseif (! $currentPhase) {
                $warnings[] = 'Missing DHA phase';
                $score -= 25;
            } elseif ($ambiguousPhase) {
                $warnings[] = 'Ambiguous Phase 9 (verify Prism vs Town)';
                $score -= 15;
            }
            if (! $externalSociety && $blockPlot['unknown_location']) {
                $warnings[] = "Unverified block '{$blockPlot['block_code']}' for {$currentPhase?->canonical_name}";
                $score -= 15;
            }
            if (! $blockPlot['plot_number']) {
                $warnings[] = 'Missing plot number';
                $score -= 15;
            }
            if ($demandInfo['ambiguous']) {
                $warnings[] = 'Ambiguous demand shorthand';
                $score -= 20;
            }
            if (! $dealer['contact_number']) {
                $warnings[] = 'Missing dealer phone';
                $score -= 10;
            }

            $records[] = [
                'dha_phase_id' => $currentPhase?->id,
                'dha_subproject_id' => $resolvedSub?->id,
                'dha_block_id' => $blockPlot['block']?->id,
                'listing_date' => $listingDate,
                'phase_label' => $this->utf8Safe($phaseLabel),
                'subproject_label' => $this->utf8Safe($resolvedSub?->canonical_name ?? $externalSociety),
                'block_code' => $this->utf8Safe($blockPlot['block_code']),
                'plot_number' => $this->utf8Safe($blockPlot['plot_number']),
                'original_plot_ref' => $this->utf8Safe($blockPlot['plot_number']),
                'combination_type' => $combType,
                'property_type' => $propType,
                'demand_lac' => $demandInfo['demand_lac'],
                'demand_raw' => $this->utf8Safe($demandInfo['demand_raw']),
                'size' => $this->utf8Safe($size),
                'corner_road' => $this->utf8Safe($features['corner_road']),
                'is_corner' => $features['is_corner'],
                'road_width' => $this->utf8Safe($features['road_width']),
                'remarks' => $this->utf8Safe($remarks),
                'dealer_name' => $this->utf8Safe($dealer['dealer_name']),
                'estate_name' => $this->utf8Safe($dealer['estate_name']),
                'contact_number' => $dealer['contact_number'],
                'additional_contacts' => $dealer['additional_contacts'],
                'field_confidences' => [
                    'phase' => $currentPhase && ! $ambiguousPhase && ! $externalSociety ? 100 : 50,
                    'block' => $blockPlot['unknown_location'] ? 60 : 100,
                    'demand' => $demandInfo['ambiguous'] ? 55 : 100,
                ],
                'confidence_score' => max(10, $score),
                'validation_warnings' => $warnings,
                'unknown_location_flag' => (bool) ($externalSociety || $blockPlot['unknown_location'] || $ambiguousPhase || ! $currentPhase),
                'review_status' => 'pending_review',
            ];
        }

        return $records;
    }

    /**
     * Merge next-line demand, size, road/corner features, or remarks into the preceding extracted property record.
     *
     * @param  array<string, mixed>  $record
     */
    protected function applyContinuationLine(array &$record, string $line): void
    {
        if (mb_strlen($line) > 85) {
            return;
        }

        // Next-line Demand (e.g., "Demand=8 Crore & 15 Lac", "Demand=15 Crore", "420 lac")
        if ($record['demand_lac'] === null && (preg_match('/^demand\s*[:=]/i', $line) || preg_match('/^\d+(?:\.\d+)?\s*(?:lac|lacs|crore|cr|cror|caror)\b/i', $line))) {
            $d = $this->demandNormalizer->normalize($line);
            if ($d['demand_lac'] !== null || $d['offer_required']) {
                $record['demand_lac'] = $d['demand_lac'];
                $record['demand_raw'] = $this->utf8Safe($d['demand_raw']);
            }
        }

        // Next-line Size (e.g. "(5 Marla corner plot", "11.5 Marla corner plot", "(10 Marla Possession)", "21.25 Marla Paid+120'Ft back")
        $contSize = $this->extractSize($line);
        if ($contSize && empty($record['size'])) {
            $record['size'] = $this->utf8Safe($contSize);
        }

        // Next-line Corner/Road
        $contFeatures = $this->extractFeatures($line);
        if ($contFeatures['corner_road']) {
            $existing = $record['corner_road'] ? explode(', ', $record['corner_road']) : [];
            $added = explode(', ', $contFeatures['corner_road']);
            $record['corner_road'] = $this->utf8Safe(implode(', ', array_values(array_unique(array_merge($existing, $added)))));
            if ($contFeatures['is_corner']) {
                $record['is_corner'] = true;
            }
            if ($contFeatures['road_width'] && empty($record['road_width'])) {
                $record['road_width'] = $contFeatures['road_width'];
            }
        }

        // Next-line Remarks (Dp poll clear, Paper available, Non possession, Offer required, Meeting Possible, etc.)
        $offerReq = (bool) preg_match('/\boffer\s*required\b/i', $line);
        $isFinal = (bool) preg_match('/\bfinal\b/i', $line);
        $contRemarks = $this->extractRemarks($line, $offerReq, $isFinal);
        if ($contRemarks) {
            $existingR = $record['remarks'] ? explode('; ', $record['remarks']) : [];
            $addedR = explode('; ', $contRemarks);
            $record['remarks'] = $this->utf8Safe(implode('; ', array_values(array_unique(array_merge($existingR, $addedR)))));
        }
    }

    protected function isStandaloneSizeHeading(string $line): bool
    {
        if (preg_match('/[@=]/', $line) && ! preg_match('/^\([^)]+\)$/', $line)) {
            return false;
        }
        if (preg_match('/\b\d+\s*(?:lac|lacs|crore|cr|cror|caror)\b/i', $line)) {
            return false;
        }
        return (bool) preg_match(
            '/^(?:\(?\s*(?:\d+(?:\.\d+)?(?:\s*\+\s*\d+)?\s*(?:kanal|marlas?|marle|mrla)|(?:one|two)\s+kanal|1k|2k)(?:\s+(?:plot|plots|pair|commercial|corner))*\s*\)?\s*[:\-–]*)$/i',
            trim($line)
        );
    }

    protected function extractMessageDate(string $text): string
    {
        $fallback = now('Asia/Karachi')->format('d/m/Y');

        if (preg_match('/\b(\d{2}[\/\-]\d{2}[\/\-]\d{4})\b/', $text, $dm)) {
            return str_replace('-', '/', $dm[1]);
        }
        if (preg_match('/\b(\d{1,2}-[A-Za-z]{3}-\d{4})\b/', $text, $dm)) {
            try {
                return Carbon::parse($dm[1])->format('d/m/Y');
            } catch (\Throwable) {
                return $fallback;
            }
        }
        if (preg_match('/\b(\d{2}-\d{2}-\d{2})\b/', $text, $dm)) {
            try {
                return Carbon::createFromFormat('d-m-y', $dm[1])->format('d/m/Y');
            } catch (\Throwable) {
                return $fallback;
            }
        }

        return $fallback;
    }

    protected function normalizeText(string $text): string
    {
        $text = @iconv('UTF-8', 'UTF-8//IGNORE', $text) ?: mb_convert_encoding($text, 'UTF-8', 'UTF-8');

        if (class_exists(Normalizer::class)) {
            $n = Normalizer::normalize($text, Normalizer::FORM_KC);
            if ($n !== false) {
                $text = $n;
            }
        }

        // Small-caps & stray Latin diacritic normalization
        $charMap = [
            'ᴀ' => 'a', 'ʙ' => 'b', 'ᴄ' => 'c', 'ᴅ' => 'd', 'ᴇ' => 'e', 'ғ' => 'f', 'ɢ' => 'g', 'ʜ' => 'h',
            'ɪ' => 'i', 'ᴊ' => 'j', 'ᴋ' => 'k', 'ʟ' => 'l', 'ᴍ' => 'm', 'ɴ' => 'n', 'ᴏ' => 'o', 'ᴘ' => 'p',
            'ǫ' => 'q', 'ʀ' => 'r', 'ᴛ' => 't', 'ᴜ' => 'u', 'ᴠ' => 'v', 'ᴡ' => 'w', 'ʏ' => 'y', 'ᴢ' => 'z',
            'Ģ' => 'G', 'ģ' => 'g', '’' => "'", '‘' => "'", '”' => '"', '“' => '"',
        ];
        $text = strtr($text, $charMap);

        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = str_replace(['\\@', '\\*', '\\_', '\\#', '\\:', '\\.'], ['@', '*', '_', '#', ':', '.'], $text);

        // Translate common Urdu property phrases
        $text = str_replace(['کارنر', 'فٹ روڈ', 'روڈ', 'فٹ', 'پارک فیسنگ'], ['Corner', ' ft Road', 'Road', ' ft', 'Park Facing'], $text);

        // Remove inline WhatsApp markdown "*" completely; strip boundary "_" without breaking "Y_3677/9"
        $text = str_replace('*', ' ', $text);
        $text = preg_replace('/(?<=^|\s)_+|_+(?=$|\s)/m', '', $text) ?? $text;
        // Strip emojis, directional marks, combining enclosing keycaps (1️⃣ -> 1), and non-breaking spaces
        $text = preg_replace('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}\x{200B}-\x{200F}\x{202A}-\x{202E}\x{FE0F}\x{20E3}\x{00A0}\x{FEFF}]/u', ' ', $text) ?? $text;

        return preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', $text) ?? $text;
    }

    protected function extractSize(string $line): ?string
    {
        if (preg_match('/(\d+(?:\.\d+)?)\s*(?:kanal|k\b)(?:\s*(?:&|and)?\s*(\d+(?:\.\d+)?)\s*(marlas?|marle|mrla|sqft))?(?:\s*(pair))?/i', $line, $m)) {
            $out = $m[1] . ' Kanal';
            if (! empty($m[2])) {
                $u = stripos($m[3], 'sq') !== false ? 'Sqft' : 'Marla';
                $out .= ' ' . $m[2] . ' ' . $u;
            }
            if (! empty($m[4])) {
                $out .= ' Pair';
            }
            return $out;
        }
        if (preg_match('/(\d+(?:\.\d+)?(?:\s*\+\s*\d+)?)\s*(?:marlas?|marle|mrla)/i', $line, $m)) {
            $num = preg_replace('/\s+/', '', $m[1]) ?? $m[1];
            return $num . ' Marla';
        }
        // Compact M notation ONLY after "(", "corner ", or demand separator
        if (preg_match('/(?:\(|\b(?:corner|cor)\s+|[@=]\s*\d+(?:\.\d+)?\s*(?:lac|cr)?\s+)\s*(\d+(?:\.\d+)?)\s*M\b/i', $line, $m)) {
            return $m[1] . ' Marla';
        }
        return null;
    }

    /**
     * @return array{is_corner: bool, road_width: ?string, corner_road: ?string}
     */
    protected function extractFeatures(string $line): array
    {
        $parts = [];
        $isCorner = (bool) preg_match('/\b(?:corner|coner|cor\.?)\b|©|\(C\b/i', $line);
        if ($isCorner && ! preg_match('/non[\s\-]*cor(?:ner)?\b/i', $line)) {
            $parts[] = 'Corner';
        } elseif ($isCorner && preg_match('/\bcorner\b/i', str_ireplace(['non corner', 'non-corner', 'non cor'], '', $line))) {
            $parts[] = 'Corner';
        } else {
            $isCorner = false;
        }

        if (preg_match('/\b(?:facing\s*park|park\s*facing|f\.?\s*park|fac\.?\s*park|facing\s*garen)\b|\(FP\)/i', $line)) {
            $parts[] = 'Park Facing';
        }
        if (preg_match('/\bnear\s*(?:to\s*)?park\b/i', $line)) {
            $parts[] = 'Near Park';
        }
        if (preg_match('/\b(?:near|facing)\s*(?:to\s*)?(?:mosque|masjid)\b/i', $line)) {
            $parts[] = 'Near Mosque';
        }
        if (preg_match('/\b(?:two|tow|2)\s*sides?\s*open\b/i', $line)) {
            $parts[] = 'Two Side Open';
        }
        if (preg_match('/\bring\s*road\s*facing|\bfacing\s*ring\s*road\b/i', $line)) {
            $parts[] = 'Ring Road Facing';
        }
        if (preg_match('/\bmain\s*(?:boulevard|blvd|road)\b/i', $line)) {
            $parts[] = 'Main Road';
        }

        $roadWidth = null;
        // Handles "100'ft road", "150' Wide Road", "150’’ Road", "80\" road", "70ftrd", "120\"RD", "150rd", "150Ft", "40 Ft Road"
        if (preg_match('/\b(\d{2,3})\s*[\'\"’]{0,2}\s*(?:wide\s*)?(?:ft|feet)?\.?\s*(?:wide\s*)?(?:road|rd)\b|\b(\d{2,3})\s*[\'\"’]{1,2}\s*(?:ft|feet)\b/i', $line, $rm)) {
            $num = $rm[1] !== '' ? $rm[1] : $rm[2];
            $roadWidth = $num . ' ft Road';
            $parts[] = $roadWidth;
        } elseif (preg_match('/\b(\d{2,3})\s*(?:ft|feet)\b(?=\s*(?:back|\)|$|,|\/))/i', $line, $rm)) {
            $roadWidth = $rm[1] . ' ft Road';
            $parts[] = $roadWidth;
        }

        return [
            'is_corner' => $isCorner,
            'road_width' => $roadWidth,
            'corner_road' => $parts ? implode(', ', array_unique($parts)) : null,
        ];
    }

    protected function extractRemarks(string $line, bool $offerRequired, bool $isFinal = false): ?string
    {
        $map = [
            'dp poll clear' => 'DP Pole Clear',
            'dp pol clear' => 'DP Pole Clear',
            'dp pool clear' => 'DP Pole Clear',
            'dp pole clear' => 'DP Pole Clear',
            'db/pole clear' => 'DB/Pole Clear',
            'db pole clear' => 'DB Pole Clear',
            'no db / poll' => 'No DB/Pole',
            'no db, no pole' => 'No DB/Pole',
            'no db' => 'No DB',
            'ndc ready' => 'NDC Ready',
            'ndc signed' => 'NDC Signed',
            'ndc apply' => 'NDC Applied',
            'ndc applied' => 'NDC Applied',
            'non possession' => 'Non Possession',
            'non-possession' => 'Non Possession',
            'possession' => 'Possession',
            'possassion' => 'Possession',
            'direct owner' => 'Direct Owner',
            'direct to owner' => 'Direct Owner',
            'overseas transfer' => 'Overseas Transfer',
            'executive transfer' => 'Executive Transfer',
            'front-back pair' => 'Front-Back Pair',
            'front back pair' => 'Front-Back Pair',
            'front back' => 'Front Back',
            'complete file available' => 'Complete File Available',
            'documents available' => 'Documents Available',
            'document available' => 'Documents Available',
            'paper available' => 'Paper Available',
            'papers available' => 'Paper Available',
            'paper in hand' => 'Paper in Hand',
            'paper not in hand' => 'Paper Not in Hand',
            'paper ni hand' => 'Paper Not in Hand',
            'verification in my hand' => 'Verification in Hand',
            'meeting possible' => 'Meeting Possible',
            'one call deal' => 'One Call Deal',
            '1 call deal' => 'One Call Deal',
            'almost final' => 'Almost Final',
            'urgent sale' => 'Urgent Sale',
            'excess paid' => 'Excess Paid',
            'excess area' => 'Excess Area',
            'all paid' => 'All Paid',
            'transformer clear' => 'Transformer Clear',
            'offer required' => 'Offer Required',
            'cost of land' => 'Cost of Land',
            'land cost' => 'Land Cost',
            'biana' => 'Biana',
            'affidavit' => 'Affidavit',
            'allocation' => 'Allocation',
            'commercial' => 'Commercial',
            'sasta' => 'Sasta',
            'almost' => 'Almost Final',
            'paid' => 'Paid',
            'adc' => 'ADC',
            'dpc' => 'DPC',
            'direct' => 'Direct',
        ];

        $found = [];
        $lower = mb_strtolower($line);
        $skip = [];
        foreach ($map as $needle => $label) {
            if (in_array($needle, $skip, true)) {
                continue;
            }
            if (preg_match('/(?<![\pL\pN])' . preg_quote($needle, '/') . '(?![\pL\pN])/u', $lower)) {
                $found[] = $label;
                if (in_array($needle, ['non possession', 'non-possession'], true)) {
                    $skip[] = 'possession';
                    $skip[] = 'possassion';
                } elseif (in_array($needle, ['direct owner', 'direct to owner'], true)) {
                    $skip[] = 'direct';
                } elseif (in_array($needle, ['all paid', 'excess paid'], true)) {
                    $skip[] = 'paid';
                } elseif (in_array($needle, ['paper not in hand', 'paper ni hand'], true)) {
                    $skip[] = 'paper in hand';
                } elseif ($needle === 'almost final') {
                    $skip[] = 'almost';
                }
            }
        }

        if ($offerRequired && ! in_array('Offer Required', $found, true)) {
            $found[] = 'Offer Required';
        }
        if ($isFinal && ! in_array('Almost Final', $found, true) && ! in_array('Final', $found, true)) {
            $found[] = 'Final';
        }

        return $found ? implode('; ', array_unique($found)) : null;
    }

    protected function detectCombinationType(?string $plot, string $line): ?string
    {
        if (! $plot) {
            return null;
        }
        if (preg_match('/front[\s\-]*back\s*pair/i', $line)) {
            return 'Front-Back Pair';
        }
        if (str_contains($plot, '+') || preg_match('/\bpair\b/i', $line)) {
            $cnt = str_contains($plot, '+') ? count(explode('+', $plot)) : 2;
            return match ($cnt) {
                2 => 'Pair',
                3 => 'Triplet',
                4 => 'Four-Plot Combination',
                default => 'Combined',
            };
        }
        if (preg_match('/^\d+-\d+-\d+$/', $plot)) {
            return 'Triplet';
        }
        if (preg_match('/^\d+-\d+$/', $plot)) {
            return 'Pair';
        }
        return null;
    }

    protected function classifyPropertyType(
        string $line,
        ?string $blockCode,
        ?\App\Models\DhaSubproject $sub,
        ?string $phaseCode,
        bool $commercialSection = false
    ): string {
        if ($phaseCode === '10' || preg_match('/\b(affidavit|allocation)\b/i', $line)) {
            return 'File / Affidavit / Allocation';
        }
        if (preg_match('/\b(plaza|palaza)\b/i', $line)) {
            return 'Plaza';
        }
        if (preg_match('/\b(shop|sector\s*shop)\b/i', $line)) {
            return 'Shop';
        }
        if (preg_match('/\b(office)\b/i', $line)) {
            return 'Office';
        }
        if (preg_match('/\b(house|home|villa)\b/i', $line)) {
            return 'House';
        }
        if (preg_match('/\b(apartment|flat)\b/i', $line)) {
            return 'Apartment';
        }
        if (
            $commercialSection
            || ($blockCode && (str_starts_with($blockCode, 'CCA') || $blockCode === 'MB' || $blockCode === 'OVAL INNER'))
            || ($sub && $sub->category === 'commercial')
            || preg_match('/\b(commercial|commcrial|broadway|cbw)\b/i', $line)
        ) {
            return 'Commercial Plot';
        }
        return 'Residential Plot';
    }

    protected function utf8Safe(?string $val): ?string
    {
        if ($val === null || $val === '') {
            return null;
        }
        $clean = @iconv('UTF-8', 'UTF-8//IGNORE', $val);
        if ($clean === false || $clean === '') {
            $clean = mb_convert_encoding($val, 'UTF-8', 'UTF-8');
        }
        $clean = preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', $clean) ?? $clean;
        $trimmed = trim($clean);
        return $trimmed !== '' ? $trimmed : null;
    }
}
