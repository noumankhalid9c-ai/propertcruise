<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\SocialPost;
use App\Models\WhatsAppMessage;
use App\Services\AI\AiAssistantService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MarketingController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected AiAssistantService $aiService
    ) {
    }

    /**
     * AI-Powered Property Description Generator (English & Urdu).
     */
    public function generateAiCopy(Request $request, int $propertyId): JsonResponse
    {
        $property = Property::findOrFail($propertyId);
        $user = $request->user();

        $enCopy = $this->aiService->generateEnglishDescription($property, $user);
        $urCopy = $this->aiService->generateUrduDescription($property, $user);

        return $this->success([
            'property_id' => $property->id,
            'english_description' => $enCopy,
            'urdu_description' => $urCopy,
        ], 'AI marketing copy generated successfully.');
    }

    /**
     * Schedule social media marketing post.
     */
    public function schedulePost(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'property_id' => 'nullable|exists:properties,id',
            'platform' => 'required|in:facebook,instagram',
            'caption' => 'required|string',
            'hashtags' => 'nullable|array',
            'image_url' => 'nullable|string',
            'scheduled_at' => 'nullable|date',
        ]);

        $company = $this->tenantContext->getTenant();
        $post = SocialPost::create(array_merge($validated, [
            'company_id' => $company->id,
            'created_by_user_id' => $request->user()->id,
            'status' => 'scheduled',
        ]));

        return $this->success($post, 'Social media post scheduled.', 201);
    }

    /**
     * Send or log outbound WhatsApp Business message.
     */
    public function sendWhatsApp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lead_id' => 'nullable|exists:leads,id',
            'recipient_phone' => 'required|string',
            'message_body' => 'required|string',
            'template_name' => 'nullable|string',
        ]);

        $company = $this->tenantContext->getTenant();
        $msg = WhatsAppMessage::create(array_merge($validated, [
            'company_id' => $company->id,
            'sender_user_id' => $request->user()->id,
            'direction' => 'outbound',
            'status' => 'sent',
        ]));

        return $this->success($msg, 'WhatsApp message logged and sent.', 201);
    }
}

