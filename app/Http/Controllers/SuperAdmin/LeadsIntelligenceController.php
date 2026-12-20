<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Intelligence\IngestScraperMessageRequest;
use App\Http\Requests\Intelligence\ReviewIntelPropertyRequest;
use App\Http\Requests\Intelligence\StoreIntelLocationRequest;
use App\Jobs\ProcessScrapedMessageIntelligenceJob;
use App\Models\Block;
use App\Models\City;
use App\Models\Country;
use App\Models\IntelAgent;
use App\Models\IntelDuplicateCandidate;
use App\Models\IntelExtractionLog;
use App\Models\IntelLeadSource;
use App\Models\IntelProperty;
use App\Models\IntelPropertyDemand;
use App\Models\IntelPropertyFeature;
use App\Models\IntelPropertyReview;
use App\Models\IntelSavedSearch;
use App\Models\Phase;
use App\Models\ScraperMessage;
use App\Models\Society;
use App\Models\State;
use App\Services\Audit\AuditLogger;
use App\Services\Intelligence\GlobalLocationResolverService;
use App\Services\Intelligence\PriceNormalizationService;
use App\Services\Intelligence\PropertyIntelligencePipelineService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeadsIntelligenceController extends Controller
{
    public function dashboard(Request $request): View
    {
        $from = $request->input('from');
        $to = $request->input('to');

        $propScope = IntelProperty::query()
            ->when($from, fn (Builder $q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn (Builder $q) => $q->whereDate('created_at', '<=', $to));

        $agentScope = IntelAgent::query()
            ->when($from, fn (Builder $q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn (Builder $q) => $q->whereDate('created_at', '<=', $to));

        $kpis = [
            'total_properties' => (clone $propScope)->count(),
            'new_today' => IntelProperty::whereDate('created_at', today())->count(),
            'total_agents' => (clone $agentScope)->count(),
            'new_agents_today' => IntelAgent::whereDate('created_at', today())->count(),
            'active_properties' => (clone $propScope)->where('status', 'active')->count(),
            'for_sale' => (clone $propScope)->where('intent', 'sale')->count(),
            'for_rent' => (clone $propScope)->where('intent', 'rent')->count(),
            'wanted' => (clone $propScope)->where('intent', 'wanted')->count(),
            'duplicates' => IntelDuplicateCandidate::where('status', 'pending')->count(),
            'price_changes' => IntelPropertyDemand::whereNotNull('change_amount')->where('change_amount', '!=', 0)->count(),
            'pending_reviews' => (clone $propScope)->whereIn('review_status', ['pending', 'needs_review'])->count(),
        ];

        $byCountry = IntelProperty::select('countries.name as label', DB::raw('COUNT(intel_properties.id) as total'))
            ->leftJoin('countries', 'countries.id', '=', 'intel_properties.country_id')
            ->groupBy('countries.name')->orderByDesc('total')->limit(8)->get();

        $byCity = IntelProperty::select('cities.name as label', DB::raw('COUNT(intel_properties.id) as total'))
            ->leftJoin('cities', 'cities.id', '=', 'intel_properties.city_id')
            ->groupBy('cities.name')->orderByDesc('total')->limit(8)->get();

        $bySociety = IntelProperty::select('societies.name as label', DB::raw('COUNT(intel_properties.id) as total'))
            ->leftJoin('societies', 'societies.id', '=', 'intel_properties.society_id')
            ->groupBy('societies.name')->orderByDesc('total')->limit(8)->get();

        $byPhase = IntelProperty::select('phases.name as label', DB::raw('COUNT(intel_properties.id) as total'))
            ->leftJoin('phases', 'phases.id', '=', 'intel_properties.phase_id')
            ->groupBy('phases.name')->orderByDesc('total')->limit(8)->get();

        $leadsOverTime = IntelProperty::select(DB::raw('DATE(created_at) as day'), DB::raw('COUNT(*) as total'))
            ->groupBy('day')->orderBy('day')->limit(14)->get();

        $topAgents = IntelAgent::orderByDesc('total_listings')->limit(6)->get(['name', 'total_listings', 'primary_phone']);

        $priceTrends = IntelPropertyDemand::select(DB::raw('DATE(recorded_at) as day'), DB::raw('AVG(normalized_amount) as avg_amount'))
            ->whereNotNull('normalized_amount')
            ->groupBy('day')->orderBy('day')->limit(14)->get();

        return view('admin.intelligence.dashboard', compact(
            'kpis', 'byCountry', 'byCity', 'bySociety', 'byPhase',
            'leadsOverTime', 'topAgents', 'priceTrends', 'from', 'to'
        ));
    }

    public function ingestMessage(IngestScraperMessageRequest $request): RedirectResponse
    {
        $msg = ScraperMessage::create([
            'user_id' => Auth::id(),
            'batch_uuid' => (string) Str::uuid(),
            'message_index' => 1,
            'raw_message' => $request->validated('raw_message'),
            'status' => 'queued',
            'received_at' => now(),
        ]);

        ProcessScrapedMessageIntelligenceJob::dispatch($msg->id);

        return back()->with('success', "Message #{$msg->id} queued and processed into Leads Intelligence.");
    }

    public function search(Request $request): View
    {
        $query = IntelProperty::with([
            'country:id,name', 'state:id,name', 'city:id,name',
            'society:id,name', 'phase:id,name', 'block:id,name',
            'features', 'agents:id,name,primary_phone', 'source:id,name',
        ])->where('status', '!=', 'merged');

        $this->applySearchFilters($request, $query);

        $allowedSorts = ['id', 'plot_number', 'latest_demand_normalized', 'size_value', 'confidence_score', 'created_at'];
        $sort = in_array($request->input('sort'), $allowedSorts, true) ? $request->input('sort') : 'id';
        $dir = strtolower((string) $request->input('dir')) === 'asc' ? 'asc' : 'desc';

        $properties = $query->orderBy($sort, $dir)->paginate(25)->withQueryString();

        $filters = [
            'countries' => Country::orderBy('name')->get(['id', 'name']),
            'states' => State::orderBy('name')->get(['id', 'name']),
            'cities' => City::orderBy('name')->get(['id', 'name']),
            'societies' => Society::orderBy('name')->get(['id', 'name']),
            'phases' => Phase::orderBy('name')->get(['id', 'name']),
            'blocks' => Block::orderBy('name')->get(['id', 'name']),
            'agents' => IntelAgent::orderBy('name')->get(['id', 'name', 'primary_phone']),
            'sources' => IntelLeadSource::orderBy('name')->get(['id', 'name']),
        ];

        $savedSearches = IntelSavedSearch::where('user_id', Auth::id())->latest()->get();

        return view('admin.intelligence.search', compact('properties', 'filters', 'savedSearches', 'sort', 'dir'));
    }

    public function saveSearch(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'filters' => 'required|array',
        ]);

        IntelSavedSearch::create([
            'user_id' => Auth::id(),
            'name' => $validated['name'],
            'filters' => array_filter($validated['filters'], fn ($v) => $v !== null && $v !== ''),
        ]);

        return back()->with('success', 'Saved search filter preset.');
    }

    public function showProperty(int $id): View
    {
        $property = IntelProperty::with([
            'country', 'state', 'city', 'society', 'phase', 'block',
            'features', 'agents', 'source', 'sourceMessage',
            'demands.agent', 'reviews.reviewer',
        ])->findOrFail($id);

        return view('admin.intelligence.show', compact('property'));
    }

    public function reviewQueue(Request $request): View
    {
        $pendingProperties = IntelProperty::with(['country', 'city', 'society', 'phase', 'block', 'agents', 'sourceMessage'])
            ->whereIn('review_status', ['pending', 'needs_review'])
            ->latest()
            ->paginate(20, ['*'], 'prop_page')
            ->withQueryString();

        $duplicateCandidates = IntelDuplicateCandidate::with(['primaryProperty.society', 'primaryProperty.phase', 'primaryProperty.block', 'duplicateProperty.society', 'duplicateProperty.phase', 'duplicateProperty.block'])
            ->where('status', 'pending')
            ->latest()
            ->get();

        $extractionLogs = IntelExtractionLog::with('message:id,raw_message')->latest()->limit(15)->get();

        return view('admin.intelligence.review', compact('pendingProperties', 'duplicateCandidates', 'extractionLogs'));
    }

    public function reviewProperty(ReviewIntelPropertyRequest $request, int $id): RedirectResponse
    {
        $property = IntelProperty::findOrFail($id);
        $before = $property->only(['plot_number', 'property_type', 'size_raw', 'intent', 'review_status']);
        $action = $request->validated('action');

        DB::transaction(function () use ($property, $request, $before, $action) {
            if ($action === 'approve') {
                $property->update(['review_status' => 'approved']);
            } elseif ($action === 'reject') {
                $property->update(['review_status' => 'rejected', 'status' => 'archived']);
            } else {
                $property->update([
                    'plot_number' => $request->validated('plot_number') ?? $property->plot_number,
                    'property_type' => $request->validated('property_type') ?? $property->property_type,
                    'size_raw' => $request->validated('size_raw') ?? $property->size_raw,
                    'intent' => $request->validated('intent') ?? $property->intent,
                    'review_status' => 'approved',
                ]);
            }

            IntelPropertyReview::create([
                'intel_property_id' => $property->id,
                'scraper_message_id' => $property->source_message_id,
                'reviewer_user_id' => Auth::id(),
                'action' => $action,
                'before_data' => $before,
                'after_data' => $property->fresh()->only(['plot_number', 'property_type', 'size_raw', 'intent', 'review_status']),
                'notes' => $request->validated('notes'),
            ]);
        });

        AuditLogger::log('intel_property_review', $property, $before, $property->fresh()->toArray());

        return back()->with('success', "Property #{$property->id} review action '{$action}' recorded.");
    }

    public function resolveDuplicate(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate(['decision' => 'required|in:merge,separate']);
        $cand = IntelDuplicateCandidate::with(['primaryProperty', 'duplicateProperty'])->findOrFail($id);

        DB::transaction(function () use ($cand, $validated) {
            if ($validated['decision'] === 'merge' && $cand->primaryProperty && $cand->duplicateProperty) {
                $primary = $cand->primaryProperty;
                $dup = $cand->duplicateProperty;

                // Move demands and agents to primary master property
                IntelPropertyDemand::where('intel_property_id', $dup->id)->update(['intel_property_id' => $primary->id]);
                foreach ($dup->agents as $agent) {
                    if (! $primary->agents()->where('intel_agent_id', $agent->id)->exists()) {
                        $primary->agents()->attach($agent->id, ['first_seen_at' => now(), 'last_seen_at' => now(), 'is_active' => true]);
                    }
                }
                $dup->update(['status' => 'merged']);
            }

            $cand->update([
                'status' => $validated['decision'] === 'merge' ? 'merged' : 'separated',
                'reviewed_by_user_id' => Auth::id(),
                'reviewed_at' => now(),
            ]);

            IntelPropertyReview::create([
                'intel_property_id' => $cand->primary_property_id,
                'reviewer_user_id' => Auth::id(),
                'action' => $validated['decision'],
                'notes' => "Duplicate candidate #{$cand->id} marked as {$validated['decision']}.",
            ]);
        });

        return back()->with('success', "Duplicate candidate #{$cand->id} resolved ({$validated['decision']}).");
    }

    public function reprocessMessage(int $messageId, PropertyIntelligencePipelineService $pipeline): RedirectResponse
    {
        $message = ScraperMessage::findOrFail($messageId);
        $res = $pipeline->processMessage($message);

        IntelPropertyReview::create([
            'scraper_message_id' => $message->id,
            'reviewer_user_id' => Auth::id(),
            'action' => 'reprocess',
            'notes' => "Reprocessed message #{$message->id}: {$res['processed_count']} property record(s).",
        ]);

        return back()->with('success', "Reprocessed message #{$message->id} ({$res['processed_count']} property record(s)).");
    }

    public function agents(Request $request): View
    {
        $agents = IntelAgent::with(['country:id,name', 'city:id,name', 'source:id,name'])
            ->when($q = trim((string) $request->input('q', '')), function (Builder $builder) use ($q) {
                $term = '%' . mb_strtolower($q) . '%';
                $builder->whereRaw('LOWER(COALESCE(name, "")) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(primary_phone, "")) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(agency_name, "")) LIKE ?', [$term]);
            })
            ->orderByDesc('last_seen_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.intelligence.agents', compact('agents'));
    }

    public function locations(): View
    {
        $countries = Country::with(['states', 'cities.societies.phases.blocks'])->orderBy('name')->get();
        $unverified = [
            'countries' => Country::where('is_verified', false)->count(),
            'cities' => City::where('is_verified', false)->count(),
            'societies' => Society::where('is_verified', false)->count(),
            'phases' => Phase::where('is_verified', false)->count(),
            'blocks' => Block::where('is_verified', false)->count(),
        ];

        return view('admin.intelligence.locations', compact('countries', 'unverified'));
    }

    public function storeLocation(StoreIntelLocationRequest $request): RedirectResponse
    {
        $v = $request->validated();
        $level = $v['level'];

        match ($level) {
            'country' => Country::firstOrCreate(['name' => $v['name']], [
                'iso_code' => $v['iso_code'] ?? null,
                'currency_code' => $v['currency_code'] ?? 'PKR',
                'phone_code' => $v['phone_code'] ?? null,
                'is_verified' => true,
            ]),
            'state' => State::firstOrCreate(['country_id' => $v['parent_id'], 'name' => $v['name']], ['is_verified' => true]),
            'city' => City::firstOrCreate(['country_id' => Country::first()->id, 'name' => $v['name']], ['state_id' => $v['parent_id'], 'is_verified' => true]),
            'society' => Society::firstOrCreate(['city_id' => $v['parent_id'], 'name' => $v['name']], ['is_verified' => true]),
            'phase' => Phase::firstOrCreate(['society_id' => $v['parent_id'], 'name' => $v['name']], ['is_verified' => true]),
            'block' => Block::firstOrCreate(['phase_id' => $v['parent_id'], 'name' => strtoupper($v['name'])], ['is_verified' => true]),
        };

        return back()->with('success', ucfirst($level) . " '{$v['name']}' saved.");
    }

    public function verifyAllLocations(): RedirectResponse
    {
        Country::where('is_verified', false)->update(['is_verified' => true]);
        State::where('is_verified', false)->update(['is_verified' => true]);
        City::where('is_verified', false)->update(['is_verified' => true]);
        Society::where('is_verified', false)->update(['is_verified' => true]);
        Phase::where('is_verified', false)->update(['is_verified' => true]);
        Block::where('is_verified', false)->update(['is_verified' => true]);

        return back()->with('success', 'All pending unknown locations marked as verified.');
    }

    public function exportProperties(Request $request): StreamedResponse
    {
        $query = IntelProperty::with(['country', 'city', 'society', 'phase', 'block', 'features'])
            ->where('status', '!=', 'merged');
        $this->applySearchFilters($request, $query);

        return response()->streamDownload(function () use ($query) {
            $h = fopen('php://output', 'w');
            fwrite($h, "\xEF\xBB\xBF");
            fputcsv($h, ['ID', 'Country', 'City', 'Society', 'Phase', 'Block', 'Plot Number', 'Type', 'Size', 'Intent', 'Latest Demand', 'Currency', 'Corner', 'Possession', 'Review Status']);
            $query->orderBy('id')->chunk(250, function ($rows) use ($h) {
                foreach ($rows as $r) {
                    fputcsv($h, [
                        $r->id, $r->country?->name, $r->city?->name, $r->society?->name,
                        $r->phase?->name, $r->block?->name, $r->plot_number, $r->property_type,
                        $r->size_raw, $r->intent, $r->latest_demand_normalized, $r->latest_currency,
                        $r->features?->is_corner ? 'Yes' : 'No', $r->features?->possession_status, $r->review_status,
                    ]);
                }
            });
            fclose($h);
        }, 'intel-properties-' . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportAgents(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $h = fopen('php://output', 'w');
            fwrite($h, "\xEF\xBB\xBF");
            fputcsv($h, ['ID', 'Name', 'Primary Phone', 'WhatsApp', 'Agency', 'Country', 'City', 'Total Listings', 'First Seen', 'Last Seen', 'Status']);
            IntelAgent::with(['country', 'city'])->orderBy('id')->chunk(250, function ($rows) use ($h) {
                foreach ($rows as $a) {
                    fputcsv($h, [
                        $a->id, $a->name, $a->primary_phone, $a->whatsapp_number, $a->agency_name,
                        $a->country?->name, $a->city?->name, $a->total_listings,
                        $a->first_seen_at?->toDateTimeString(), $a->last_seen_at?->toDateTimeString(), $a->status,
                    ]);
                }
            });
            fclose($h);
        }, 'intel-agents-' . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportDemands(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $h = fopen('php://output', 'w');
            fwrite($h, "\xEF\xBB\xBF");
            fputcsv($h, ['Demand ID', 'Property ID', 'Plot Number', 'Agent', 'Original Text', 'Amount', 'Unit', 'Currency', 'Normalized', 'Previous', 'Change', 'Recorded At']);
            IntelPropertyDemand::with(['property:id,plot_number', 'agent:id,name'])->orderBy('id')->chunk(250, function ($rows) use ($h) {
                foreach ($rows as $d) {
                    fputcsv($h, [
                        $d->id, $d->intel_property_id, $d->property?->plot_number, $d->agent?->name,
                        $d->original_price_text, $d->numeric_amount, $d->price_unit, $d->currency,
                        $d->normalized_amount, $d->previous_amount, $d->change_amount, $d->recorded_at?->toDateTimeString(),
                    ]);
                }
            });
            fclose($h);
        }, 'intel-demand-history-' . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function importProperties(
        Request $request,
        GlobalLocationResolverService $locationResolver,
        PriceNormalizationService $priceNormalizer
    ): RedirectResponse {
        $request->validate(['csv_file' => 'required|file|mimes:csv,txt|max:10240']);
        $handle = fopen($request->file('csv_file')->getRealPath(), 'r');
        $headers = array_map(fn ($h) => strtolower(trim((string) $h)), fgetcsv($handle) ?: []);

        $imported = 0;
        $skipped = 0;

        DB::transaction(function () use ($handle, $headers, $locationResolver, $priceNormalizer, &$imported, &$skipped) {
            while (($row = fgetcsv($handle)) !== false) {
                $assoc = [];
                foreach ($headers as $i => $h) {
                    $assoc[$h] = trim((string) ($row[$i] ?? ''));
                }
                if (empty($assoc['plot_number'] ?? $assoc['plot number'] ?? '')) {
                    continue;
                }

                $loc = $locationResolver->resolve([
                    'country' => $assoc['country'] ?? 'Pakistan',
                    'city' => $assoc['city'] ?? 'Lahore',
                    'society' => $assoc['society'] ?? null,
                    'phase' => $assoc['phase'] ?? null,
                    'block' => $assoc['block'] ?? null,
                ]);

                $plotNo = $assoc['plot_number'] ?? $assoc['plot number'];
                $exists = IntelProperty::where('plot_number', $plotNo)
                    ->where('society_id', $loc['society']?->id)
                    ->where('phase_id', $loc['phase']?->id)
                    ->where('block_id', $loc['block']?->id)
                    ->exists();

                if ($exists) {
                    $skipped++;
                    continue;
                }

                $price = $priceNormalizer->normalize(
                    $assoc['demand'] ?? null,
                    is_numeric($assoc['amount'] ?? null) ? (float) $assoc['amount'] : null,
                    $assoc['unit'] ?? 'Lac',
                    $assoc['currency'] ?? 'PKR'
                );

                $prop = IntelProperty::create([
                    'country_id' => $loc['country']?->id,
                    'city_id' => $loc['city']?->id,
                    'society_id' => $loc['society']?->id,
                    'phase_id' => $loc['phase']?->id,
                    'block_id' => $loc['block']?->id,
                    'plot_number' => $plotNo,
                    'property_type' => $assoc['type'] ?? 'Plot',
                    'size_raw' => $assoc['size'] ?? null,
                    'intent' => $assoc['intent'] ?? 'sale',
                    'latest_demand_normalized' => $price['normalized_amount'],
                    'latest_currency' => $price['currency'],
                    'review_status' => 'approved',
                ]);
                IntelPropertyFeature::create(['intel_property_id' => $prop->id]);
                $imported++;
            }
        });

        fclose($handle);
        return back()->with('success', "Imported {$imported} properties ({$skipped} duplicate(s) skipped).");
    }

    protected function applySearchFilters(Request $request, Builder $query): void
    {
        foreach (['country_id', 'state_id', 'city_id', 'society_id', 'phase_id', 'block_id', 'source_id'] as $fk) {
            if ($val = $request->integer($fk)) {
                $query->where($fk, $val);
            }
        }
        if ($plot = trim((string) $request->input('plot_number', ''))) {
            $query->where('plot_number', 'like', '%' . $plot . '%');
        }
        if ($type = trim((string) $request->input('property_type', ''))) {
            $query->where('property_type', $type);
        }
        if ($size = trim((string) $request->input('size', ''))) {
            $query->where('size_raw', 'like', '%' . $size . '%');
        }
        if ($intent = trim((string) $request->input('intent', ''))) {
            $query->where('intent', $intent);
        }
        if ($currency = trim((string) $request->input('currency', ''))) {
            $query->where('latest_currency', $currency);
        }
        if (is_numeric($request->input('min_price'))) {
            $query->where('latest_demand_normalized', '>=', (float) $request->input('min_price'));
        }
        if (is_numeric($request->input('max_price'))) {
            $query->where('latest_demand_normalized', '<=', (float) $request->input('max_price'));
        }
        if ($request->filled('is_corner')) {
            $isCorner = $request->boolean('is_corner');
            $query->whereHas('features', fn (Builder $q) => $q->where('is_corner', $isCorner));
        }
        if ($poss = trim((string) $request->input('possession_status', ''))) {
            $query->whereHas('features', fn (Builder $q) => $q->where('possession_status', $poss));
        }
        if ($agentId = $request->integer('agent_id')) {
            $query->whereHas('agents', fn (Builder $q) => $q->where('intel_agents.id', $agentId));
        }
        if ($from = $request->input('date_from')) {
            $query->whereDate('created_at', '>=', $from);
        }
        if ($to = $request->input('date_to')) {
            $query->whereDate('created_at', '<=', $to);
        }
    }
}
