<?php

namespace App\Services\Communication;

use App\Models\Company;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Property;
use App\Models\User;
use App\Models\WhatsAppMessage;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class WhatsAppCloudApiService
{
    /**
     * Get official Meta Cloud API configuration status.
     * Never displays fake 'connected' status if credentials are unset.
     */
    public function getStatus(): array
    {
        $token = config('services.whatsapp.token');
        $phoneId = config('services.whatsapp.phone_number_id');
        $wabaId = config('services.whatsapp.waba_id');

        $isConfigured = !empty($token) && !empty($phoneId) && !empty($wabaId);

        return [
            'provider' => 'Meta WhatsApp Business Cloud API (Official Graph API v18.0)',
            'status' => $isConfigured ? 'connected' : 'awaiting_credentials',
            'is_configured' => $isConfigured,
            'phone_number_id' => $phoneId ? substr($phoneId, 0, 4) . '***' : null,
            'waba_id' => $wabaId ? substr($wabaId, 0, 4) . '***' : null,
            'webhook_url' => url('/api/v1/webhooks/whatsapp'),
            'required_env' => ['WHATSAPP_TOKEN', 'WHATSAPP_PHONE_NUMBER_ID', 'WHATSAPP_WABA_ID', 'WHATSAPP_VERIFY_TOKEN'],
            'documentation' => 'Requires a verified Meta Business Manager account and registered WhatsApp Business phone number. Unofficial scrapers and web automations are strictly forbidden.',
        ];
    }

    /**
     * Send outbound WhatsApp message using official Meta Cloud API.
     */
    public function sendMessage(
        string $toPhone,
        string $messageBody,
        ?Company $company = null,
        ?User $sender = null,
        ?Lead $lead = null,
        ?string $templateName = null
    ): array {
        $status = $this->getStatus();

        // 1. Record message in local database
        $msg = WhatsAppMessage::create([
            'company_id' => $company?->id ?? $lead?->company_id ?? 1,
            'lead_id' => $lead?->id,
            'sender_user_id' => $sender?->id,
            'recipient_phone' => $toPhone,
            'direction' => 'outbound',
            'template_name' => $templateName,
            'message_body' => $messageBody,
            'status' => $status['is_configured'] ? 'queued' : 'pending_credentials',
        ]);

        // If credentials are not set, return graceful unconfigured status without throwing or faking
        if (!$status['is_configured']) {
            return [
                'success' => false,
                'status' => 'awaiting_credentials',
                'message' => 'WhatsApp message queued locally. Live delivery requires Meta Cloud API credentials in environment.',
                'record' => $msg,
            ];
        }

        // Live API Dispatch (when credentials exist)
        try {
            $response = Http::withToken(config('services.whatsapp.token'))
                ->post("https://graph.facebook.com/v18.0/" . config('services.whatsapp.phone_number_id') . "/messages", [
                    'messaging_product' => 'whatsapp',
                    'to' => preg_replace('/[^0-9]/', '', $toPhone),
                    'type' => 'text',
                    'text' => ['body' => $messageBody],
                ]);

            if ($response->successful()) {
                $waId = $response->json('messages.0.id');
                $msg->update(['status' => 'sent', 'wa_message_id' => $waId]);

                if ($lead) {
                    LeadActivity::create([
                        'lead_id' => $lead->id,
                        'user_id' => $sender?->id,
                        'activity_type' => 'whatsapp',
                        'notes' => "Sent WhatsApp message: \"{$messageBody}\"",
                    ]);
                }

                return ['success' => true, 'status' => 'sent', 'wa_id' => $waId, 'record' => $msg];
            }

            $msg->update(['status' => 'failed']);
            return ['success' => false, 'status' => 'failed', 'error' => $response->body()];
        } catch (\Exception $e) {
            $msg->update(['status' => 'failed']);
            return ['success' => false, 'status' => 'failed', 'error' => $e->getMessage()];
        }
    }

    /**
     * Send property details card via WhatsApp.
     */
    public function shareProperty(Property $property, string $toPhone, User $agent, ?Lead $lead = null): array
    {
        $body = "🏢 *{$property->title}*\n" .
            "📍 Location: {$property->location?->name}, Lahore\n" .
            "💰 Price: PKR " . number_format($property->price) . "\n" .
            "📐 Size: {$property->size} {$property->size_unit->value}\n" .
            "🔗 View Listing: " . url("/properties/{$property->slug}") . "\n\n" .
            "Shared by {$agent->name} (Propert Cruise Verified Partner).";

        return $this->sendMessage($toPhone, $body, $property->company, $agent, $lead, 'property_share');
    }

    /**
     * Process official Meta webhook callback (Verification or Inbound Message).
     */
    public function handleWebhook(array $payload): array
    {
        // 1. Process Message Status Updates (delivered, read)
        if (isset($payload['entry'][0]['changes'][0]['value']['statuses'])) {
            $statusData = $payload['entry'][0]['changes'][0]['value']['statuses'][0];
            $waId = $statusData['id'];
            $newStatus = $statusData['status']; // sent, delivered, read, failed

            WhatsAppMessage::where('wa_message_id', $waId)->update(['status' => $newStatus]);
            return ['status' => 'status_updated', 'wa_id' => $waId, 'new_status' => $newStatus];
        }

        // 2. Process Inbound Messages from Clients
        if (isset($payload['entry'][0]['changes'][0]['value']['messages'])) {
            $msgData = $payload['entry'][0]['changes'][0]['value']['messages'][0];
            $from = $msgData['from'];
            $text = $msgData['text']['body'] ?? '[Media Attachment]';
            $waId = $msgData['id'];

            // Find matching lead by phone
            $lead = Lead::withoutGlobalScopes()->where('phone', 'like', "%{$from}%")->orWhere('whatsapp', 'like', "%{$from}%")->first();

            $inbound = WhatsAppMessage::create([
                'company_id' => $lead?->company_id ?? 1,
                'lead_id' => $lead?->id,
                'recipient_phone' => $from,
                'direction' => 'inbound',
                'message_body' => $text,
                'status' => 'delivered',
                'wa_message_id' => $waId,
            ]);

            if ($lead) {
                LeadActivity::create([
                    'lead_id' => $lead->id,
                    'user_id' => $lead->assigned_user_id,
                    'activity_type' => 'whatsapp_reply',
                    'notes' => "Received inbound WhatsApp: \"{$text}\"",
                ]);
            }

            return ['status' => 'inbound_processed', 'record' => $inbound];
        }

        return ['status' => 'ignored'];
    }
}

