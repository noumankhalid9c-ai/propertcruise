<?php

namespace App\Services\Intelligence;

use App\Models\City;
use App\Models\Country;
use App\Models\IntelAgent;

class AgentIntelligenceService
{
    /**
     * Normalize phone preserving country code (e.g. +923214739748, +971501234567).
     */
    public function normalizePhone(?string $raw, ?Country $country = null): ?string
    {
        $raw = trim((string) ($raw ?? ''));
        if ($raw === '') {
            return null;
        }

        $hasPlus = str_starts_with($raw, '+');
        $digits = preg_replace('/\D+/', '', $raw);
        if (! $digits || strlen($digits) < 7) {
            return null;
        }

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
            $hasPlus = true;
        }

        if ($hasPlus) {
            return '+' . $digits;
        }

        // Pakistani local 10 or 11 digit mobile
        if (strlen($digits) === 11 && str_starts_with($digits, '03')) {
            return '+92' . substr($digits, 1);
        }
        if (strlen($digits) === 10 && str_starts_with($digits, '3')) {
            return '+92' . $digits;
        }

        // UAE local 05xxxxxxxx
        if (strlen($digits) === 10 && str_starts_with($digits, '05')) {
            return '+971' . substr($digits, 1);
        }

        $countryCode = $country?->phone_code ?: '+92';
        return str_starts_with($digits, ltrim($countryCode, '+')) ? '+' . $digits : $countryCode . ltrim($digits, '0');
    }

    /**
     * Find by normalized phone (never merge by name similarity alone) or create a new agent.
     */
    public function resolveOrCreate(array $contactData, ?Country $country = null, ?City $city = null, ?int $sourceId = null): ?IntelAgent
    {
        $normPhone = $this->normalizePhone($contactData['phone'] ?? null, $country);
        $normWhatsapp = $this->normalizePhone($contactData['whatsapp'] ?? null, $country) ?? $normPhone;
        $name = trim((string) ($contactData['agent_name'] ?? ''));
        $agency = trim((string) ($contactData['agency_name'] ?? ''));

        if (! $normPhone && $name === '') {
            return null;
        }

        if ($normPhone) {
            $agent = IntelAgent::where('primary_phone', $normPhone)
                ->orWhereJsonContains('additional_phones', $normPhone)
                ->first();

            if ($agent) {
                $agent->update([
                    'name' => $agent->name ?: ($name !== '' ? $name : null),
                    'whatsapp_number' => $agent->whatsapp_number ?: $normWhatsapp,
                    'agency_name' => $agent->agency_name ?: ($agency !== '' ? $agency : null),
                    'last_seen_at' => now(),
                ]);
                return $agent;
            }
        }

        return IntelAgent::create([
            'name' => $name !== '' ? $name : null,
            'primary_phone' => $normPhone,
            'whatsapp_number' => $normWhatsapp,
            'agency_name' => $agency !== '' ? $agency : null,
            'country_id' => $country?->id,
            'city_id' => $city?->id,
            'source_id' => $sourceId,
            'first_seen_at' => now(),
            'last_seen_at' => now(),
            'total_listings' => 0,
            'status' => 'active',
        ]);
    }
}
