<?php

namespace App\Services\PropertyCruise\Parser;

class DhaReferenceData
{
    public function phaseAliases(): array
    {
        return config('property_cruise_parser.phase_aliases', []);
    }

    public function blocksByPhase(): array
    {
        return config('property_cruise_parser.blocks_by_phase', []);
    }

    public function detectPhase(string $text): ?string
    {
        $normalized = mb_strtolower($text);
        $matches = [];

        foreach ($this->phaseAliases() as $phase => $aliases) {
            foreach ($aliases as $alias) {
                $pattern = '/(?<![\pL\pN])' . preg_quote(mb_strtolower($alias), '/') . '(?![\pL\pN])/u';
                if (preg_match($pattern, $normalized)) {
                    $matches[$phase] = true;
                    break;
                }
            }
        }

        // "Prism" and "Town" identify Phase 9 only when DHA/Phase 9 context exists.
        if (preg_match('/\bprism\b/u', $normalized)) {
            $matches['9'] = true;
        }
        if (preg_match('/\b9\s*town\b|\bphase\s*9\s*town\b/u', $normalized)) {
            $matches['9'] = true;
        }

        return count($matches) === 1 ? (string) array_key_first($matches) : null;
    }

    public function detectSubProject(string $text, ?string $phase): ?string
    {
        $normalized = mb_strtolower($text);

        if ($phase === '9') {
            if (preg_match('/\bprism\b/u', $normalized)) return 'Prism';
            if (preg_match('/\btown\b/u', $normalized)) return 'Town';
        }

        if ($phase === '8') {
            foreach (config('property_cruise_parser.phase_8_sub_projects', []) as $alias => $label) {
                if (preg_match('/(?<![\pL\pN])' . preg_quote($alias, '/') . '(?![\pL\pN])/u', $normalized)) {
                    return $label;
                }
            }
        }

        return null;
    }

    public function detectBlock(string $text, ?string $phase, ?string $subProject): array
    {
        if (!$phase) {
            return ['block' => null, 'status' => 'not_checked'];
        }

        $key = $phase;
        if ($phase === '9') {
            $key = $subProject === 'Town' ? '9_town' : ($subProject === 'Prism' ? '9_prism' : '9');
        }

        $validBlocks = $this->blocksByPhase()[$key] ?? [];
        if (!$validBlocks) {
            return ['block' => null, 'status' => in_array($phase, ['10','13'], true) ? 'under_development_no_block_map' : 'reference_unavailable'];
        }

        $found = [];
        foreach ($validBlocks as $block) {
            $pattern = '/(?<![\pL\pN])' . preg_quote(mb_strtolower($block), '/') . '(?![\pL\pN])/u';
            if (preg_match($pattern, mb_strtolower($text))) {
                $found[] = $block;
            }
        }

        if (count($found) === 1) return ['block' => $found[0], 'status' => 'valid'];
        if (count($found) > 1) return ['block' => null, 'status' => 'multiple_block_candidates'];
        return ['block' => null, 'status' => 'not_found'];
    }
}
