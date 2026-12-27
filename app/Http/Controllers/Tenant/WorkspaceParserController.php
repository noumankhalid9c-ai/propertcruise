<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Parser\ParseDealerMessagesRequest;
use App\Models\Company;
use App\Models\ParserBatch;
use App\Models\ParserRecord;
use App\Services\Parser\DhaMessageParserService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class WorkspaceParserController extends Controller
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

        $records = ParserRecord::where('company_id', $tenant->id)
            ->with(['message:id,message_index,raw_message', 'inventoryProperty:id'])
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        $batches = ParserBatch::where('company_id', $tenant->id)->latest()->limit(15)->get();

        return view('tenant.parser.index', compact('tenant', 'records', 'batches'));
    }

    public function parse(ParseDealerMessagesRequest $request, DhaMessageParserService $parser): RedirectResponse
    {
        $tenant = $this->resolveTenant();

        $raw = (string) ($request->input('raw_messages') ?? '');
        $sourceType = 'paste';
        if ($request->hasFile('messages_file')) {
            $raw = file_get_contents($request->file('messages_file')->getRealPath()) ?: '';
            $sourceType = 'txt_upload';
        }

        if (trim($raw) === '') {
            return back()->with('error', 'Please paste WhatsApp dealer messages or upload a TXT file.');
        }

        $batch = $parser->parseAndStore(
            rawInput: $raw,
            sourceType: $sourceType,
            legacyMode: $request->boolean('legacy_mode'),
            userId: Auth::id(),
            companyId: $tenant->id
        );

        return redirect()->route('workspace.parser.index')
            ->with('success', "Parsed {$batch->total_messages} message(s) and saved {$batch->total_records} record(s) into {$tenant->name}'s Inventory Bank.");
    }
}
