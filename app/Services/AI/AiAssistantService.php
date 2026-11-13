<?php

namespace App\Services\AI;

use App\Models\AiGenerationLog;
use App\Models\Company;
use App\Models\Property;
use App\Models\User;

class AiAssistantService
{
    /**
     * Generate engaging English marketing copy for a property listing.
     */
    public function generateEnglishDescription(Property $property, User $user): string
    {
        $loc = $property->location?->name ?? 'Lahore';
        $size = "{$property->size} {$property->size_unit->value}";
        $price = number_format($property->price) . ' ' . $property->currency;

        $desc = "Introducing an exceptional opportunity in {$loc}! This prime {$size} {$property->property_type} is listed for {$property->purpose->value} at {$price}. ";
        $desc .= "Boasting premium construction, prime road frontage, and immediate possession availability. ";
        $desc .= "Equipped with state-of-the-art utilities including Sui Gas, underground electricity, and 24/7 gated security. ";
        $desc .= "An ideal choice for luxury living or solid investment return in Lahore's most prestigious neighborhood.";

        AiGenerationLog::create([
            'company_id' => $property->company_id,
            'user_id' => $user->id,
            'task_type' => 'property_description_en',
            'prompt' => "Generate English listing for {$size} {$property->property_type} in {$loc}",
            'response_text' => $desc,
        ]);

        return $desc;
    }

    /**
     * Generate Urdu marketing copy for a property listing.
     */
    public function generateUrduDescription(Property $property, User $user): string
    {
        $loc = $property->location?->name ?? 'لاہور';
        $size = "{$property->size} {$property->size_unit->value}";

        $desc = "لاہور کے پرائم لوکیشن ({$loc}) میں شاندار {$size} {$property->property_type} برائے فروخت! ";
        $desc .= "تمام بنیادی سہولیات جیسے بجلی، سوئی گیس، پختہ سڑکیں اور بہترین سیکیورٹی موجود ہے۔ ";
        $desc .= "رہائش اور منافع بخش سرمایہ کاری کے لیے سنہری موقع۔ فوری رابطہ کریں۔";

        AiGenerationLog::create([
            'company_id' => $property->company_id,
            'user_id' => $user->id,
            'task_type' => 'property_description_ur',
            'prompt' => "Generate Urdu listing for {$size} in {$loc}",
            'response_text' => $desc,
        ]);

        return $desc;
    }

    /**
     * AI CRM Assistant: Draft a WhatsApp follow-up message for a lead.
     */
    public function draftLeadFollowup(string $customerName, string $propertyTitle, string $agentName): string
    {
        return "Assalam-o-Alaikum {$customerName}! This is {$agentName} from Propert Cruise. " .
               "Following up regarding your interest in \"{$propertyTitle}\". " .
               "Would you be available for a site visit this Saturday or Sunday? Looking forward to assisting you!";
    }
}

