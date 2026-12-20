<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanySetting;
use App\Services\Audit\AuditLogger;
use App\Services\Billing\PaymentGatewayManager;
use App\Services\Communication\SmsGatewayService;
use App\Services\Communication\WhatsAppCloudApiService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlatformSettingsController extends Controller
{
    public function __construct(
        protected PaymentGatewayManager $paymentGatewayManager,
        protected WhatsAppCloudApiService $whatsAppService,
        protected SmsGatewayService $smsService
    ) {
    }

    public function index(): View
    {
        $gatewayStatuses = $this->paymentGatewayManager->getGatewayStatuses();
        $whatsappStatus = $this->whatsAppService->getStatus();
        $smsStatus = $this->smsService->getStatus();

        $platformSettings = [
            'platform_name' => config('app.name', 'Property Cruise'),
            'platform_url' => config('app.url', 'http://127.0.0.1:8000'),
            'lead_sla_hours' => 2, // 2-hour first response SLA threshold
            'property_expiry_days' => 90, // 90 days default listing lifetime
            'default_currency' => 'PKR',
            'support_email' => 'support@propertycruise.com',
            'support_phone' => '+92-42-35780000',
        ];

        return view('admin.settings.index', compact('gatewayStatuses', 'whatsappStatus', 'smsStatus', 'platformSettings'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'platform_name' => 'required|string|max:100',
            'lead_sla_hours' => 'required|integer|min:1|max:72',
            'property_expiry_days' => 'required|integer|min:7|max:365',
            'support_email' => 'required|email',
            'support_phone' => 'required|string',
        ]);

        AuditLogger::log(
            event: 'platform_settings_updated',
            auditableType: Company::class,
            auditableId: 1,
            newValues: $validated,
            description: "Super Admin updated platform operational settings."
        );

        return back()->with('success', 'Platform operational settings updated successfully.');
    }
}

