<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\LeadStatus;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\EmployeeActivityLog;
use App\Models\InventoryProperty;
use App\Models\InventoryRequirementComment;
use App\Models\Lead;
use App\Models\User;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WorkspaceInventoryController extends Controller
{
    public function __construct(protected TenantContext $tenantContext)
    {
    }

    protected function resolveTenant(): Company
    {
        $user = Auth::user();
        if ($user && ($user->isSuperAdmin() || $user->isPlatformManager())) {
            $inspectId = session('super_admin_inspecting_agency_id');
            $tenant = $inspectId
                ? Company::find($inspectId)
                : ($this->tenantContext->getTenant() ?? Company::where('is_active', true)->first() ?? Company::first());
            abort_unless($tenant, 403, 'No active agency workspace.');
            return $tenant;
        }

        $tenant = $this->tenantContext->getTenant() ?? $user?->company;
        abort_unless($tenant, 403, 'No active agency workspace.');
        return $tenant;
    }

    public function index(Request $request): View
    {
        $tenant = $this->resolveTenant();

        $baseQuery = InventoryProperty::query()
            ->where('company_id', $tenant->id)
            ->where('is_deleted_from_sheet', false);

        $query = clone $baseQuery;

        if ($search = trim((string) $request->input('search', ''))) {
            $like = '%' . mb_strtolower($search) . '%';
            $query->where(function ($q) use ($like) {
                $q->whereRaw('LOWER(COALESCE(search_text, "")) LIKE ?', [$like])
                  ->orWhereRaw('LOWER(COALESCE(phase, "")) LIKE ?', [$like])
                  ->orWhereRaw('LOWER(COALESCE(block, "")) LIKE ?', [$like])
                  ->orWhereRaw('LOWER(COALESCE(plot_no, "")) LIKE ?', [$like])
                  ->orWhereRaw('LOWER(COALESCE(dealer_name, "")) LIKE ?', [$like])
                  ->orWhereRaw('LOWER(COALESCE(estate, "")) LIKE ?', [$like])
                  ->orWhereRaw('LOWER(COALESCE(remarks, "")) LIKE ?', [$like]);
            });
        }

        if ($phase = trim((string) $request->input('phase', ''))) {
            $query->where('phase', $phase);
        }
        if ($block = trim((string) $request->input('block', ''))) {
            $query->where('block', $block);
        }
        if ($status = trim((string) $request->input('internal_status', ''))) {
            $query->where('internal_status', $status);
        }

        $items = $query
            ->orderByRaw('sort_date IS NULL ASC, sort_date DESC')
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        $starredItems = InventoryProperty::query()
            ->where('company_id', $tenant->id)
            ->where('is_deleted_from_sheet', false)
            ->where('is_starred', true)
            ->orderByDesc('updated_at')
            ->get();

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'available' => (clone $baseQuery)->where('internal_status', 'Available')->count(),
            'leads' => (clone $baseQuery)->where('is_global_lead', true)->count(),
            'starred' => $starredItems->count(),
        ];

        $phases = (clone $baseQuery)->whereNotNull('phase')->where('phase', '!=', '')->distinct()->orderBy('phase')->pluck('phase');
        $blocks = (clone $baseQuery)->whereNotNull('block')->where('block', '!=', '')->distinct()->orderBy('block')->pluck('block');

        return view('tenant.inventory.index', compact('tenant', 'items', 'starredItems', 'stats', 'phases', 'blocks'));
    }

    public function storeManual(Request $request): RedirectResponse
    {
        $tenant = $this->resolveTenant();

        $validated = $request->validate([
            'sheet_date' => 'nullable|string|max:60',
            'phase' => 'required|string|max:60',
            'block' => 'nullable|string|max:60',
            'plot_no' => 'required|string|max:100',
            'demand' => 'nullable|numeric|min:0',
            'size' => 'nullable|string|max:80',
            'property_type' => 'nullable|string|max:80',
            'corner_road' => 'nullable|string|max:120',
            'dealer_name' => 'nullable|string|max:160',
            'estate' => 'nullable|string|max:160',
            'phone_number' => 'nullable|string|max:80',
            'team_member' => 'nullable|string|max:120',
            'requirements' => 'nullable|string|max:2000',
            'remarks' => 'nullable|string|max:2000',
        ]);

        $sheetDate = ! empty($validated['sheet_date']) ? $validated['sheet_date'] : now()->format('d/m/Y');
        $sourceData = [
            'Date' => $sheetDate,
            'Phase' => $validated['phase'],
            'Block' => $validated['block'] ?? '',
            'Plot No.' => $validated['plot_no'],
            'Demand' => isset($validated['demand']) ? (string) $validated['demand'] : '',
            'Size' => $validated['size'] ?? '',
            'Property Type' => $validated['property_type'] ?? 'Residential Plot',
            'Corner/Road' => $validated['corner_road'] ?? '',
            'Name' => $validated['dealer_name'] ?? '',
            'Estate' => $validated['estate'] ?? $tenant->name,
            'Number' => $validated['phone_number'] ?? '',
            'Team Member' => $validated['team_member'] ?? Auth::user()->name,
            'Requirements' => $validated['requirements'] ?? '',
            'Remarks' => $validated['remarks'] ?? '',
        ];

        $prop = InventoryProperty::create([
            'company_id' => $tenant->id,
            'source_sheet_id' => 'agency_' . $tenant->id,
            'source_worksheet' => $tenant->name,
            'source_row_id' => 'ag_' . $tenant->id . '_' . Str::uuid(),
            'source_origin' => 'agency_manual',
            'content_hash' => hash('sha256', json_encode($sourceData, JSON_UNESCAPED_UNICODE)),
            'source_data' => $sourceData,
            'sheet_date' => $sheetDate,
            'phase' => $validated['phase'],
            'block' => $validated['block'] ?? null,
            'plot_no' => $validated['plot_no'],
            'demand' => $validated['demand'] ?? null,
            'size' => $validated['size'] ?? null,
            'property_type' => $validated['property_type'] ?? 'Residential Plot',
            'corner_road' => $validated['corner_road'] ?? null,
            'dealer_name' => $validated['dealer_name'] ?? null,
            'estate' => $validated['estate'] ?? $tenant->name,
            'phone_number' => $validated['phone_number'] ?? null,
            'team_member' => $validated['team_member'] ?? Auth::user()->name,
            'requirements' => $validated['requirements'] ?? null,
            'requirement_status' => ! empty($validated['requirements']) ? 'Open' : 'Open',
            'requirement_updated_at' => ! empty($validated['requirements']) ? now() : null,
            'requirement_updated_by' => ! empty($validated['requirements']) ? Auth::id() : null,
            'remarks' => $validated['remarks'] ?? null,
            'search_text' => mb_strtolower(implode(' | ', array_filter($sourceData))),
            'internal_status' => 'Available',
            'is_locally_edited' => true,
        ]);

        if (! empty($validated['requirements'])) {
            InventoryRequirementComment::create([
                'company_id' => $tenant->id,
                'inventory_property_id' => $prop->id,
                'user_id' => Auth::id(),
                'action' => 'requirement_added',
                'new_value' => trim($validated['requirements']),
                'comment' => 'Added requirement from Inventory Bank: ' . trim($validated['requirements']),
            ]);
        }

        EmployeeActivityLog::withoutGlobalScopes()->create([
            'company_id' => $tenant->id,
            'user_id' => Auth::id(),
            'activity_type' => 'inventory_added',
            'related_type' => InventoryProperty::class,
            'related_id' => $prop->id,
            'description' => "Added inventory {$prop->phase} {$prop->block} {$prop->plot_no}",
            'source' => 'inventory',
            'occurred_at' => now(),
        ]);

        return back()->with('success', 'Property added to your agency Inventory Bank.');
    }

    public function update(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $tenant = $this->resolveTenant();
        $property = InventoryProperty::where('company_id', $tenant->id)->findOrFail($id);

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
            'requirements' => 'nullable|string|max:2000',
            'remarks' => 'nullable|string|max:2000',
            'internal_status' => 'nullable|string|in:' . implode(',', InventoryProperty::STATUSES),
        ]);

        $oldRequirements = trim((string) ($property->requirements ?? ''));
        $newRequirements = array_key_exists('requirements', $validated)
            ? trim((string) ($validated['requirements'] ?? ''))
            : $oldRequirements;
        $requirementsChanged = array_key_exists('requirements', $validated) && $newRequirements !== $oldRequirements;

        $payload = [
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
            'requirements' => array_key_exists('requirements', $validated) ? $validated['requirements'] : $property->requirements,
            'remarks' => array_key_exists('remarks', $validated) ? $validated['remarks'] : $property->remarks,
            'internal_status' => $validated['internal_status'] ?? $property->internal_status,
            'is_locally_edited' => true,
        ];

        if ($requirementsChanged) {
            $payload['requirement_updated_at'] = now();
            $payload['requirement_updated_by'] = Auth::id();
        }

        $property->update($payload);

        if ($requirementsChanged) {
            InventoryRequirementComment::create([
                'company_id' => $tenant->id,
                'inventory_property_id' => $property->id,
                'user_id' => Auth::id(),
                'action' => $oldRequirements === '' ? 'requirement_added' : ($newRequirements === '' ? 'requirement_cleared' : 'requirement_updated'),
                'old_value' => $oldRequirements !== '' ? $oldRequirements : null,
                'new_value' => $newRequirements !== '' ? $newRequirements : null,
                'comment' => $newRequirements !== ''
                    ? ($oldRequirements === '' ? "Added requirement from Inventory Bank: {$newRequirements}" : "Updated requirement: {$newRequirements}")
                    : 'Cleared requirement.',
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'property' => $property->fresh()]);
        }

        return back()->with('success', 'Inventory updated.');
    }

    public function toggleStar(int $id): JsonResponse
    {
        $tenant = $this->resolveTenant();
        $property = InventoryProperty::where('company_id', $tenant->id)->findOrFail($id);
        $property->update(['is_starred' => ! $property->is_starred]);

        return response()->json(['ok' => true, 'is_starred' => $property->is_starred]);
    }

    public function convertToLead(int $id): RedirectResponse
    {
        $tenant = $this->resolveTenant();
        $property = InventoryProperty::where('company_id', $tenant->id)->findOrFail($id);

        if ($property->is_global_lead && $property->converted_lead_id) {
            return back()->with('error', 'Already converted to an Agency Lead.');
        }

        $lead = Lead::withoutGlobalScopes()->create([
            'company_id' => $tenant->id,
            'creator_user_id' => Auth::id(),
            'inventory_property_id' => $property->id,
            'customer_name' => $property->dealer_name ?: 'Agency Inventory Lead',
            'phone' => $property->phone_number ?: '03000000000',
            'preferred_society' => trim(($property->phase ?: '') . ' ' . ($property->block ?: '')),
            'preferred_size' => $property->size,
            'budget' => $property->demand ? (float) $property->demand * 100000 : null,
            'source' => 'agency_inventory',
            'status' => LeadStatus::NEW,
            'assignment_status' => 'unassigned',
            'notes' => $property->remarks,
        ]);

        $property->update([
            'is_global_lead' => true,
            'converted_lead_id' => $lead->id,
            'converted_at' => now(),
            'converted_by_user_id' => Auth::id(),
        ]);

        return back()->with('success', "Converted to Agency Lead {$lead->lead_code}.");
    }

    public function exportCsv(): StreamedResponse
    {
        $tenant = $this->resolveTenant();
        $items = InventoryProperty::where('company_id', $tenant->id)
            ->where('is_deleted_from_sheet', false)
            ->orderByRaw('sort_date IS NULL ASC, sort_date DESC')
            ->get();

        return response()->streamDownload(function () use ($items) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Phase', 'Block', 'Plot No', 'Demand (Lacs)', 'Size', 'Corner/Road', 'Dealer', 'Estate', 'Number', 'Requirements', 'Remarks']);
            foreach ($items as $item) {
                fputcsv($out, [
                    $item->sheet_date, $item->phase, $item->block, $item->plot_no,
                    $item->demand, $item->size, $item->corner_road, $item->dealer_name,
                    $item->estate, $item->phone_number, $item->requirements, $item->remarks,
                ]);
            }
            fclose($out);
        }, 'agency_inventory_' . $tenant->slug . '.csv', ['Content-Type' => 'text/csv']);
    }

    public function requirementsIndex(Request $request): View
    {
        $tenant = $this->resolveTenant();

        $baseQuery = InventoryProperty::query()
            ->where('company_id', $tenant->id)
            ->whereNotNull('requirements')
            ->whereRaw("TRIM(requirements) != ''");

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'open' => (clone $baseQuery)->where(fn ($q) => $q->where('requirement_status', 'Open')->orWhereNull('requirement_status'))->count(),
            'in_progress' => (clone $baseQuery)->where('requirement_status', 'In Progress')->count(),
            'matched' => (clone $baseQuery)->where('requirement_status', 'Matched')->count(),
            'closed' => (clone $baseQuery)->where('requirement_status', 'Closed')->count(),
        ];

        $query = (clone $baseQuery)
            ->with(['requirementUpdatedBy:id,name', 'requirementComments.user:id,name'])
            ->withCount('requirementComments');

        if ($search = trim((string) $request->input('search', ''))) {
            $like = '%' . mb_strtolower($search) . '%';
            $query->where(function ($q) use ($like) {
                $q->whereRaw('LOWER(COALESCE(requirements, "")) LIKE ?', [$like])
                  ->orWhereRaw('LOWER(COALESCE(remarks, "")) LIKE ?', [$like])
                  ->orWhereRaw('LOWER(COALESCE(phase, "")) LIKE ?', [$like])
                  ->orWhereRaw('LOWER(COALESCE(block, "")) LIKE ?', [$like])
                  ->orWhereRaw('LOWER(COALESCE(dealer_name, "")) LIKE ?', [$like]);
            });
        }

        if ($reqStatus = trim((string) $request->input('requirement_status', ''))) {
            $query->where('requirement_status', $reqStatus);
        }

        $items = $query
            ->orderByRaw('COALESCE(requirement_updated_at, updated_at) DESC')
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        $statuses = InventoryProperty::REQUIREMENT_STATUSES;

        return view('tenant.requirements.index', compact('tenant', 'items', 'stats', 'statuses'));
    }

    public function requirementHistory(int $id): JsonResponse
    {
        $tenant = $this->resolveTenant();
        $property = InventoryProperty::where('company_id', $tenant->id)
            ->with(['requirementUpdatedBy:id,name', 'requirementComments.user:id,name'])
            ->findOrFail($id);

        return response()->json([
            'ok' => true,
            'property' => [
                'id' => $property->id,
                'phase' => $property->phase,
                'block' => $property->block,
                'demand' => $property->demand,
                'dealer_name' => $property->dealer_name,
                'phone_number' => $property->phone_number,
                'requirements' => $property->requirements,
                'requirement_status' => $property->requirement_status ?: 'Open',
                'requirement_updated_by_name' => $property->requirementUpdatedBy?->name,
                'requirement_updated_at' => optional($property->requirement_updated_at)->format('d M Y, h:i A'),
            ],
            'history' => $property->requirementComments->map(fn ($c) => [
                'id' => $c->id,
                'action' => $c->action,
                'user_name' => $c->user?->name ?? 'System',
                'comment' => $c->comment,
                'old_value' => $c->old_value,
                'new_value' => $c->new_value,
                'created_at' => optional($c->created_at)->format('d M Y, h:i A'),
                'created_ago' => optional($c->created_at)->diffForHumans(),
            ])->values(),
        ]);
    }

    public function storeRequirementComment(Request $request, int $id): JsonResponse
    {
        $tenant = $this->resolveTenant();
        $property = InventoryProperty::where('company_id', $tenant->id)->findOrFail($id);

        $validated = $request->validate([
            'comment' => 'nullable|string|max:2000',
            'requirement_status' => 'nullable|string|in:' . implode(',', InventoryProperty::REQUIREMENT_STATUSES),
            'requirements' => 'nullable|string|max:2000',
        ]);

        $commentText = trim((string) ($validated['comment'] ?? ''));
        $newStatus = $validated['requirement_status'] ?? null;
        $hasNewReq = array_key_exists('requirements', $validated);
        $newReq = $hasNewReq ? trim((string) ($validated['requirements'] ?? '')) : null;

        $oldStatus = $property->requirement_status ?: 'Open';
        $oldReq = trim((string) ($property->requirements ?? ''));

        $statusChanged = $newStatus !== null && $newStatus !== $oldStatus;
        $reqChanged = $hasNewReq && $newReq !== $oldReq;

        if ($commentText === '' && ! $statusChanged && ! $reqChanged) {
            return response()->json(['ok' => false, 'message' => 'Enter a comment or update status/requirement.'], 422);
        }

        $updates = [
            'requirement_updated_at' => now(),
            'requirement_updated_by' => Auth::id(),
        ];
        if ($statusChanged) {
            $updates['requirement_status'] = $newStatus;
        }
        if ($reqChanged) {
            $updates['requirements'] = $newReq;
        }

        $property->update($updates);

        if ($reqChanged) {
            InventoryRequirementComment::create([
                'company_id' => $tenant->id,
                'inventory_property_id' => $property->id,
                'user_id' => Auth::id(),
                'action' => 'requirement_updated',
                'old_value' => $oldReq !== '' ? $oldReq : null,
                'new_value' => $newReq !== '' ? $newReq : null,
                'comment' => $newReq !== '' ? "Updated requirement: {$newReq}" : 'Cleared requirement.',
            ]);
        }

        if ($statusChanged) {
            InventoryRequirementComment::create([
                'company_id' => $tenant->id,
                'inventory_property_id' => $property->id,
                'user_id' => Auth::id(),
                'action' => 'status_changed',
                'old_value' => $oldStatus,
                'new_value' => $newStatus,
                'comment' => "Changed status from {$oldStatus} to {$newStatus}",
            ]);
        }

        if ($commentText !== '') {
            InventoryRequirementComment::create([
                'company_id' => $tenant->id,
                'inventory_property_id' => $property->id,
                'user_id' => Auth::id(),
                'action' => 'comment',
                'comment' => $commentText,
            ]);
        }

        return $this->requirementHistory($property->id);
    }

    public function destroy(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $tenant = $this->resolveTenant();
        $property = InventoryProperty::where('company_id', $tenant->id)->findOrFail($id);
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
        $tenant = $this->resolveTenant();
        $validated = $request->validate([
            'ids' => 'required|array|min:1|max:1000',
            'ids.*' => 'integer',
        ]);

        $ids = array_values(array_unique($validated['ids']));
        $deletedCount = InventoryProperty::where('company_id', $tenant->id)
            ->whereIn('id', $ids)
            ->delete();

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
}
