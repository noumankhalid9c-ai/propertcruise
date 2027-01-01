<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Parser\ParseDealerMessagesRequest;
use App\Http\Requests\Parser\StoreDhaLocationRequest;
use App\Http\Requests\Parser\UpdateParserRecordRequest;
use App\Models\DhaBlock;
use App\Models\DhaPhase;
use App\Models\DhaSubproject;
use App\Models\InventoryProperty;
use App\Models\InventorySyncState;
use App\Models\ParserBatch;
use App\Models\ParserMessage;
use App\Models\ParserRecord;
use App\Services\Parser\DhaLocationRegistryService;
use App\Services\Parser\DhaMessageParserService;
use Database\Seeders\DhaRegistrySeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ParserController extends Controller
{
    public function index(Request $request): View
    {
        $batchId = $request->integer('batch_id');
        $statusFilter = $request->string('status')->toString();
        $search = trim($request->string('q')->toString());

        $query = ParserRecord::with(['message:id,message_index,raw_message,additional_contacts', 'inventoryProperty:id']);

        if ($batchId > 0) {
            $query->where('batch_id', $batchId);
        }
        if ($statusFilter === 'needs_review') {
            $query->where(fn ($q) => $q->where('unknown_location_flag', true)->orWhere('confidence_score', '<', 80));
        } elseif (in_array($statusFilter, ['pending_review', 'approved', 'rejected'], true)) {
            $query->where('review_status', $statusFilter);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('plot_number', 'like', "%{$search}%")
                    ->orWhere('block_code', 'like', "%{$search}%")
                    ->orWhere('phase_label', 'like', "%{$search}%")
                    ->orWhere('dealer_name', 'like', "%{$search}%")
                    ->orWhere('estate_name', 'like', "%{$search}%")
                    ->orWhere('contact_number', 'like', "%{$search}%");
            });
        }

        $records = $query->orderByDesc('id')->paginate(30)->withQueryString();
        $batches = ParserBatch::latest()->limit(15)->get();

        // Duplicate warnings against existing Inventory Bank
        $spreadsheetId = InventorySyncState::current()->spreadsheet_id;
        $duplicateWarnings = [];
        foreach ($records as $rec) {
            if (! $rec->plot_number) {
                continue;
            }
            $phaseShort = $rec->phase_label ? trim(str_ireplace('Phase ', '', $rec->phase_label)) : null;
            $dup = InventoryProperty::where('source_sheet_id', $spreadsheetId)
                ->where('is_deleted_from_sheet', false)
                ->where('plot_no', $rec->plot_number)
                ->when($phaseShort, fn ($q) => $q->where('phase', $phaseShort))
                ->when($rec->block_code, fn ($q) => $q->where('block', $rec->block_code))
                ->first(['id', 'dealer_name']);
            if ($dup) {
                $duplicateWarnings[$rec->id] = 'Possible duplicate in Inventory Bank #' . $dup->id . ($dup->dealer_name ? " ({$dup->dealer_name})" : '');
            }
        }

        $summary = [
            'total_messages' => ParserMessage::count(),
            'total_dealers' => ParserMessage::whereNotNull('contact_number')->distinct('contact_number')->count('contact_number'),
            'total_records' => ParserRecord::count(),
            'approved_records' => ParserRecord::where('review_status', 'approved')->count(),
            'review_required' => ParserRecord::where('unknown_location_flag', true)->orWhere('confidence_score', '<', 80)->count(),
            'saved_to_inventory' => ParserRecord::whereNotNull('inventory_property_id')->count(),
        ];

        return view('admin.parser.index', compact('records', 'batches', 'duplicateWarnings', 'summary', 'batchId', 'statusFilter', 'search'));
    }

    public function parse(ParseDealerMessagesRequest $request, DhaMessageParserService $parser): RedirectResponse
    {
        if (DhaPhase::count() === 0) {
            (new DhaRegistrySeeder())->run();
        }
        $raw = trim((string) ($request->validated('raw_messages') ?? ''));
        $sourceType = 'paste';
        $legacyMode = $request->boolean('legacy_mode');

        if ($request->hasFile('txt_file')) {
            $fileContent = (string) file_get_contents($request->file('txt_file')->getRealPath());
            $raw = $raw !== '' ? ($raw . "\n---\n" . $fileContent) : $fileContent;
            $sourceType = $legacyMode ? 'legacy_import' : 'txt_upload';
        } elseif ($legacyMode) {
            $sourceType = 'legacy_import';
        }

        if (mb_strlen($raw) < 3) {
            return back()->with('error', 'Please paste WhatsApp messages or upload a TXT file.');
        }

        $batch = $parser->parseAndStore($raw, $sourceType, $legacyMode, Auth::id());

        return redirect()
            ->route('admin.parser.index', ['batch_id' => $batch->id])
            ->with('success', "Batch {$batch->batch_code}: segmented {$batch->total_messages} message(s) and extracted {$batch->total_records} record(s) for review. Edit if needed, then click Approve & Save to send to Inventory Bank.");
    }

    public function updateRecord(UpdateParserRecordRequest $request, int $id): JsonResponse
    {
        $rec = ParserRecord::findOrFail($id);
        $before = $rec->only(['phase_label', 'block_code', 'plot_number', 'demand_lac', 'size', 'property_type', 'corner_road', 'remarks', 'dealer_name', 'estate_name', 'contact_number']);
        $validated = $request->validated();

        $corrections = $rec->user_corrections ?? [];
        $corrections[] = [
            'at' => now()->toDateTimeString(),
            'user_id' => Auth::id(),
            'before' => $before,
            'after' => $validated,
        ];

        $rec->update(array_merge($validated, [
            'user_corrections' => $corrections,
            'unknown_location_flag' => false,
        ]));

        return response()->json(['ok' => true, 'record' => $rec->fresh()]);
    }

    public function approveAndSave(Request $request, DhaMessageParserService $parser): JsonResponse
    {
        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:parser_records,id',
        ]);

        $res = $parser->commitApprovedToInventory($validated['ids'], Auth::id());

        return response()->json([
            'ok' => true,
            'saved' => $res['saved'],
            'skipped' => $res['skipped_already'],
            'message' => "{$res['saved']} approved record(s) saved to Inventory Bank. {$res['skipped_already']} already saved.",
        ]);
    }

    public function rejectRecords(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:parser_records,id',
        ]);

        $count = ParserRecord::whereIn('id', $validated['ids'])->whereNull('inventory_property_id')->update(['review_status' => 'rejected']);

        return response()->json(['ok' => true, 'rejected' => $count]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $batchId = $request->integer('batch_id');
        $query = ParserRecord::query()->where('review_status', '!=', 'rejected');
        if ($batchId > 0) {
            $query->where('batch_id', $batchId);
        }

        return response()->streamDownload(function () use ($query) {
            $h = fopen('php://output', 'w');
            fwrite($h, "\xEF\xBB\xBF");
            fputcsv($h, ['Date', 'Phase', 'Block', 'Plot No.', 'Demand', 'Size', 'Corner/Road', 'Name', 'Estate Name', 'Contact Number', 'Remarks']);

            $query->orderBy('id')->chunk(250, function ($rows) use ($h) {
                foreach ($rows as $r) {
                    fputcsv($h, [
                        $r->listing_date, $r->phase_label, $r->block_code, $r->plot_number,
                        $r->demand_lac !== null ? (float) $r->demand_lac : '',
                        $r->size, $r->corner_road, $r->dealer_name, $r->estate_name,
                        $r->contact_number, $r->remarks,
                    ]);
                }
            });
            fclose($h);
        }, 'property-cruise-parser-inventory-' . now()->format('Ymd-His') . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function locations(): View
    {
        $phases = DhaPhase::with(['subprojects', 'blocks'])->orderBy('code')->get();
        return view('admin.parser.locations', compact('phases'));
    }

    public function storeLocation(StoreDhaLocationRequest $request): RedirectResponse
    {
        $v = $request->validated();
        $aliases = array_values(array_filter(array_map('trim', explode(',', (string) ($v['aliases'] ?? '')))));

        if ($v['level'] === 'phase') {
            DhaPhase::updateOrCreate(
                ['code' => $v['code'] ?: strtolower(str_replace(' ', '_', $v['name']))],
                ['canonical_name' => $v['name'], 'aliases' => $aliases, 'is_active' => true, 'is_verified' => true]
            );
        } elseif ($v['level'] === 'subproject') {
            DhaSubproject::updateOrCreate(
                ['dha_phase_id' => $v['dha_phase_id'], 'canonical_name' => $v['name']],
                ['category' => $v['category'] ?? 'residential', 'aliases' => $aliases, 'is_active' => true, 'is_verified' => true]
            );
        } else {
            DhaBlock::updateOrCreate(
                ['dha_phase_id' => $v['dha_phase_id'], 'code' => strtoupper($v['code'] ?: $v['name'])],
                ['dha_subproject_id' => $v['dha_subproject_id'] ?? null, 'category' => $v['category'] ?? 'residential', 'aliases' => $aliases, 'is_active' => true, 'is_verified' => true]
            );
        }

        $locationRegistry = app(DhaLocationRegistryService::class);
        $locationRegistry->clearCache();

        return back()->with('success', ucfirst($v['level']) . " '{$v['name']}' saved in DHA Location Registry.");
    }

    public function toggleBlock(int $id): RedirectResponse
    {
        $block = DhaBlock::findOrFail($id);
        $block->update(['is_active' => ! $block->is_active]);
        app(DhaLocationRegistryService::class)->clearCache();
        return back()->with('success', "Block {$block->code} status updated.");
    }
}
