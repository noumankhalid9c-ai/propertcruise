<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\LeadStatus;
use App\Http\Controllers\Controller;
use App\Jobs\SyncInventoryBankJob;
use App\Models\Company;
use App\Models\InventoryActivityLog;
use App\Models\InventoryProperty;
use App\Models\InventoryRequirementComment;
use App\Models\InventorySyncState;
use App\Models\Lead;
use App\Models\User;
use App\Services\Inventory\GoogleSheetsInventoryService;
use App\Services\Lead\GlobalLeadManagementService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class InventoryBankController extends Controller
{
    public function index(Request $request): View
    {
        $syncState = InventorySyncState::current();

        $query = $this->buildFilteredQuery($request, $syncState->spreadsheet_id);

        $allowedSorts = [
            'id',
            'source_row_number',
            'sheet_date',
            'phase',
            'block',
            'plot_no',
            'demand',
            'size',
            'property_type',
            'corner_road',
            'dealer_name',
            'estate',
            'internal_status',
            'is_global_lead',
        ];
        $sort = in_array($request->input('sort'), $allowedSorts, true)
            ? $request->input('sort')
            : 'sheet_date';

        $dirParam = strtolower((string) $request->input('dir', ''));
        if (in_array($dirParam, ['asc', 'desc'], true)) {
            $dir = $dirParam;
        } else {
            $dir = $sort === 'sheet_date' ? 'desc' : 'asc';
        }

        $perPage = (int) $request->input('per_page', 50);
        if (! in_array($perPage, [25, 50, 100, 200], true)) {
            $perPage = 50;
        }

        $query->with(['convertedLead:id,lead_code,status,assignment_status,company_id']);

        if ($sort === 'sheet_date') {
            $dir = 'desc';
            $query
                ->orderByRaw('CASE WHEN sort_date IS NULL THEN 1 ELSE 0 END ASC')
                ->orderBy('sort_date', 'desc')
                ->orderBy('source_row_number', 'desc')
                ->orderBy('id', 'desc');
        } else {
            $query
                ->orderBy($sort, $dir)
                ->orderByRaw('CASE WHEN sort_date IS NULL THEN 1 ELSE 0 END ASC')
                ->orderBy('sort_date', 'desc')
                ->orderBy('id', 'desc');
        }

        $properties = $query
            ->paginate($perPage)
            ->withQueryString();

        // Dynamic filter options from actual sheet data
        $baseScope = InventoryProperty::query()
            ->where('source_sheet_id', $syncState->spreadsheet_id)
            ->where('is_deleted_from_sheet', false);

        $filterOptions = [
            'phases' => (clone $baseScope)->whereNotNull('phase')->where('phase', '!=', '')->distinct()->orderBy('phase')->pluck('phase'),
            'blocks' => (clone $baseScope)->whereNotNull('block')->where('block', '!=', '')->distinct()->orderBy('block')->pluck('block'),
            'property_types' => (clone $baseScope)->whereNotNull('property_type')->where('property_type', '!=', '')->distinct()->orderBy('property_type')->pluck('property_type'),
            'sizes' => (clone $baseScope)->whereNotNull('size')->where('size', '!=', '')->distinct()->orderBy('size')->pluck('size'),
            'statuses' => InventoryProperty::STATUSES,
            'corner_roads' => (clone $baseScope)->whereNotNull('corner_road')->where('corner_road', '!=', '')->distinct()->orderBy('corner_road')->pluck('corner_road'),
            'team_members' => (clone $baseScope)->whereNotNull('team_member')->where('team_member', '!=', '')->distinct()->orderBy('team_member')->pluck('team_member'),
        ];

        $stats = [
            'total' => (clone $baseScope)->count(),
            'available' => (clone $baseScope)->where('internal_status', 'Available')->count(),
            'reserved' => (clone $baseScope)->where('internal_status', 'Reserved')->count(),
            'sold' => (clone $baseScope)->where('internal_status', 'Sold')->count(),
            'converted' => (clone $baseScope)->where('is_global_lead', true)->count(),
        ];

        $headers = $syncState->detected_headers ?: [
            'Date', 'Phase', 'Block', 'Plot No.', 'Demand', 'Size',
            'Corner/Road', 'Name', 'Number', 'Remarks', 'WHATAPP', 'Status', 'Team Member',
        ];

        $companies = Company::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $recentLogs = InventoryActivityLog::with('user:id,name')->latest()->limit(12)->get();

        $starredProperties = (clone $baseScope)
            ->with(['convertedLead:id,lead_code,status,assignment_status,company_id'])
            ->where('is_starred', true)
            ->orderByRaw('CASE WHEN sort_date IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('sort_date', 'desc')
            ->orderBy('source_row_number', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        return view('admin.inventory.index', compact(
            'syncState',
            'properties',
            'starredProperties',
            'filterOptions',
            'stats',
            'headers',
            'companies',
            'recentLogs',
            'sort',
            'dir',
            'perPage'
        ));
    }

    public function syncNow(Request $request): JsonResponse|RedirectResponse
    {
        SyncInventoryBankJob::dispatchSync(false, Auth::id());
        $state = InventorySyncState::current()->fresh();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => $state->sync_status !== 'failed',
                'sync_status' => $state->sync_status,
                'last_synced_at' => $state->last_synced_at?->format('d M Y, h:i:s A'),
                'last_synced_human' => $state->last_synced_at?->diffForHumans(),
                'total_synced_count' => $state->total_synced_count,
                'last_added_count' => $state->last_added_count,
                'last_updated_count' => $state->last_updated_count,
                'last_deleted_count' => $state->last_deleted_count,
                'last_sync_error' => $state->last_sync_error,
            ]);
        }

        if ($state->sync_status === 'failed') {
            return back()->with('error', 'Inventory sync failed: ' . $state->last_sync_error);
        }

        return back()->with('success', "Inventory synced: {$state->total_synced_count} records (+{$state->last_added_count} added, {$state->last_updated_count} updated, {$state->last_deleted_count} removed).");
    }

    public function syncStatus(Request $request, GoogleSheetsInventoryService $inventoryService): JsonResponse
    {
        $state = InventorySyncState::current();
        if ($request->boolean('auto')) {
            $state = $inventoryService->syncIfStale($state);
        }

        return response()->json([
            'sync_status' => $state->sync_status,
            'last_synced_at' => $state->last_synced_at?->format('d M Y, h:i:s A'),
            'last_synced_human' => $state->last_synced_at?->diffForHumans(),
            'total_synced_count' => $state->total_synced_count,
            'last_added_count' => $state->last_added_count,
            'last_updated_count' => $state->last_updated_count,
            'last_deleted_count' => $state->last_deleted_count,
            'last_sync_error' => $state->last_sync_error,
            'interval_seconds' => $state->sync_interval_seconds,
        ]);
    }

    public function bulkStatus(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'ids' => 'required|array|min:1|max:1000',
            'ids.*' => 'integer|exists:inventory_properties,id',
            'internal_status' => 'required|string|in:' . implode(',', InventoryProperty::STATUSES),
        ]);

        $newStatus = $validated['internal_status'];
        $ids = array_values(array_unique($validated['ids']));
        $updatedCount = 0;
        $failedCount = 0;

        DB::transaction(function () use ($ids, $newStatus, &$updatedCount, &$failedCount) {
            $records = InventoryProperty::whereIn('id', $ids)->lockForUpdate()->get();

            foreach ($records as $record) {
                $oldStatus = $record->internal_status;
                if ($oldStatus === $newStatus) {
                    $updatedCount++;
                    continue;
                }

                $record->update(['internal_status' => $newStatus]);

                InventoryActivityLog::create([
                    'inventory_property_id' => $record->id,
                    'user_id' => Auth::id(),
                    'action' => 'status_changed',
                    'old_value' => $oldStatus,
                    'new_value' => $newStatus,
                    'description' => "Plot {$record->plot_no} (Phase {$record->phase} {$record->block}) status changed from {$oldStatus} to {$newStatus}.",
                ]);

                $updatedCount++;
            }

            $failedCount = max(0, count($ids) - $records->count());
        });

        $message = "Updated {$updatedCount} property record(s) to '{$newStatus}'." . ($failedCount > 0 ? " ({$failedCount} skipped/not found)" : '');

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'updated_count' => $updatedCount,
                'failed_count' => $failedCount,
                'new_status' => $newStatus,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    public function destroy(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $property = InventoryProperty::findOrFail($id);
        $property->delete();

        $message = 'Property entry deleted from Inventory Bank.';

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'deleted_id' => $id,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    public function bulkDelete(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'ids' => 'required|array|min:1|max:1000',
            'ids.*' => 'integer|exists:inventory_properties,id',
        ]);

        $ids = array_values(array_unique($validated['ids']));
        $deletedCount = InventoryProperty::whereIn('id', $ids)->delete();

        $message = "Deleted {$deletedCount} property record(s) from Inventory Bank.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'deleted_count' => $deletedCount,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    public function update(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $property = InventoryProperty::findOrFail($id);

        $validated = $request->validate([
            'sheet_date' => 'nullable|string|max:60',
            'phase' => 'nullable|string|max:60',
            'block' => 'nullable|string|max:60',
            'plot_no' => 'nullable|string|max:100',
            'demand' => 'nullable|numeric|min:0',
            'size' => 'nullable|string|max:80',
            'property_type' => 'nullable|string|max:80',
            'corner_road' => 'nullable|string|max:120',
            'dealer_name' => 'nullable|string|max:160',
            'estate' => 'nullable|string|max:160',
            'phone_number' => 'nullable|string|max:80',
            'team_member' => 'nullable|string|max:120',
            'remarks' => 'nullable|string|max:2000',
            'requirements' => 'nullable|string|max:2000',
            'internal_status' => 'nullable|string|in:' . implode(',', InventoryProperty::STATUSES),
        ]);

        $sourceData = is_array($property->source_data) ? $property->source_data : [];
        $keyMap = [
            'Date' => $validated['sheet_date'] ?? $property->sheet_date,
            'Phase' => $validated['phase'] ?? $property->phase,
            'Block' => $validated['block'] ?? $property->block,
            'Plot No.' => $validated['plot_no'] ?? $property->plot_no,
            'Demand' => array_key_exists('demand', $validated) && $validated['demand'] !== null ? (string) (float) $validated['demand'] : '',
            'Size' => $validated['size'] ?? $property->size,
            'Corner/Road' => $validated['corner_road'] ?? $property->corner_road,
            'Name' => $validated['dealer_name'] ?? $property->dealer_name,
            'Estate' => $validated['estate'] ?? $property->estate,
            'Number' => $validated['phone_number'] ?? $property->phone_number,
            'Team Member' => $validated['team_member'] ?? $property->team_member,
            'Property Type' => $validated['property_type'] ?? $property->property_type,
            'Requirements' => array_key_exists('requirements', $validated) ? $validated['requirements'] : $property->requirements,
            'Remarks' => array_key_exists('remarks', $validated) ? $validated['remarks'] : $property->remarks,
        ];
        foreach ($keyMap as $k => $v) {
            $sourceData[$k] = (string) ($v ?? '');
        }
        if (array_key_exists('Estate Name', $sourceData)) {
            $sourceData['Estate Name'] = (string) ($validated['estate'] ?? $property->estate ?? '');
        }
        if (array_key_exists('Contact Number', $sourceData)) {
            $sourceData['Contact Number'] = (string) ($validated['phone_number'] ?? $property->phone_number ?? '');
        }

        $oldRequirements = trim((string) ($property->requirements ?? ''));
        $newRequirements = array_key_exists('requirements', $validated)
            ? trim((string) ($validated['requirements'] ?? ''))
            : $oldRequirements;
        $requirementsChanged = array_key_exists('requirements', $validated) && $newRequirements !== $oldRequirements;

        $updatePayload = [
            'sheet_date' => $validated['sheet_date'] ?? $property->sheet_date,
            'phase' => $validated['phase'] ?? $property->phase,
            'block' => $validated['block'] ?? $property->block,
            'plot_no' => $validated['plot_no'] ?? $property->plot_no,
            'demand' => array_key_exists('demand', $validated) ? $validated['demand'] : $property->demand,
            'size' => $validated['size'] ?? $property->size,
            'property_type' => $validated['property_type'] ?? $property->property_type,
            'corner_road' => $validated['corner_road'] ?? $property->corner_road,
            'dealer_name' => $validated['dealer_name'] ?? $property->dealer_name,
            'estate' => $validated['estate'] ?? $property->estate,
            'phone_number' => $validated['phone_number'] ?? $property->phone_number,
            'team_member' => $validated['team_member'] ?? $property->team_member,
            'remarks' => array_key_exists('remarks', $validated) ? $validated['remarks'] : $property->remarks,
            'requirements' => array_key_exists('requirements', $validated) ? $validated['requirements'] : $property->requirements,
            'internal_status' => $validated['internal_status'] ?? $property->internal_status,
            'source_data' => $sourceData,
            'content_hash' => hash('sha256', json_encode($sourceData, JSON_UNESCAPED_UNICODE)),
            'search_text' => mb_strtolower(implode(' | ', array_filter($sourceData))),
            'is_locally_edited' => true,
        ];

        if ($requirementsChanged) {
            $updatePayload['requirement_updated_at'] = now();
            $updatePayload['requirement_updated_by'] = Auth::id();
            if ($oldRequirements === '' && $newRequirements !== '' && ! $property->requirement_status) {
                $updatePayload['requirement_status'] = 'Open';
            }
        }

        $property->update($updatePayload);

        if ($requirementsChanged) {
            $action = $oldRequirements === ''
                ? 'requirement_added'
                : ($newRequirements === '' ? 'requirement_cleared' : 'requirement_updated');

            InventoryRequirementComment::create([
                'inventory_property_id' => $property->id,
                'user_id' => Auth::id(),
                'action' => $action,
                'old_value' => $oldRequirements !== '' ? $oldRequirements : null,
                'new_value' => $newRequirements !== '' ? $newRequirements : null,
                'comment' => $newRequirements !== ''
                    ? ($oldRequirements === '' ? "Added requirement from Inventory Bank: {$newRequirements}" : "Updated requirement: {$newRequirements}")
                    : 'Cleared requirement.',
            ]);
        }

        InventoryActivityLog::create([
            'inventory_property_id' => $property->id,
            'user_id' => Auth::id(),
            'action' => 'edited',
            'new_value' => $property->plot_no ?: ('#' . $property->id),
            'description' => "Edited inventory #{$property->id} (Phase {$property->phase} {$property->block} {$property->plot_no}).",
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Property updated in Inventory Bank.',
                'property' => $property->fresh(),
            ]);
        }

        return back()->with('success', 'Property updated in Inventory Bank.');
    }

    public function toggleStar(int $id): JsonResponse
    {
        $property = InventoryProperty::with('convertedLead:id,lead_code')->findOrFail($id);
        $property->update(['is_starred' => ! $property->is_starred]);

        return response()->json([
            'ok' => true,
            'id' => $property->id,
            'is_starred' => (bool) $property->is_starred,
            'item' => [
                'id' => $property->id,
                'sheet_date' => $property->sheet_date ?: '-',
                'phase' => $property->phase ?: '-',
                'block' => $property->block ?: '-',
                'plot_no' => $property->plot_no ?: '-',
                'demand' => $property->demand !== null ? number_format((float) $property->demand, 0) : '-',
                'size' => $property->size ?: '-',
                'corner_road' => $property->corner_road ?: '-',
                'dealer_name' => $property->dealer_name ?: '-',
                'estate' => $property->estate ?: '-',
                'phone_number' => trim((string) ($property->phone_number ?? $property->source_data['Number'] ?? $property->source_data['Contact Number'] ?? '')) ?: '-',
                'whatsapp_app_url' => $property->whatsappUrl(true),
                'team_member' => trim((string) ($property->team_member ?? $property->source_data['Team Member'] ?? '')) ?: '-',
                'property_type' => $property->property_type ?: '-',
                'requirements' => trim((string) ($property->requirements ?? '')) ?: '-',
                'remarks' => trim((string) ($property->remarks ?? $property->source_data['Remarks'] ?? '')) ?: '-',
                'is_global_lead' => (bool) $property->is_global_lead,
                'lead_code' => $property->convertedLead?->lead_code,
                'lead_url' => $property->converted_lead_id ? route('admin.leads.show', $property->converted_lead_id) : null,
            ],
        ]);
    }

    public function convertToLeads(Request $request, GlobalLeadManagementService $leadService): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'ids' => 'required|array|min:1|max:500',
            'ids.*' => 'integer|exists:inventory_properties,id',
            'company_id' => 'nullable|exists:companies,id',
            'priority' => 'nullable|in:low,medium,high,urgent',
            'notes' => 'nullable|string|max:1000',
        ]);

        /** @var User $admin */
        $admin = Auth::user();
        $ids = array_values(array_unique($validated['ids']));
        $companyId = ! empty($validated['company_id']) ? (int) $validated['company_id'] : null;
        $priority = $validated['priority'] ?? 'medium';
        $extraNotes = trim((string) ($validated['notes'] ?? ''));

        $convertedCount = 0;
        $alreadyConvertedCount = 0;
        $failedCount = 0;
        $createdLeadCodes = [];

        DB::transaction(function () use (
            $ids,
            $admin,
            $leadService,
            $companyId,
            $priority,
            $extraNotes,
            &$convertedCount,
            &$alreadyConvertedCount,
            &$failedCount,
            &$createdLeadCodes
        ) {
            $records = InventoryProperty::whereIn('id', $ids)->lockForUpdate()->get();

            foreach ($records as $item) {
                $existingLead = $item->is_global_lead || $item->converted_lead_id
                    ? true
                    : Lead::withoutGlobalScopes()->where('inventory_property_id', $item->id)->exists();

                if ($existingLead) {
                    $alreadyConvertedCount++;
                    continue;
                }

                try {
                    $customerName = $item->dealer_name ?: ($item->estate ?: 'Inventory Plot #' . ($item->plot_no ?: $item->id));
                    $phone = $item->phone_number ?: 'N/A';
                    $society = $item->phase ? ('DHA Phase ' . $item->phase) : 'DHA Lahore';

                    $summaryParts = array_filter([
                        $item->phase ? "Phase: {$item->phase}" : null,
                        $item->block ? "Block: {$item->block}" : null,
                        $item->plot_no ? "Plot No: {$item->plot_no}" : null,
                        $item->size ? "Size: {$item->size}" : null,
                        $item->demand ? "Demand: {$item->demand} Lacs" : null,
                        $item->corner_road ? "Feature: {$item->corner_road}" : null,
                        $item->estate ? "Estate: {$item->estate}" : null,
                        $item->remarks ? "Remarks: {$item->remarks}" : null,
                        $extraNotes !== '' ? "Admin Note: {$extraNotes}" : null,
                    ]);

                    $lead = $leadService->createGlobalLead(
                        data: [
                            'customer_name' => $customerName,
                            'phone' => $phone,
                            'whatsapp' => $item->source_data['WHATAPP'] ?? $phone,
                            'purpose' => 'for_sale',
                            'preferred_city' => 'Lahore',
                            'preferred_society' => $society,
                            'preferred_property_type' => $item->property_type ?: 'Plot',
                            'preferred_size' => $item->size,
                            'budget' => $item->demand ? ($item->demand * 100000) : null,
                            'source' => 'inventory_bank',
                            'priority' => $priority,
                            'notes' => implode(' | ', $summaryParts),
                        ],
                        admin: $admin,
                        companyId: $companyId,
                        notes: implode(' | ', $summaryParts)
                    );

                    $lead->update([
                        'inventory_property_id' => $item->id,
                        'inventory_source_ref' => $item->source_row_id,
                    ]);

                    $item->update([
                        'is_global_lead' => true,
                        'converted_lead_id' => $lead->id,
                        'converted_at' => now(),
                        'converted_by_user_id' => $admin->id,
                    ]);

                    InventoryActivityLog::create([
                        'inventory_property_id' => $item->id,
                        'user_id' => $admin->id,
                        'action' => 'converted_to_lead',
                        'new_value' => $lead->lead_code,
                        'description' => "Converted inventory #{$item->id} (Plot {$item->plot_no}) to Global Lead {$lead->lead_code}.",
                        'metadata' => ['lead_id' => $lead->id, 'lead_code' => $lead->lead_code],
                    ]);

                    $createdLeadCodes[] = $lead->lead_code;
                    $convertedCount++;
                } catch (Throwable $e) {
                    $failedCount++;
                }
            }
        });

        $message = "{$convertedCount} successfully converted to Global Leads.";
        if ($alreadyConvertedCount > 0) {
            $message .= " {$alreadyConvertedCount} already converted (skipped).";
        }
        if ($failedCount > 0) {
            $message .= " {$failedCount} failed.";
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'selected_count' => count($ids),
                'converted_count' => $convertedCount,
                'already_converted_count' => $alreadyConvertedCount,
                'failed_count' => $failedCount,
                'created_lead_codes' => $createdLeadCodes,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    public function storeManual(Request $request, GoogleSheetsInventoryService $inventoryService): JsonResponse|RedirectResponse
    {
        $syncState = InventorySyncState::current();
        $headers = $syncState->detected_headers ?: [
            'Date', 'Phase', 'Block', 'Plot No.', 'Demand', 'Size',
            'Corner/Road', 'Name', 'Number', 'Remarks', 'WHATAPP', 'Status', 'Team Member',
        ];

        $validated = $request->validate([
            'fields' => 'required|array',
            'internal_status' => 'nullable|string|in:' . implode(',', InventoryProperty::STATUSES),
            'push_to_sheet' => 'nullable|boolean',
        ]);

        $fields = $validated['fields'];
        $assoc = [];
        foreach ($headers as $header) {
            $assoc[$header] = trim((string) ($fields[$header] ?? ''));
        }
        foreach ($fields as $k => $v) {
            if (! array_key_exists($k, $assoc)) {
                $assoc[$k] = trim((string) $v);
            }
        }

        // Require at least Plot No. or Phase + Size/Name
        $plotNo = trim((string) ($assoc['Plot No.'] ?? $assoc['Plot'] ?? ''));
        $phase = trim((string) ($assoc['Phase'] ?? ''));
        $block = trim((string) ($assoc['Block'] ?? ''));

        if ($phase === '' && $plotNo === '') {
            $errorMsg = 'Please enter at least a Phase or Plot No. to add a property.';
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $errorMsg], 422);
            }
            return back()->with('error', $errorMsg);
        }

        // Duplicate check
        $duplicate = InventoryProperty::query()
            ->where('source_sheet_id', $syncState->spreadsheet_id)
            ->where('is_deleted_from_sheet', false)
            ->when($phase !== '', fn ($q) => $q->where('phase', $phase))
            ->when($block !== '', fn ($q) => $q->where('block', $block))
            ->when($plotNo !== '', fn ($q) => $q->where('plot_no', $plotNo))
            ->first();

        if ($duplicate && $plotNo !== '') {
            $dupMsg = "Duplicate detected: Plot {$plotNo} (Phase {$phase} Block {$block}) already exists in Inventory Bank.";
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $dupMsg], 422);
            }
            return back()->with('error', $dupMsg);
        }

        $demandRaw = $assoc['Demand'] ?? '';
        $demandNum = is_numeric(str_replace(',', '', $demandRaw)) ? (float) str_replace(',', '', $demandRaw) : null;

        $property = InventoryProperty::create([
            'source_sheet_id' => $syncState->spreadsheet_id,
            'source_worksheet' => $syncState->worksheet_name,
            'source_row_id' => 'manual:' . Str::uuid(),
            'source_row_number' => ((int) InventoryProperty::where('source_sheet_id', $syncState->spreadsheet_id)->max('source_row_number')) + 1,
            'source_origin' => 'manual',
            'content_hash' => hash('sha256', json_encode($assoc, JSON_UNESCAPED_UNICODE)),
            'source_data' => $assoc,
            'sheet_date' => ($assoc['Date'] ?? '') !== '' ? $assoc['Date'] : now()->format('d/m/Y'),
            'phase' => $phase ?: null,
            'block' => $block ?: null,
            'plot_no' => $plotNo ?: null,
            'demand' => $demandNum,
            'size' => ($assoc['Size'] ?? '') ?: null,
            'property_type' => ($assoc['Property Type'] ?? '') ?: 'Plot',
            'corner_road' => ($assoc['Corner/Road'] ?? '') ?: null,
            'dealer_name' => ($assoc['Name'] ?? $assoc['Dealer Name'] ?? '') ?: null,
            'estate' => ($assoc['Estate'] ?? '') ?: null,
            'phone_number' => ($assoc['Number'] ?? '') ?: null,
            'remarks' => ($assoc['Remarks'] ?? '') ?: null,
            'sheet_status' => ($assoc['Status'] ?? '') ?: null,
            'team_member' => ($assoc['Team Member'] ?? '') ?: null,
            'search_text' => mb_strtolower(implode(' | ', array_filter($assoc))),
            'internal_status' => $validated['internal_status'] ?? 'Available',
            'is_global_lead' => false,
            'is_deleted_from_sheet' => false,
            'last_synced_at' => now(),
        ]);

        $sheetResult = ['pushed' => false, 'message' => 'Property saved to Inventory Bank.'];
        if ($request->boolean('push_to_sheet')) {
            $sheetResult = $inventoryService->appendRowToSheet($syncState, $assoc);
        }

        InventoryActivityLog::create([
            'inventory_property_id' => $property->id,
            'user_id' => Auth::id(),
            'action' => 'manual_added',
            'new_value' => $property->internal_status,
            'description' => "Manually added Plot {$property->plot_no} (Phase {$property->phase} {$property->block}). {$sheetResult['message']}",
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'property_id' => $property->id,
                'pushed_to_sheet' => $sheetResult['pushed'],
                'message' => $sheetResult['message'],
            ]);
        }

        return back()->with('success', $sheetResult['message']);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $syncState = InventorySyncState::current();
        $mode = $request->input('mode', 'filtered'); // all | filtered | selected
        $headers = $syncState->detected_headers ?: [
            'Date', 'Phase', 'Block', 'Plot No.', 'Demand', 'Size',
            'Corner/Road', 'Name', 'Number', 'Remarks', 'WHATAPP', 'Status', 'Team Member',
        ];

        $query = InventoryProperty::query()
            ->where('source_sheet_id', $syncState->spreadsheet_id)
            ->where('is_deleted_from_sheet', false);

        if ($mode === 'selected') {
            $ids = array_filter(array_map('intval', explode(',', (string) $request->input('ids', ''))));
            $query->whereIn('id', $ids ?: [0]);
        } elseif ($mode === 'filtered') {
            $query = $this->buildFilteredQuery($request, $syncState->spreadsheet_id);
        }

        $count = (clone $query)->count();
        InventoryActivityLog::create([
            'user_id' => Auth::id(),
            'action' => 'csv_exported',
            'description' => "Exported {$count} inventory records ({$mode} mode).",
        ]);

        $filename = 'inventory-bank-' . $mode . '-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($query, $headers) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, array_merge(['#'], $headers, ['Internal Status', 'Global Lead', 'Lead Code', 'Last Synced']));

            $query->with('convertedLead:id,lead_code')
                ->orderByRaw('CASE WHEN sort_date IS NULL THEN 1 ELSE 0 END ASC')
                ->orderBy('sort_date', 'desc')
                ->orderBy('source_row_number', 'desc')
                ->orderBy('id', 'desc')
                ->chunk(500, function ($rows) use ($handle, $headers) {
                    foreach ($rows as $row) {
                        $line = [$row->id];
                        foreach ($headers as $h) {
                            $line[] = $row->source_data[$h] ?? '';
                        }
                        $line[] = $row->internal_status;
                        $line[] = $row->is_global_lead ? 'Converted' : 'No';
                        $line[] = $row->convertedLead?->lead_code ?? '';
                        $line[] = $row->last_synced_at?->toDateTimeString() ?? '';
                        fputcsv($handle, $line);
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    protected function buildFilteredQuery(Request $request, string $spreadsheetId): Builder
    {
        $query = InventoryProperty::query()
            ->where('is_deleted_from_sheet', false);

        if ($search = trim((string) $request->input('q', ''))) {
            $term = '%' . mb_strtolower($search) . '%';
            $query->where('search_text', 'like', $term);
        }

        if ($phase = trim((string) $request->input('phase', ''))) {
            $query->where('phase', $phase);
        }

        if ($block = trim((string) $request->input('block', ''))) {
            $query->where('block', $block);
        }

        if ($propertyType = trim((string) $request->input('property_type', ''))) {
            $query->where('property_type', $propertyType);
        }

        if ($size = trim((string) $request->input('size', ''))) {
            $query->where('size', $size);
        }

        if ($status = trim((string) $request->input('status', ''))) {
            $query->where('internal_status', $status);
        }

        if ($cornerRoad = trim((string) $request->input('corner_road', ''))) {
            $query->where('corner_road', $cornerRoad);
        }

        if ($teamMember = trim((string) $request->input('team_member', ''))) {
            $query->where('team_member', $teamMember);
        }

        if ($leadStatus = trim((string) $request->input('lead_status', ''))) {
            if ($leadStatus === 'converted') {
                $query->where('is_global_lead', true);
            } elseif ($leadStatus === 'unconverted') {
                $query->where('is_global_lead', false);
            }
        }

        return $query;
    }
}
