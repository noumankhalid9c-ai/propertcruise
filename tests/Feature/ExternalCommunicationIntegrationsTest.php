<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Lead;
use App\Models\User;
use App\Models\WhatsAppMessage;
use App\Services\Communication\SmsGatewayService;
use App\Services\Communication\WhatsAppCloudApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExternalCommunicationIntegrationsTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected User $agent;
    protected Lead $lead;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::create([
            'name' => 'Signature Realtors',
            'slug' => 'signature-realtors',
            'agency_code' => 'PC-055',
            'email' => 'admin@signature.pk',
            'is_active' => true,
        ]);

        $this->agent = User::create([
            'company_id' => $this->company->id,
            'name' => 'Waleed Senior Consultant',
            'email' => 'waleed@signature.pk',
            'password' => bcrypt('password'),
            'designation' => 'Senior Consultant',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->lead = Lead::create([
            'company_id' => $this->company->id,
            'assigned_user_id' => $this->agent->id,
            'lead_code' => 'PC-LD-88990',
            'customer_name' => 'Major Tariq Mehmood',
            'phone' => '03009876543',
            'whatsapp' => '03009876543',
            'email' => 'tariq.mehmood@gmail.com',
            'budget_max' => 50000000.00,
            'preferred_location' => 'DHA Phase 6, Lahore',
            'status' => 'assigned',
        ]);
    }

    public function test_whatsapp_service_status_indicates_unconfigured_without_fake_connected(): void
    {
        $service = app(WhatsAppCloudApiService::class);
        $status = $service->getStatus();

        $this->assertFalse($status['is_configured']);
        $this->assertEquals('awaiting_credentials', $status['status']);
        $this->assertContains('WHATSAPP_TOKEN', $status['required_env']);
        $this->assertStringContainsString('Unofficial scrapers and web automations are strictly forbidden', $status['documentation']);
    }

    public function test_outbound_whatsapp_message_is_logged_in_database_and_linked_to_lead(): void
    {
        $service = app(WhatsAppCloudApiService::class);

        $result = $service->sendMessage(
            '03009876543',
            'Assalam-o-Alaikum Major Sahib! Confirming our site visit for 1 Kanal in Phase 6 this Sunday at 3 PM.',
            $this->company,
            $this->agent,
            $this->lead,
            'visit_confirmation'
        );

        $this->assertEquals('awaiting_credentials', $result['status']);
        $this->assertDatabaseHas('whatsapp_messages', [
            'company_id' => $this->company->id,
            'lead_id' => $this->lead->id,
            'recipient_phone' => '03009876543',
            'direction' => 'outbound',
            'template_name' => 'visit_confirmation',
        ]);
    }

    public function test_whatsapp_webhook_updates_message_delivery_status(): void
    {
        $service = app(WhatsAppCloudApiService::class);

        $msg = WhatsAppMessage::create([
            'company_id' => $this->company->id,
            'lead_id' => $this->lead->id,
            'recipient_phone' => '03009876543',
            'direction' => 'outbound',
            'message_body' => 'Test tracking delivery',
            'status' => 'sent',
            'wa_message_id' => 'wamid.HBgLMDMwMDk4NzY1NDM=',
        ]);

        $payload = [
            'entry' => [
                [
                    'changes' => [
                        [
                            'value' => [
                                'statuses' => [
                                    [
                                        'id' => 'wamid.HBgLMDMwMDk4NzY1NDM=',
                                        'status' => 'read',
                                        'timestamp' => time(),
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ]
        ];

        $res = $service->handleWebhook($payload);
        $this->assertEquals('status_updated', $res['status']);

        $msg->refresh();
        $this->assertEquals('read', $msg->status);
    }

    public function test_sms_gateway_status_and_otp_formatting(): void
    {
        $smsService = app(SmsGatewayService::class);
        $status = $smsService->getStatus();

        $this->assertArrayHasKey('active_provider', $status);
        $this->assertEquals('PROPERTCRUISE', $status['masking']);
        $this->assertEquals('awaiting_credentials', $status['status']);

        $result = $smsService->sendOtp('03001234567', '778899');
        $this->assertEquals('awaiting_credentials', $result['status']);
        $this->assertStringContainsString('778899', $result['preview']);
        $this->assertStringContainsString('valid for 10 minutes', strtolower($result['preview']));
    }
}

