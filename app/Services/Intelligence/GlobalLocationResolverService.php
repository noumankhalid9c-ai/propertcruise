<?php

namespace App\Services\Intelligence;

use App\Models\Block;
use App\Models\City;
use App\Models\Country;
use App\Models\Phase;
use App\Models\Society;
use App\Models\State;

class GlobalLocationResolverService
{
    /**
     * Resolve or temporarily create unverified hierarchical locations without duplicates.
     *
     * @return array{
     *   country: ?Country,
     *   state: ?State,
     *   city: ?City,
     *   society: ?Society,
     *   phase: ?Phase,
     *   block: ?Block,
     *   has_unverified: bool
     * }
     */
    public function resolve(array $locationData): array
    {
        $hasUnverified = false;

        $countryName = $this->clean($locationData['country'] ?? null);
        $stateName = $this->clean($locationData['state'] ?? null);
        $cityName = $this->clean($locationData['city'] ?? null);
        $societyName = $this->clean($locationData['society'] ?? null);
        $phaseName = $this->clean($locationData['phase'] ?? null);
        $blockName = $this->clean($locationData['block'] ?? null);

        $country = null;
        if ($countryName) {
            $country = Country::whereRaw('LOWER(name) = ?', [strtolower($countryName)])->first();
            if (! $country) {
                $country = Country::create([
                    'name' => $countryName,
                    'currency_code' => $this->guessCurrencyForCountry($countryName),
                    'is_verified' => false,
                ]);
                $hasUnverified = true;
            }
        }

        $state = null;
        if ($country && $stateName) {
            $state = State::where('country_id', $country->id)
                ->whereRaw('LOWER(name) = ?', [strtolower($stateName)])
                ->first();
            if (! $state) {
                $state = State::create([
                    'country_id' => $country->id,
                    'name' => $stateName,
                    'is_verified' => false,
                ]);
                $hasUnverified = true;
            }
        }

        $city = null;
        if ($cityName) {
            $cityQuery = City::query()->whereRaw('LOWER(name) = ?', [strtolower($cityName)]);
            if ($country) {
                $cityQuery->where('country_id', $country->id);
            }
            $city = $cityQuery->first();

            if (! $city && $country) {
                $city = City::create([
                    'country_id' => $country->id,
                    'state_id' => $state?->id,
                    'name' => $cityName,
                    'is_verified' => false,
                ]);
                $hasUnverified = true;
            }
        }

        $society = null;
        if ($societyName) {
            $societyQuery = Society::query()->where(function ($q) use ($societyName) {
                $q->whereRaw('LOWER(name) = ?', [strtolower($societyName)]);
            });
            if ($city) {
                $societyQuery->where('city_id', $city->id);
            }
            $society = $societyQuery->first();

            if (! $society && $city) {
                $society = Society::create([
                    'city_id' => $city->id,
                    'name' => $societyName,
                    'is_verified' => false,
                ]);
                $hasUnverified = true;
            }
        }

        $phase = null;
        if ($phaseName && $society) {
            $phase = Phase::where('society_id', $society->id)
                ->whereRaw('LOWER(name) = ?', [strtolower($phaseName)])
                ->first();
            if (! $phase) {
                $phase = Phase::create([
                    'society_id' => $society->id,
                    'name' => $phaseName,
                    'is_verified' => false,
                ]);
                $hasUnverified = true;
            }
        }

        $block = null;
        if ($blockName && $phase) {
            $blockNameNorm = strtoupper($blockName);
            $block = Block::where('phase_id', $phase->id)
                ->whereRaw('UPPER(name) = ?', [$blockNameNorm])
                ->first();
            if (! $block) {
                $block = Block::create([
                    'phase_id' => $phase->id,
                    'name' => $blockNameNorm,
                    'is_verified' => false,
                ]);
                $hasUnverified = true;
            }
        }

        return [
            'country' => $country,
            'state' => $state,
            'city' => $city,
            'society' => $society,
            'phase' => $phase,
            'block' => $block,
            'has_unverified' => $hasUnverified,
        ];
    }

    protected function clean(mixed $val): ?string
    {
        $s = trim((string) ($val ?? ''));
        return ($s === '' || $s === '-' || strtolower($s) === 'null') ? null : $s;
    }

    protected function guessCurrencyForCountry(string $countryName): string
    {
        return match (strtolower($countryName)) {
            'united arab emirates', 'uae' => 'AED',
            'united states', 'usa' => 'USD',
            'united kingdom', 'uk' => 'GBP',
            default => 'PKR',
        };
    }
}
