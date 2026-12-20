<?php

namespace App\Services\Intelligence;

use App\Models\IntelExtractionLog;
use App\Models\IntelLeadSource;
use App\Models\IntelProperty;
use App\Models\IntelPropertyFeature;
use App\Models\ScraperMessage;
use Illuminate\Support\Facades\DB;
use Throwable;

class PropertyIntelligencePipelineService
{
    public function __construct(
        protected AiPropertyIntelligenceParserService $parser,
        protected GlobalLocationResolverService $locationResolver,
        protected PriceNormalizationService $priceNormalizer,
        protected AgentIntelligenceService $agentService,
        protected DuplicatePropertyIntelligenceService $duplicateService,
        protected DemandHistoryService $demandService,
    ) {}

    /**
     * Process a ScraperMessage through AI extraction, location resolution, price normalization,
     * agent resolution, duplicate detection, and historical demand tracking.
     *
     * @return array{processed_count: int, duplicate_flags: int, log: IntelExtractionLog}
     */
    public function processMessage(ScraperMessage $message): array
    {
        $start = microtime(true);
        $parsed = $this->parser->parse($message->raw_message);
        $source = IntelLeadSource::firstOrCreate(['name' => 'WhatsApp Scraper'], ['channel_type' => 'whatsapp_scraper']);

        $processedCount = 0;
        $duplicateFlags = 0;

        try {
            DB::transaction(function () use ($message, $parsed, $source, &$processedCount, &$duplicateFlags) {
                foreach ($parsed['properties'] as $item) {
                    $loc = $this->locationResolver->resolve($item['location'] ?? []);
                    $propData = $item['property'] ?? [];
                    $priceData = $item['price'] ?? [];
                    $contactData = $item['contact'] ?? [];

                    $normalizedPrice = $this->priceNormalizer->normalize(
                        originalText: $priceData['original_price_text'] ?? null,
                        numericAmount: isset($priceData['numeric_amount']) ? (float) $priceData['numeric_amount'] : null,
                        unit: $priceData['price_unit'] ?? null,
                        currency: $priceData['currency'] ?? ($loc['country']?->currency_code ?: 'PKR'),
                        sizeValue: isset($propData['size_value']) ? (float) $propData['size_value'] : null,
                        sizeUnit: $propData['size_unit'] ?? null,
                    );

                    $agent = $this->agentService->resolveOrCreate(
                        $contactData,
                        $loc['country'],
                        $loc['city'],
                        $source->id
                    );

                    $matchAttrs = [
                        'country_id' => $loc['country']?->id,
                        'state_id' => $loc['state']?->id,
                        'city_id' => $loc['city']?->id,
                        'society_id' => $loc['society']?->id,
                        'phase_id' => $loc['phase']?->id,
                        'block_id' => $loc['block']?->id,
                        'plot_number' => $propData['plot_number'] ?? null,
                        'property_type' => $propData['property_type'] ?? 'Plot',
                    ];

                    $dupResult = $this->duplicateService->detectMatches($matchAttrs);
                    $property = $dupResult['exact_match'];

                    $needsReview = $loc['has_unverified'] || $normalizedPrice['is_suspicious'] || empty($matchAttrs['plot_number']);
                    $confidence = $needsReview ? 70 : 95;

                    if (! $property) {
                        $property = IntelProperty::create(array_merge($matchAttrs, [
                            'sector' => $item['location']['sector'] ?? null,
                            'size_value' => $propData['size_value'] ?? null,
                            'size_unit' => $propData['size_unit'] ?? null,
                            'size_raw' => $propData['size_raw'] ?? null,
                            'intent' => $propData['intent'] ?? 'sale',
                            'latest_currency' => $normalizedPrice['currency'],
                            'status' => 'active',
                            'confidence_score' => $confidence,
                            'review_status' => $needsReview ? 'needs_review' : 'pending',
                            'source_id' => $source->id,
                            'source_message_id' => $message->id,
                            'source_evidence' => ['line' => $item['source_evidence'] ?? null],
                        ]));

                        IntelPropertyFeature::create([
                            'intel_property_id' => $property->id,
                            'is_corner' => (bool) ($propData['is_corner'] ?? false),
                            'possession_status' => $propData['possession_status'] ?? 'unknown',
                            'road_width' => $propData['road_width'] ?? null,
                            'park_facing' => (bool) ($propData['park_facing'] ?? false),
                            'mosque_facing' => (bool) ($propData['mosque_facing'] ?? false),
                            'main_road_facing' => (bool) ($propData['main_road_facing'] ?? false),
                            'extra_features' => $propData['extra_features'] ?? [],
                        ]);

                        foreach ($dupResult['candidates'] as $cand) {
                            $this->duplicateService->recordCandidate($cand['property'], $property, $cand['confidence_score'], $cand['match_reasons']);
                            $duplicateFlags++;
                        }
                    }

                    if ($agent) {
                        $attached = $property->agents()->where('intel_agent_id', $agent->id)->exists();
                        if (! $attached) {
                            $property->agents()->attach($agent->id, [
                                'first_seen_at' => now(),
                                'last_seen_at' => now(),
                                'is_active' => true,
                            ]);
                            $agent->increment('total_listings');
                        } else {
                            $property->agents()->updateExistingPivot($agent->id, ['last_seen_at' => now()]);
                        }
                    }

                    $this->demandService->recordDemand($property, $normalizedPrice, $agent, $message->id);
                    $processedCount++;
                }
            });

            $elapsed = (int) round((microtime(true) - $start) * 1000);
            $log = IntelExtractionLog::create([
                'scraper_message_id' => $message->id,
                'engine' => $parsed['engine'],
                'raw_payload' => $parsed,
                'status' => $parsed['error'] ? 'warning' : 'success',
                'error_message' => $parsed['error'],
                'processing_ms' => $elapsed,
            ]);

            return [
                'processed_count' => $processedCount,
                'duplicate_flags' => $duplicateFlags,
                'log' => $log,
            ];
        } catch (Throwable $e) {
            $elapsed = (int) round((microtime(true) - $start) * 1000);
            $log = IntelExtractionLog::create([
                'scraper_message_id' => $message->id,
                'engine' => $parsed['engine'],
                'raw_payload' => $parsed,
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'processing_ms' => $elapsed,
            ]);

            throw $e;
        }
    }
}
