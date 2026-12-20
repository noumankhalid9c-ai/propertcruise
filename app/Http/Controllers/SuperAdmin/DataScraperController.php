<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\InventoryActivityLog;
use App\Models\InventoryProperty;
use App\Models\InventorySyncState;
use App\Models\Lead;
use App\Models\ScraperBatch;
use App\Models\ScraperExtractedProperty;
use App\Models\ScraperMessage;
use App\Models\User;
use App\Services\Lead\GlobalLeadManagementService;
use App\Services\Scraper\PropertyMessageExtractorService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class DataScraperController extends Controller
{
    public function index(Request $request): View
    {
        $activeBatch = trim((string) $request->input('batch', ''));
        $activeMessageId = $request->integer('message_id');

        $query = ScraperExtractedProperty::query()->with(['message:id,raw_message,dealer_name,dealer_phone', 'inventoryProperty:id,plot_no,internal_status']);

        if ($activeMessageId > 0) {
            $query->where('scraper_message_id', $activeMessageId);
        } elseif ($activeBatch !== '') {
            $query->whereHas('message', fn (Builder $q) => $q->where('batch_uuid', $activeBatch));
        }

        $this->applySavedRecordFilters($request, $query);

        $allowedSorts = [
            'id', 'date_received', 'project', 'phase', 'block', 'plot_number',
            'size', 'property_type', 'demand', 'dealer_name', 'extraction_status',
            'extraction_confidence', 'inventory_conversion_status', 'created_at',
        ];
        $sort = in_array($request->input('sort'), $allowedSorts, true) ? $request->input('sort') : 'id';
        $dir = strtolower((string) $request->input('dir')) === 'asc' ? 'asc' : 'desc';

        $perPage = (int) $request->input('per_page', 25);
        if (! in_array($perPage, [25, 50, 100], true)) {
            $perPage = 25;
        }

        $savedProperties = $query->orderBy($sort, $dir)->paginate($perPage)->withQueryString();

        // Smart duplicate warnings against existing Inventory Bank
        $syncState = InventorySyncState::current();
        $duplicateWarnings = $this->detectDuplicatesForRows($savedProperties->getCollection(), $syncState->spreadsheet_id);

        $stats = [
            'total_messages' => ScraperMessage::count(),
            'total_dealers' => ScraperMessage::whereNotNull('dealer_phone')->distinct('dealer_phone')->count('dealer_phone'),
            'total_saved' => ScraperExtractedProperty::count(),
            'verified_or_extracted' => ScraperExtractedProperty::whereIn('extraction_status', ['Extracted', 'Verified'])->count(),
            'needs_review' => ScraperExtractedProperty::where('extraction_status', 'Needs Review')->count(),
            'high_confidence' => ScraperExtractedProperty::where('extraction_confidence', 'High')->count(),
            'converted' => ScraperExtractedProperty::where('inventory_conversion_status', 'Converted')->count(),
            'not_converted' => ScraperExtractedProperty::where('inventory_conversion_status', '!=', 'Converted')->count(),
        ];

        $filterOptions = [
            'projects' => ScraperExtractedProperty::whereNotNull('project')->where('project', '!=', '')->distinct()->orderBy('project')->pluck('project'),
            'phases' => ScraperExtractedProperty::whereNotNull('phase')->where('phase', '!=', '')->distinct()->orderBy('phase')->pluck('phase'),
            'blocks' => ScraperExtractedProperty::whereNotNull('block')->where('block', '!=', '')->distinct()->orderBy('block')->pluck('block'),
            'sizes' => ScraperExtractedProperty::whereNotNull('size')->where('size', '!=', '')->distinct()->orderBy('size')->pluck('size'),
            'dealers' => ScraperExtractedProperty::whereNotNull('dealer_name')->where('dealer_name', '!=', '')->distinct()->orderBy('dealer_name')->pluck('dealer_name'),
            'dates' => ScraperExtractedProperty::whereNotNull('date_received')->where('date_received', '!=', '')->distinct()->orderByDesc('date_received')->pluck('date_received'),
        ];

        $historyMessages = ScraperMessage::with('user:id,name')->latest()->paginate(10, ['*'], 'msg_page')->withQueryString();
        $recentBatches = ScraperBatch::latest()->limit(8)->get();
        $companies = Company::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        $rawTextPreview = '';
        if ($activeMessageId > 0) {
            $rawTextPreview = (string) (ScraperMessage::find($activeMessageId)?->raw_message ?? '');
        } elseif ($activeBatch !== '') {
            $rawTextPreview = ScraperMessage::where('batch_uuid', $activeBatch)->orderBy('message_index')->pluck('raw_message')->implode("\n----------\n");
        }

        return view('admin.scraper.index', compact(
            'savedProperties',
            'duplicateWarnings',
            'stats',
            'filterOptions',
            'historyMessages',
            'recentBatches',
            'companies',
            'activeBatch',
            'activeMessageId',
            'rawTextPreview',
            'sort',
            'dir',
            'perPage'
        ));
    }

    public function extract(Request $request, PropertyMessageExtractorService $extractor): RedirectResponse
    {
        $validated = $request->validate([
            'raw_messages' => 'nullable|string',
            'txt_file' => 'nullable|file|mimes:txt,md,csv|max:5120',
        ]);

        $rawInput = trim((string) ($validated['raw_messages'] ?? ''));
        if ($request->hasFile('txt_file')) {
            $fileContent = (string) file_get_contents($request->file('txt_file')->getRealPath());
            $rawInput = $rawInput !== '' ? ($rawInput . "\n###\n" . $fileContent) : $fileContent;
        }

        if (mb_strlen($rawInput) < 3) {
            return back()->with('error', 'Please paste WhatsApp messages or upload a TXT file.');
        }

        $res = $extractor->processBatch($rawInput, Auth::id());
        $totalRows = collect($res['messages'])->sum('extracted_count');

        return redirect()
            ->route('admin.scraper.index', ['batch' => $res['batch_uuid']])
            ->with('success', 'Saved ' . count($res['messages']) . " message(s) and {$totalRows} extracted property record(s) into Data Scraper database. Review and convert when ready.");
    }

    public function saveDraft(Request $request, PropertyMessageExtractorService $extractor): RedirectResponse
    {
        $validated = $request->validate([
            'raw_messages' => 'required|string|min:3',
        ]);

        $res = $extractor->saveDraftBatch($validated['raw_messages'], Auth::id());

        return redirect()
            ->route('admin.scraper.index', ['batch' => $res['batch_uuid']])
            ->with('success', 'Saved ' . count($res['messages']) . ' raw message draft(s) to Message History.');
    }

    public function reExtract(int $id, PropertyMessageExtractorService $extractor): RedirectResponse
    {
        $message = ScraperMessage::findOrFail($id);
        $updated = $extractor->reExtractMessage($message);

        return redirect()
            ->route('admin.scraper.index', ['message_id' => $updated->id])
            ->with('success', "Re-extracted {$updated->extracted_count} property record(s) from message #{$updated->id}.");
    }

    public function updateRow(Request $request, int $id): JsonResponse
    {
        $row = ScraperExtractedProperty::findOrFail($id);

        $allowed = [
            'date_received', 'project', 'phase', 'block', 'plot_number', 'property_pair',
            'size', 'property_type', 'demand', 'demand_unit', 'corner', 'facing',
            'road_width', 'possession', 'ndc_status', 'transfer_status', 'documents',
            'dealer_name', 'dealer_phone', 'estate_agency', 'remarks', 'extraction_status',
        ];

        $data = $request->only($allowed);
        if (array_key_exists('demand', $data)) {
            $data['demand'] = is_numeric($data['demand']) ? round((float) $data['demand'], 2) : null;
        }
        if (($data['extraction_status'] ?? null) === 'Verified') {
            $data['is_verified'] = true;
            $data['uncertain_fields'] = [];
        }

        $row->update($data);

        return response()->json(['ok' => true, 'row' => $row->fresh()]);
    }

    public function addRow(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'scraper_message_id' => 'nullable|integer|exists:scraper_messages,id',
            'project' => 'nullable|string|max:120',
            'phase' => 'nullable|string|max:60',
            'block' => 'nullable|string|max:60',
            'plot_number' => 'nullable|string|max:120',
            'size' => 'nullable|string|max:80',
            'property_type' => 'nullable|string|max:60',
            'demand' => 'nullable|numeric',
            'demand_unit' => 'nullable|string|max:20',
            'dealer_name' => 'nullable|string|max:160',
            'dealer_phone' => 'nullable|string|max:80',
            'remarks' => 'nullable|string|max:500',
        ]);

        $msg = ! empty($validated['scraper_message_id'])
            ? ScraperMessage::findOrFail($validated['scraper_message_id'])
            : ScraperMessage::latest()->first();

        if (! $msg) {
            $msg = ScraperMessage::create([
                'user_id' => Auth::id(),
                'batch_uuid' => (string) \Illuminate\Support\Str::uuid(),
                'message_index' => 1,
                'raw_message' => 'Manual entry in Data Scraper',
                'status' => 'extracted',
                'received_at' => now(),
            ]);
        }

        ScraperExtractedProperty::create([
            'batch_id' => $msg->batch_id,
            'scraper_message_id' => $msg->id,
            'date_received' => now()->format('d/m/Y'),
            'message_date' => now()->format('d/m/Y'),
            'extraction_date' => now(),
            'project' => $validated['project'] ?? 'DHA',
            'phase' => $validated['phase'] ?? null,
            'block' => $validated['block'] ?? null,
            'plot_number' => $validated['plot_number'] ?? null,
            'property_pair' => str_contains((string) ($validated['plot_number'] ?? ''), '+') ? $validated['plot_number'] : null,
            'size' => $validated['size'] ?? null,
            'property_type' => $validated['property_type'] ?? 'Residential',
            'demand' => $validated['demand'] ?? null,
            'demand_unit' => $validated['demand_unit'] ?? 'Lac',
            'possession' => 'Unknown',
            'ndc_status' => 'Unknown',
            'transfer_status' => 'Unknown',
            'dealer_name' => $validated['dealer_name'] ?? $msg->dealer_name,
            'dealer_phone' => $validated['dealer_phone'] ?? $msg->dealer_phone,
            'estate_agency' => $msg->estate_name,
            'remarks' => $validated['remarks'] ?? null,
            'extraction_status' => 'Verified',
            'extraction_confidence' => 'High',
            'confidence_score' => 100,
            'is_verified' => true,
            'inventory_conversion_status' => 'Not Converted',
        ]);

        $msg->update(['extracted_count' => $msg->extractedProperties()->count()]);

        return back()->with('success', 'Property record saved to Data Scraper database.');
    }

    public function verifyRows(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:scraper_extracted_properties,id',
        ]);

        ScraperExtractedProperty::whereIn('id', $validated['ids'])->update([
            'is_verified' => true,
            'extraction_status' => 'Verified',
            'uncertain_fields' => [],
        ]);

        return response()->json(['ok' => true, 'count' => count($validated['ids'])]);
    }

    public function deleteRows(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:scraper_extracted_properties,id',
        ]);

        $messageIds = ScraperExtractedProperty::whereIn('id', $validated['ids'])->pluck('scraper_message_id')->unique();
        $deleted = ScraperExtractedProperty::whereIn('id', $validated['ids'])->delete();

        foreach ($messageIds as $mid) {
            if ($msg = ScraperMessage::find($mid)) {
                $msg->update(['extracted_count' => $msg->extractedProperties()->count()]);
            }
        }

        return response()->json(['ok' => true, 'deleted_count' => $deleted]);
    }

    /**
     * Individual conversion from Data Scraper preview modal into Inventory Bank.
     */
    public function convertSingleToInventory(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'phase' => 'nullable|string|max:60',
            'block' => 'nullable|string|max:60',
            'plot_number' => 'nullable|string|max:120',
            'demand' => 'nullable|numeric',
            'demand_unit' => 'nullable|string|max:20',
            'size' => 'nullable|string|max:80',
            'property_type' => 'nullable|string|max:60',
            'corner_road' => 'nullable|string|max:120',
            'dealer_name' => 'nullable|string|max:160',
            'dealer_phone' => 'nullable|string|max:80',
            'estate_agency' => 'nullable|string|max:160',
            'remarks' => 'nullable|string|max:1000',
        ]);

        $row = ScraperExtractedProperty::with('message')->findOrFail($id);
        $syncState = InventorySyncState::current();
        $sourceRowId = 'scraper:' . $row->id;

        if ($row->inventory_conversion_status === 'Converted' || $row->inventory_property_id || InventoryProperty::where('source_sheet_id', $syncState->spreadsheet_id)->where('source_row_id', $sourceRowId)->exists()) {
            return response()->json([
                'ok' => false,
                'already_converted' => true,
                'message' => 'Already Added to Inventory Bank.',
            ], 409);
        }

        // Apply any corrections made in the preview modal before converting
        $row->update([
            'phase' => $validated['phase'] ?? $row->phase,
            'block' => $validated['block'] ?? $row->block,
            'plot_number' => $validated['plot_number'] ?? $row->plot_number,
            'demand' => array_key_exists('demand', $validated) ? $validated['demand'] : $row->demand,
            'demand_unit' => $validated['demand_unit'] ?? $row->demand_unit,
            'size' => $validated['size'] ?? $row->size,
            'property_type' => $validated['property_type'] ?? $row->property_type,
            'dealer_name' => $validated['dealer_name'] ?? $row->dealer_name,
            'dealer_phone' => $validated['dealer_phone'] ?? $row->dealer_phone,
            'estate_agency' => $validated['estate_agency'] ?? $row->estate_agency,
            'remarks' => $validated['remarks'] ?? $row->remarks,
        ]);

        $inventory = DB::transaction(fn () => $this->createInventoryRecordFromScraper($row->fresh('message'), $syncState, $validated['corner_road'] ?? null));

        return response()->json([
            'ok' => true,
            'inventory_property_id' => $inventory->id,
            'message' => 'Successfully converted and added to Inventory Bank.',
        ]);
    }

    /**
     * Bulk conversion with per-record transaction isolation so one failure never affects other eligible records.
     */
    public function saveToInventory(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:scraper_extracted_properties,id',
            'skip_duplicates' => 'nullable|boolean',
        ]);

        $syncState = InventorySyncState::current();
        $skipDuplicates = $request->boolean('skip_duplicates', false);
        $ids = array_values(array_unique($validated['ids']));

        $convertedCount = 0;
        $alreadyConvertedCount = 0;
        $duplicateSkippedCount = 0;
        $failedCount = 0;

        foreach ($ids as $id) {
            try {
                DB::transaction(function () use ($id, $syncState, $skipDuplicates, &$convertedCount, &$alreadyConvertedCount, &$duplicateSkippedCount) {
                    $row = ScraperExtractedProperty::with('message')->where('id', $id)->lockForUpdate()->first();
                    if (! $row) {
                        throw new \RuntimeException('Record not found.');
                    }

                    $sourceRowId = 'scraper:' . $row->id;
                    if ($row->inventory_conversion_status === 'Converted' || $row->inventory_property_id || InventoryProperty::where('source_sheet_id', $syncState->spreadsheet_id)->where('source_row_id', $sourceRowId)->exists()) {
                        $alreadyConvertedCount++;
                        return;
                    }

                    if ($skipDuplicates && $row->plot_number) {
                        $phaseShort = $row->phase ? trim(str_ireplace('Phase ', '', $row->phase)) : null;
                        $sameDealerDup = InventoryProperty::query()
                            ->where('source_sheet_id', $syncState->spreadsheet_id)
                            ->where('is_deleted_from_sheet', false)
                            ->where('plot_no', $row->plot_number)
                            ->when($phaseShort, fn ($q) => $q->where('phase', $phaseShort))
                            ->when($row->block, fn ($q) => $q->where('block', $row->block))
                            ->when($row->dealer_name, fn ($q) => $q->where('dealer_name', $row->dealer_name))
                            ->exists();

                        if ($sameDealerDup) {
                            $duplicateSkippedCount++;
                            return;
                        }
                    }

                    $this->createInventoryRecordFromScraper($row, $syncState);
                    $convertedCount++;
                });
            } catch (Throwable $e) {
                $failedCount++;
                ScraperExtractedProperty::where('id', $id)->update([
                    'inventory_conversion_status' => 'Failed',
                    'conversion_error' => $e->getMessage(),
                ]);
            }
        }

        return response()->json([
            'ok' => true,
            'selected_count' => count($ids),
            'converted_count' => $convertedCount,
            'already_converted_count' => $alreadyConvertedCount,
            'duplicate_skipped_count' => $duplicateSkippedCount,
            'failed_count' => $failedCount,
            'message' => "{$convertedCount} successfully converted, {$alreadyConvertedCount} already converted, {$duplicateSkippedCount} duplicate(s) skipped, {$failedCount} failed.",
        ]);
    }

    public function convertToLeads(Request $request, GlobalLeadManagementService $leadService): JsonResponse
    {
        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:scraper_extracted_properties,id',
            'company_id' => 'nullable|exists:companies,id',
            'priority' => 'nullable|in:low,medium,high,urgent',
        ]);

        /** @var User $admin */
        $admin = Auth::user();
        $companyId = ! empty($validated['company_id']) ? (int) $validated['company_id'] : null;
        $priority = $validated['priority'] ?? 'medium';

        $convertedCount = 0;
        $alreadyConvertedCount = 0;

        DB::transaction(function () use ($validated, $admin, $leadService, $companyId, $priority, &$convertedCount, &$alreadyConvertedCount) {
            $rows = ScraperExtractedProperty::with('message')
                ->whereIn('id', $validated['ids'])
                ->lockForUpdate()
                ->get();

            foreach ($rows as $row) {
                $ref = 'scraper:' . $row->id;
                if ($row->converted_lead_id || Lead::withoutGlobalScopes()->where('inventory_source_ref', $ref)->exists()) {
                    $alreadyConvertedCount++;
                    continue;
                }

                $demandPkr = null;
                if ($row->demand !== null) {
                    $multiplier = strcasecmp((string) $row->demand_unit, 'Crore') === 0 ? 10000000 : 100000;
                    $demandPkr = (float) $row->demand * $multiplier;
                }

                $notes = implode(' | ', array_filter([
                    $row->project ? "Project: {$row->project}" : null,
                    $row->phase ? "Phase: {$row->phase}" : null,
                    $row->block ? "Block: {$row->block}" : null,
                    $row->plot_number ? "Plot: {$row->plot_number}" : null,
                    $row->size ? "Size: {$row->size}" : null,
                    $row->demand !== null ? "Demand: {$row->demand} {$row->demand_unit}" : null,
                    $row->remarks ? "Remarks: {$row->remarks}" : null,
                    "Source Msg #{$row->scraper_message_id}",
                ]));

                $lead = $leadService->createGlobalLead(
                    data: [
                        'customer_name' => $row->dealer_name ?: ($row->estate_agency ?: 'Scraped Plot #' . ($row->plot_number ?: $row->id)),
                        'phone' => $row->dealer_phone ?: 'N/A',
                        'whatsapp' => $row->dealer_phone ?: null,
                        'purpose' => 'for_sale',
                        'preferred_city' => 'Lahore',
                        'preferred_society' => trim(($row->project ?? 'DHA') . ' ' . ($row->phase ?? '')),
                        'preferred_property_type' => $row->property_type ?: 'Residential',
                        'preferred_size' => $row->size,
                        'budget' => $demandPkr,
                        'source' => 'data_scraper',
                        'priority' => $priority,
                        'notes' => $notes,
                    ],
                    admin: $admin,
                    companyId: $companyId,
                    notes: $notes
                );

                $lead->update([
                    'inventory_property_id' => $row->inventory_property_id,
                    'inventory_source_ref' => $ref,
                ]);

                $row->update([
                    'converted_lead_id' => $lead->id,
                    'is_verified' => true,
                    'extraction_status' => 'Verified',
                ]);

                if ($row->message) {
                    $row->message->increment('converted_leads_count');
                }

                $convertedCount++;
            }
        });

        return response()->json([
            'ok' => true,
            'converted_count' => $convertedCount,
            'already_converted_count' => $alreadyConvertedCount,
            'message' => "{$convertedCount} converted to Global Leads. {$alreadyConvertedCount} already converted.",
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $ids = array_filter(array_map('intval', explode(',', (string) $request->input('ids', ''))));
        $query = ScraperExtractedProperty::query();

        if (! empty($ids)) {
            $query->whereIn('id', $ids);
        } else {
            $this->applySavedRecordFilters($request, $query);
        }

        $filename = 'data-scraper-saved-records-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                '#', 'Date Received', 'Project', 'Phase', 'Block', 'Plot Number', 'Property Pair',
                'Size', 'Property Type', 'Demand', 'Demand Unit', 'Corner', 'Facing',
                'Road Width', 'Possession', 'NDC Status', 'Transfer Status', 'Documents',
                'Dealer Name', 'Dealer Phone', 'Estate / Agency', 'Remarks',
                'Confidence', 'Review Status', 'Inventory Status', 'Inventory ID',
            ]);

            $query->orderBy('id')->chunk(250, function ($rows) use ($handle) {
                foreach ($rows as $r) {
                    fputcsv($handle, [
                        $r->id, $r->date_received, $r->project, $r->phase, $r->block, $r->plot_number, $r->property_pair,
                        $r->size, $r->property_type, $r->demand, $r->demand_unit, $r->corner, $r->facing,
                        $r->road_width, $r->possession, $r->ndc_status, $r->transfer_status, $r->documents,
                        $r->dealer_name, $r->dealer_phone, $r->estate_agency, $r->remarks,
                        $r->extraction_confidence, $r->extraction_status, $r->inventory_conversion_status, $r->inventory_property_id,
                    ]);
                }
            });

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    protected function createInventoryRecordFromScraper(
        ScraperExtractedProperty $row,
        InventorySyncState $syncState,
        ?string $overrideCornerRoad = null
    ): InventoryProperty {
        $demandLacs = $row->demand;
        if ($demandLacs !== null && strcasecmp((string) $row->demand_unit, 'Crore') === 0) {
            $demandLacs = round((float) $demandLacs * 100, 2);
        }

        $phaseShort = $row->phase ? trim(str_ireplace('Phase ', '', $row->phase)) : null;
        $cornerRoad = $overrideCornerRoad ?? implode(' ', array_filter([$row->corner, $row->facing, $row->road_width]));

        $sourceData = [
            'Date' => $row->date_received ?: now()->format('d/m/Y'),
            'Phase' => $phaseShort ?: ($row->project ?? ''),
            'Block' => $row->block ?? '',
            'Plot No.' => $row->plot_number ?? '',
            'Demand' => $demandLacs !== null ? (string) $demandLacs : '',
            'Size' => $row->size ?? '',
            'Corner/Road' => $cornerRoad,
            'Name' => $row->dealer_name ?? '',
            'Estate' => $row->estate_agency ?? '',
            'Number' => $row->dealer_phone ?? '',
            'Remarks' => trim(implode(' | ', array_filter([
                $row->remarks,
                $row->possession !== 'Unknown' ? "Possession: {$row->possession}" : null,
                $row->ndc_status !== 'Unknown' ? "NDC: {$row->ndc_status}" : null,
                $row->transfer_status !== 'Unknown' ? "Transfer: {$row->transfer_status}" : null,
                $row->documents,
            ]))),
            'WHATAPP' => 'Send WhatsApp',
            'Status' => 'Available',
            'Team Member' => Auth::user()?->name ?? 'Data Scraper',
        ];

        $inventory = InventoryProperty::create([
            'source_sheet_id' => $syncState->spreadsheet_id,
            'source_worksheet' => 'Data Scraper',
            'source_row_id' => 'scraper:' . $row->id,
            'source_row_number' => ((int) InventoryProperty::where('source_sheet_id', $syncState->spreadsheet_id)->max('source_row_number')) + 1,
            'source_origin' => 'data_scraper',
            'content_hash' => hash('sha256', json_encode($sourceData, JSON_UNESCAPED_UNICODE)),
            'source_data' => $sourceData,
            'sheet_date' => $sourceData['Date'],
            'phase' => $phaseShort ?: null,
            'block' => $row->block,
            'plot_no' => $row->plot_number,
            'demand' => $demandLacs,
            'size' => $row->size,
            'property_type' => $row->property_type ?: 'Residential',
            'corner_road' => $cornerRoad ?: null,
            'dealer_name' => $row->dealer_name,
            'estate' => $row->estate_agency,
            'phone_number' => $row->dealer_phone,
            'remarks' => $sourceData['Remarks'] ?: null,
            'sheet_status' => 'Available',
            'team_member' => Auth::user()?->name ?? 'Data Scraper',
            'search_text' => mb_strtolower(implode(' | ', array_filter($sourceData))),
            'internal_status' => 'Available',
            'is_global_lead' => false,
            'is_deleted_from_sheet' => false,
            'last_synced_at' => now(),
        ]);

        $row->update([
            'inventory_property_id' => $inventory->id,
            'inventory_conversion_status' => 'Converted',
            'converted_at' => now(),
            'conversion_error' => null,
            'is_verified' => true,
            'extraction_status' => 'Verified',
        ]);

        if ($row->message) {
            $row->message->increment('saved_inventory_count');
        }

        InventoryActivityLog::create([
            'inventory_property_id' => $inventory->id,
            'user_id' => Auth::id(),
            'action' => 'scraper_imported',
            'new_value' => 'Available',
            'description' => "Converted from Data Scraper record #{$row->id} (Msg #{$row->scraper_message_id}, Plot {$row->plot_number}).",
        ]);

        return $inventory;
    }

    protected function applySavedRecordFilters(Request $request, Builder $query): void
    {
        if ($search = trim((string) $request->input('q', ''))) {
            $term = '%' . mb_strtolower($search) . '%';
            $query->where(function (Builder $q) use ($term) {
                $q->whereRaw('LOWER(COALESCE(plot_number, "")) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(block, "")) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(phase, "")) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(project, "")) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(dealer_name, "")) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(dealer_phone, "")) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(remarks, "")) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(source_line, "")) LIKE ?', [$term]);
            });
        }

        if ($project = trim((string) $request->input('project', ''))) {
            $query->where('project', $project);
        }
        if ($phase = trim((string) $request->input('phase', ''))) {
            $query->where('phase', $phase);
        }
        if ($block = trim((string) $request->input('block', ''))) {
            $query->where('block', $block);
        }
        if ($size = trim((string) $request->input('size', ''))) {
            $query->where('size', $size);
        }
        if ($dealer = trim((string) $request->input('dealer', ''))) {
            $query->where('dealer_name', $dealer);
        }
        if ($date = trim((string) $request->input('date', ''))) {
            $query->where('date_received', $date);
        }
        if ($reviewStatus = trim((string) $request->input('review_status', ''))) {
            $query->where('extraction_status', $reviewStatus);
        }
        if ($convStatus = trim((string) $request->input('conversion_status', ''))) {
            $query->where('inventory_conversion_status', $convStatus);
        }
        if (is_numeric($request->input('demand_min'))) {
            $query->where('demand', '>=', (float) $request->input('demand_min'));
        }
        if (is_numeric($request->input('demand_max'))) {
            $query->where('demand', '<=', (float) $request->input('demand_max'));
        }
    }

    /**
     * @param  \Illuminate\Support\Collection<int, ScraperExtractedProperty>  $rows
     * @return array<int, string>
     */
    protected function detectDuplicatesForRows($rows, string $spreadsheetId): array
    {
        $warnings = [];

        foreach ($rows as $row) {
            if (! $row->plot_number) {
                continue;
            }

            $phaseShort = $row->phase ? trim(str_ireplace('Phase ', '', $row->phase)) : null;

            $matches = InventoryProperty::query()
                ->where('source_sheet_id', $spreadsheetId)
                ->where('is_deleted_from_sheet', false)
                ->where('plot_no', $row->plot_number)
                ->when($phaseShort, fn ($q) => $q->where('phase', $phaseShort))
                ->when($row->block, fn ($q) => $q->where('block', $row->block))
                ->limit(3)
                ->get(['id', 'dealer_name', 'demand']);

            if ($matches->isNotEmpty()) {
                $sameDealer = $matches->contains(fn ($m) => $row->dealer_name && strcasecmp((string) $m->dealer_name, (string) $row->dealer_name) === 0);
                $dealersList = $matches->pluck('dealer_name')->filter()->unique()->implode(', ');
                $warnings[$row->id] = $sameDealer
                    ? "Exact dealer duplicate in Inventory Bank ({$dealersList})"
                    : "Plot exists in Inventory Bank under other dealer(s): " . ($dealersList ?: 'Unknown');
            }
        }

        return $warnings;
    }
}
