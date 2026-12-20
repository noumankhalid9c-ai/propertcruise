<?php

namespace App\Services\Parser;

use App\Models\DhaBlock;
use App\Models\DhaPhase;
use App\Models\DhaSubproject;
use Illuminate\Support\Collection;

class DhaLocationRegistryService
{
    /** @var Collection<int, DhaPhase>|null */
    protected ?Collection $phasesCache = null;

    /** @var Collection<int, DhaBlock>|null */
    protected ?Collection $blocksCache = null;

    /** Non-block uppercase tokens that must NEVER be mistaken for a DHA block code */
    public const BLOCK_STOPWORDS = [
        'DHA', 'PH', 'PHASE', 'BLOCK', 'BLK', 'SECTOR', 'SEC', 'PLOT', 'PLOTS',
        'ST', 'RD', 'ROAD', 'FT', 'FEET', 'SQFT', 'SQF', 'RS', 'NO',
        'ON', 'TO', 'IN', 'OF', 'AT', 'FOR', 'BY', 'UP', 'PER', 'VIA', 'WITH',
        'IS', 'AS', 'IT', 'OR', 'AN', 'BE', 'WE', 'ME', 'MY', 'OK', 'VS', 'IF', 'SO',
        'AM', 'PM', 'LAC', 'LACS', 'LAKH', 'LAKHS', 'LQC', 'CR', 'CRORE', 'CRORES',
        'CROR', 'CAROR', 'CORE', 'KAROR', 'KANAL', 'MARLA', 'MARLAS', 'MARLE', 'MRLA',
        'DEMAND', 'OFFER', 'PAIR', 'COR', 'CORNER', 'CONER', 'MAIN', 'PARK', 'NEAR',
        'BED', 'STORY', 'RENT', 'PKR', 'LAHORE', 'LAHOR', 'LHR', 'FBR', 'PO',
        'DB', 'DP', 'DPC', 'NDC', 'ADC', 'AC', 'URGENT', 'SALE', 'FINAL', 'DIRECT',
        'BIANA', 'PAID', 'CASH', 'ALL', 'ONE', 'G4',
    ];

    public function clearCache(): void
    {
        $this->phasesCache = null;
        $this->blocksCache = null;
    }

    /**
     * @return Collection<int, DhaPhase>
     */
    protected function getPhases(): Collection
    {
        if ($this->phasesCache === null) {
            $this->phasesCache = DhaPhase::with(['subprojects' => fn ($q) => $q->where('is_active', true)])
                ->where('is_active', true)
                ->get();
        }

        return $this->phasesCache;
    }

    /**
     * @return Collection<int, DhaBlock>
     */
    protected function getBlocks(): Collection
    {
        if ($this->blocksCache === null) {
            $this->blocksCache = DhaBlock::with('subproject')
                ->where('is_active', true)
                ->get();
        }

        return $this->blocksCache;
    }

    /**
     * Detect inline phase prefix at the start of a listing line (e.g. "6/MB-185/62@800", "9p/H-34@310", "9Town D 693/72@153", "Phase 1 G-89@1225").
     *
     * @return array{phase: ?DhaPhase, subproject: ?DhaSubproject, ambiguous_phase: bool, remainder: string}|null
     */
    public function extractInlinePhasePrefix(string $line): ?array
    {
        $phases = $this->getPhases();

        // Format A: "6/MB-185/62@800", "8/V 1045@445", "9p/H-34@310", "9t/A-12@150"
        if (preg_match('/^(9p|9t|1[0-2]|[1-9])\s*\/\s*([A-Z]{1,3}\d?\s*[-_.\s#\/]*\d+.*)$/i', $line, $m)) {
            $tok = strtolower($m[1]);
            $code = match ($tok) {
                '9p' => '9_prism',
                '9t' => '9_town',
                default => $tok,
            };
            $phase = $phases->firstWhere('code', $code);
            if ($phase) {
                $defaultSub = $code === '8' ? $phase->subprojects->firstWhere('canonical_name', 'Phase 8 Main') : null;
                return [
                    'phase' => $phase,
                    'subproject' => $defaultSub,
                    'ambiguous_phase' => false,
                    'remainder' => trim($m[2]),
                ];
            }
        }

        // Format B: "9Town D 693/72@153", "Dha Phase 9 Prism D-35 @ 1350", "Phase 1 G-89 @ 1225" (only when remainder has a listing payload!)
        if (preg_match('/^(?:(?:dha|lahore|lhr)\s+)?(?:(?:ph(?:ase)?[\s.\-–—]*)(9\s*(?:towa?n|prism|t|p)|1[0-2]|[1-8])|9\s*(towa?n|prism|p|t))\s*[,:\-–—]?\s+(.+)$/i', $line, $m)) {
            $remainder = trim($m[3]);
            $hasRealPayload = preg_match('/[@=]/', $remainder)
                || (preg_match('/\b\d+\s*(?:lac|lacs|crore|cr|cror|caror)\b/i', $remainder) && ! preg_match('/^(?:plot|plots|confirmed|direct|urgent|for\s*sale|commercial|available|inventory|lahore|lhr)/i', $remainder));
            if ($remainder !== '' && $hasRealPayload && ! preg_match('/^M\s*Extension\s*[-–—]/i', $remainder)) {
                $prefix = trim(str_replace($remainder, '', $line));
                $det = $this->detectPhaseAndSubproject($prefix);
                if ($det['phase']) {
                    return array_merge($det, ['remainder' => $remainder]);
                }
            }
        }

        return null;
    }

    /**
     * Detect Phase and Subproject from a line using the database registry + resilient regex rules.
     *
     * @return array{phase: ?DhaPhase, subproject: ?DhaSubproject, ambiguous_phase: bool, commercial_hint: bool, external_society: ?string}
     */
    public function detectPhaseAndSubproject(string $line): array
    {
        $norm = mb_strtolower(trim($line));
        $commercialHint = (bool) preg_match('/\b(?:comm(?:ercial)?|commcrial|broadway|cbw|ph-?[128]c)\b/i', $norm);

        // External (non-DHA Lahore) societies / other cities — do NOT misclassify as DHA Lahore
        $externalMap = [
            '/\bdha\s+multan\b/i' => 'DHA Multan',
            '/\bdha\s+gujranwala\b/i' => 'DHA Gujranwala',
            '/\bdha\s+bahawalpur\b/i' => 'DHA Bahawalpur',
            '/\bdha\s+quetta\b/i' => 'DHA Quetta',
            '/\bislamabad\b/i' => trim($line),
            '/\bfazaia\s+housing\b/i' => 'Fazaia Housing',
            '/\bbankers?\s+avenue\b/i' => 'Bankers Avenue',
            '/\btech\s+society\b/i' => 'TECH Society',
            '/\blake\s*city\b/i' => 'Lake City',
            '/\bbahria\s+town\b/i' => 'Bahria Town',
        ];
        foreach ($externalMap as $rx => $label) {
            if (preg_match($rx, $norm)) {
                return [
                    'phase' => null,
                    'subproject' => null,
                    'ambiguous_phase' => false,
                    'commercial_hint' => $commercialHint,
                    'external_society' => $label,
                ];
            }
        }

        $phases = $this->getPhases();

        // 1. Check explicit subprojects first (more specific than bare phase)
        foreach ($phases as $phase) {
            foreach ($phase->subprojects as $sub) {
                $aliases = $sub->aliases ?? [];
                usort($aliases, fn ($a, $b) => strlen($b) <=> strlen($a));
                foreach ($aliases as $alias) {
                    $pattern = '/(?<![\pL\pN])' . preg_quote(mb_strtolower($alias), '/') . '(?![\pL\pN])/u';
                    if (preg_match($pattern, $norm)) {
                        // Guard: ignore "park" unless "park view"
                        if (mb_strtolower($alias) === 'park view' && preg_match('/\b(?:facing|near|opposite|opp)\s+(?:to\s+)?park\b/i', $norm)) {
                            continue;
                        }
                        return [
                            'phase' => $phase,
                            'subproject' => $sub,
                            'ambiguous_phase' => false,
                            'commercial_hint' => $commercialHint || $sub->category === 'commercial',
                            'external_society' => null,
                        ];
                    }
                }
            }
        }

        // 2. Resilient regex subproject fallback for Phase 8 & Rahbar typos/spacing
        if (preg_match('/(?<![\pL\pN])(?:phase|ph|dha)?[\s.\-]*8?[\s.\-]*(ivy(?:\s*green)?|broadway|air\s*avenue|ex[\s\-]*park\s*view|cbw)(?![\pL\pN])/i', $norm, $sm)) {
            $ph8 = $phases->firstWhere('code', '8');
            if ($ph8) {
                $key = strtolower($sm[1]);
                $subName = match (true) {
                    str_contains($key, 'ivy') => 'Phase 8 Ivy Green',
                    str_contains($key, 'broadway') => 'Phase 8 Broadway',
                    str_contains($key, 'air') => 'Phase 8 Air Avenue',
                    str_contains($key, 'park') => 'Phase 8 Ex Park View',
                    str_contains($key, 'cbw') => 'Phase 8 CBW',
                    default => 'Phase 8 Main',
                };
                $sub = $ph8->subprojects->firstWhere('canonical_name', $subName);
                return [
                    'phase' => $ph8,
                    'subproject' => $sub,
                    'ambiguous_phase' => false,
                    'commercial_hint' => $commercialHint || ($sub?->category === 'commercial'),
                    'external_society' => null,
                ];
            }
        }

        // 3. Strictly separate Phase 9 Town vs Phase 9 Prism (resilient to spacing/typos like "9Town", "9 Towan", "9Prism", "ha 9prism")
        if (preg_match('/(?<![\pL\pN])(?:(?:dha|ph(?:ase)?|p)[\s.\-–—]*)?(?:9[\s.\-–—]*towa?n|9\s*t)\b|\btown\b/i', $norm)) {
            if (! preg_match('/\b(?:township|model\s*town|bahria\s*town|valencia\s*town)\b/i', $norm)) {
                $town = $phases->firstWhere('code', '9_town');
                if ($town) {
                    return ['phase' => $town, 'subproject' => null, 'ambiguous_phase' => false, 'commercial_hint' => $commercialHint, 'external_society' => null];
                }
            }
        }

        if (preg_match('/(?<![\pL\pN])(?:(?:dha|ph(?:ase)?|p|ha)[\s.\-–—]*)?(?:9[\s.\-–—]*p(?:rism)?|prism[\s.\-]*9?)(?![\pL\pN])/i', $norm)) {
            $prism = $phases->firstWhere('code', '9_prism');
            if ($prism) {
                return ['phase' => $prism, 'subproject' => null, 'ambiguous_phase' => false, 'commercial_hint' => $commercialHint, 'external_society' => null];
            }
        }

        // 4. Phase 11 Rahbar (handles "rahbar", "rehbar", "phase 11")
        if (preg_match('/(?<![\pL\pN])(?:rehb[ae]r|rahb[ae]r|(?:dha|ph(?:ase)?|p)[\s.\-–—]*11)(?![\pL\pN])/i', $norm)) {
            $ph11 = $phases->firstWhere('code', '11');
            if ($ph11) {
                $sub = null;
                if (preg_match('/(?:rahb[ae]r|rehb[ae]r|sector)\s*([1-5])\b/i', $norm, $rm)) {
                    $sub = $ph11->subprojects->firstWhere('canonical_name', 'Rahbar ' . $rm[1]);
                }
                return ['phase' => $ph11, 'subproject' => $sub, 'ambiguous_phase' => false, 'commercial_hint' => $commercialHint, 'external_society' => null];
            }
        }

        // 5. Phase 12 EME
        if (preg_match('/(?<![\pL\pN])(?:eme|(?:dha|ph(?:ase)?|p)[\s.\-–—]*12)(?![\pL\pN])/i', $norm)) {
            $ph12 = $phases->firstWhere('code', '12');
            if ($ph12) {
                return ['phase' => $ph12, 'subproject' => null, 'ambiguous_phase' => false, 'commercial_hint' => $commercialHint, 'external_society' => null];
            }
        }

        // 6. Standard numbered Phases 1-8 & 10 with resilient spacing/hyphens/dots ("Ph-1C", "Phase7", "PHASE—7", "Ph. 6")
        if (preg_match('/(?<![\pL\pN])(?:dha[\s.\-–—]*)?(?:phase|ph|p)[\s.\-–—]*(10|[1-8])(c?)(?![\pL\pN])/u', $norm, $pm)) {
            $code = $pm[1];
            $phase = $phases->firstWhere('code', $code);
            if ($phase) {
                $defaultSub = $code === '8' ? $phase->subprojects->firstWhere('canonical_name', 'Phase 8 Main') : null;
                return [
                    'phase' => $phase,
                    'subproject' => $defaultSub,
                    'ambiguous_phase' => false,
                    'commercial_hint' => $commercialHint || ($pm[2] === 'c'),
                    'external_society' => null,
                ];
            }
        }

        // 7. Registry DB aliases (catches any admin-added custom phases)
        foreach ($phases as $phase) {
            if ($phase->code === '9_town' || $phase->code === '9_prism') {
                continue;
            }
            $aliases = $phase->aliases ?? [];
            usort($aliases, fn ($a, $b) => strlen($b) <=> strlen($a));
            foreach ($aliases as $alias) {
                $pattern = '/(?<![\pL\pN])' . preg_quote(mb_strtolower($alias), '/') . '(?![\pL\pN])/u';
                if (preg_match($pattern, $norm)) {
                    $defaultSub = $phase->code === '8' ? $phase->subprojects->firstWhere('canonical_name', 'Phase 8 Main') : null;
                    return ['phase' => $phase, 'subproject' => $defaultSub, 'ambiguous_phase' => false, 'commercial_hint' => $commercialHint, 'external_society' => null];
                }
            }
        }

        // 8. Bare "Phase 9" / "DHA 9" / "P9" without Prism or Town context -> flag ambiguous
        if (preg_match('/(?<![\pL\pN])(?:phase|dha|ph|p)[\s.\-–—]*9(?![\pL\pN])/u', $norm)) {
            $prism = $phases->firstWhere('code', '9_prism');
            return ['phase' => $prism, 'subproject' => null, 'ambiguous_phase' => true, 'commercial_hint' => $commercialHint, 'external_society' => null];
        }

        return ['phase' => null, 'subproject' => null, 'ambiguous_phase' => false, 'commercial_hint' => $commercialHint, 'external_society' => null];
    }

    /**
     * Detect standalone Block heading lines like "BLOCK A", "U Block", "T Block".
     */
    public function detectStandaloneBlockHeading(string $line): ?string
    {
        if (preg_match('/[@=]|\b\d+\s*(?:lac|crore|cr|marla|kanal)\b/i', $line)) {
            return null;
        }
        if (preg_match('/^block\s+([A-Z]{1,3}\d?)$/i', trim($line), $m)) {
            return strtoupper($m[1]);
        }
        if (preg_match('/^([A-Z]{1,3}\d?)\s+block$/i', trim($line), $m)) {
            return strtoupper($m[1]);
        }
        return null;
    }

    /**
     * Separate Block and Plot Number using longest-match against registry blocks.
     *
     * @return array{
     *   block: ?DhaBlock,
     *   block_code: ?string,
     *   plot_number: ?string,
     *   subproject: ?DhaSubproject,
     *   unknown_location: bool
     * }
     */
    public function extractBlockAndPlot(string $line, ?DhaPhase $phase, ?DhaSubproject $subproject, ?string $defaultBlock = null): array
    {
        $clean = preg_replace('/^\d+[.)]\s*/', '', trim($line)) ?? trim($line);

        // Normalize extension blocks like "B(Ext) - 987", "B ext 11 marlas 170", "E Ext 1195 120" -> preserve clean block/plot
        $clean = preg_replace('/^([A-Z])\s*\(\s*Ext(?:ension)?\s*\)\s*/i', '$1 Extension ', $clean) ?? $clean;
        $clean = preg_replace('/^([A-Z])\s+Ext(?:ension)?\b\s*/i', '$1 Extension ', $clean) ?? $clean;

        // Normalize hyphenated multi-char blocks before matching: "Z-6 622" -> "Z6 622", "CCA-5 112" -> "CCA5 112", "CCA- DD- 136" -> "CCA-DD 136"
        $clean = preg_replace('/^(CCA)\s*[-–—]\s*(DD|FF)\b/i', 'CCA-$2', $clean) ?? $clean;
        $clean = preg_replace('/\b(CCA|CZ|Z)\s*[-–—]\s*(\d)\b/i', '$1$2', $clean) ?? $clean;

        $allBlocks = $this->getBlocks();
        $phaseBlocks = $phase
            ? $allBlocks->where('dha_phase_id', $phase->id)->values()
            : $allBlocks;

        // Build candidate block codes sorted strictly longest-first
        $knownCodes = array_values(array_unique(array_merge(
            $phaseBlocks->pluck('code')->all(),
            [
                'CCA-DD', 'CCA-FF', 'CCA1', 'CCA2', 'CCA3', 'CCA4', 'CCA5', 'CCA6', 'CCA',
                'OVAL INNER', 'ZONE 1', 'ZONE 2', 'ZONE 3', 'B EXTENSION', 'M EXTENSION', 'E EXTENSION',
                'CEX', 'CZ1', 'CZ2', 'CZ3', 'MB', 'OC', 'XX', 'HH', 'AA', 'BB', 'CC', 'DD', 'EE', 'FF', 'GG', 'JJ', 'KK',
                'AB', 'AC', 'AD', 'AE', 'AF', 'AG', 'Z1', 'Z2', 'Z3', 'Z4', 'Z5', 'Z6',
                '1A', '1B', '1C', '1D', '1E', '2F', '2G', '2H', '2I', '2J', '2K', '2L', '2M', '2N', '2P',
                '3A', '3B', '4Q', '4R', '4S', '5T', '5U', '5V', '5W', '5X', 'S4',
            ]
        )));
        usort($knownCodes, fn ($a, $b) => strlen($b) <=> strlen($a));

        $blockPattern = implode('|', array_map(fn ($c) => preg_quote($c, '/'), $knownCodes));
        $plotExpr = '(\d+(?:\/\d+)?(?:\s*(?:\+|&|,|\/\.|\.(?=\d))\s*\d+(?:\/\d+)?)*(?:-\d+(?:-\d+)?)?)';

        $blockCode = null;
        $plotNumber = null;

        // Guard: if the trimmed line is ONLY a standalone known block code (e.g., "Z2") or road-only continuation ("On 150 ft Rd"), skip!
        if (($blockPattern !== '' && preg_match('/^(' . $blockPattern . ')$/i', $clean))
            || preg_match('/^(?:on\s+)?\d{2,3}\s*[\'\"]?\s*(?:ft|feet|rd|road)/i', $clean)
        ) {
            return ['block' => null, 'block_code' => null, 'plot_number' => null, 'subproject' => $subproject, 'unknown_location' => false];
        }

        // Guard: "Y- 2kanal Old House Available Demand 22cror" -> Block Y, Plot = null (size follows block!)
        if ($blockPattern !== '' && preg_match('/^(' . $blockPattern . ')\s*[-–—]+\s*\d+(?:\.\d+)?\s*(?:kanal|marlas?|marle|mrla)\b.*(?:demand|@|=|\b(?:lac|crore|cr|cror|caror)\b)/i', $clean, $sm)) {
            $cand = strtoupper($sm[1]);
            if (! $this->isStopword($cand)) {
                $blockCode = $cand;
                $plotNumber = null;
            }
        }
        // 0. Dual-@ notation: "Z2@1492@330", "Z2@1562@250"
        elseif ($blockPattern !== '' && preg_match('/^(' . $blockPattern . ')\s*@\s*(\d+(?:[\/+&]\d+)*)\s*@/i', $clean, $m)) {
            $blockCode = strtoupper($m[1]);
            $plotNumber = $this->cleanPlotRef($m[2]);
        }
        // 1. Block-first with ANY separator (space, -, –, —, _, ., ,, =, #, /)
        elseif ($blockPattern !== '' && preg_match('/^(' . $blockPattern . ')\s*[-–—_.=, #\/]+\s*' . $plotExpr . '/i', $clean, $m)) {
            $cand = strtoupper($m[1]);
            $plotRaw = $m[2];
            $afterMatch = trim(substr($clean, strlen($m[0])));
            // Reject if digits belong to size or road width (e.g. "M 2 Kanal For Sale", "A 2 Marla Commercial", "B Extension - 10 Marla") unless another @demand exists
            if (preg_match('/^(?:marlas?|marle|mrla|kanal|ft\b|feet\b|sqft\b|rd\b|road\b|bed\b|story\b)/i', $afterMatch)) {
                // Keep block without bogus size plot only if there's an explicit demand
                if (preg_match('/[@=]|\b\d+(?:\.\d+)?\s*(?:lac|lacs|crore|cr|cror|caror)\b/i', $clean)) {
                    $blockCode = $cand;
                    $plotNumber = null;
                }
            } else {
                // Check for space-separated pair before @: e.g. "D 1179 1180@650"
                if (preg_match('/^' . preg_quote($m[0], '/') . '\s+(\d{3,4})\s*@/i', $clean, $pm2)) {
                    $plotRaw .= '+' . $pm2[1];
                }
                if (! $this->isStopword($cand)) {
                    $blockCode = $cand;
                    $plotNumber = $this->cleanPlotRef($plotRaw);
                }
            }
        }
        // 2. Concatenated Block+Plot with no separator using longest known block: "N858@530", "E1057@210", "KK57 9marla", "Z738@875", "L65@740", "C667...320", "Y3601/9@365"
        elseif ($blockPattern !== '' && preg_match('/^(' . $blockPattern . ')' . $plotExpr . '(?:\s*(?:\.|@|=|\b|[a-z\(]))/i', $clean, $m)) {
            $cand = strtoupper($m[1]);
            $afterMatch = trim(substr($clean, strlen($m[0]) - (preg_match('/[a-z\(]$/i', $m[0]) ? 1 : 0)));
            if (! $this->isStopword($cand)
                && ! preg_match('/^\d*(?:marlas?|marle|mrla|kanal|ft|lac|cr)/i', substr($clean, strlen($m[1])))
                && ! preg_match('/^(?:marlas?|marle|mrla|kanal|ft\b|feet\b|rd\b|road\b)/i', $afterMatch)
            ) {
                $blockCode = $cand;
                $plotNumber = $this->cleanPlotRef($m[2]);
            }
        }
        // 3. Plot-first forms anywhere (at start OR after size/description like "1 Kanal plot 1225/L", "158/G=6.20 Lac", "697/2/M=4 Crore", "75+76+77.G. @ 65.Crore", "1883 1884 U Pair 950lac", "422-423-Z-1250", "379-A — 185 Lac")
        elseif ($this->matchPlotFirst($clean, $blockPattern, $plotNumber, $blockCode)) {
            // populated by matchPlotFirst
        }
        // 4. Special block without explicit plot number: "T (3 kanal...) @ 3250", "Mb ki back (4 Marla) @ 10 Crore", "A Block (...) @ 2250", "K — ??? @225", "CCA6--@20cror"
        elseif (preg_match('/^(' . ($blockPattern !== '' ? $blockPattern . '|' : '') . '[A-Z]{1,2})\s*(?=(?:\(|[-–—]+\s*\?\?\?|\?\?\?|[-–—]{2,}|ki\s+back\b|block\b))/i', $clean, $m)) {
            $cand = strtoupper($m[1]);
            if (! $this->isStopword($cand)) {
                $blockCode = $cand;
                $plotNumber = null;
            }
        }
        // 5. Fallback generic 1-3 letter alphanumeric block + separator + digits (skip stopwords like DHA, PH, ON)
        elseif (preg_match('/^([A-Z]{1,3}\d?)\s*[-–—_.=, #\/]+\s*' . $plotExpr . '/i', $clean, $m)) {
            $cand = strtoupper($m[1]);
            $afterMatch = trim(substr($clean, strlen($m[0])));
            if (! $this->isStopword($cand) && ! preg_match('/^(?:marlas?|marle|mrla|kanal|ft\b|feet\b|sqft\b|rd\b|road\b|bed\b|story\b)/i', $afterMatch)) {
                $blockCode = $cand;
                $plotNumber = $this->cleanPlotRef($m[2]);
            }
        }
        // 6. Fallback using standalone Block heading context if line starts with bare plot number + @/demand
        elseif ($defaultBlock && preg_match('/^(\d+(?:[\/+]\d+)*)\s*(?:@|=|—|\b\d+\s*(?:lac|crore|cr))/i', $clean, $m)) {
            $blockCode = strtoupper($defaultBlock);
            $plotNumber = $this->cleanPlotRef($m[1]);
        }

        if (! $blockCode) {
            return ['block' => null, 'block_code' => null, 'plot_number' => null, 'subproject' => $subproject, 'unknown_location' => false];
        }

        // Normalize extension display code cleanly (e.g. "B EXTENSION" -> "B Extension")
        if (str_ends_with($blockCode, ' EXTENSION')) {
            $blockCode = substr($blockCode, 0, 1) . ' Extension';
        }

        $matchedBlock = $phaseBlocks->first(fn ($b) => strcasecmp($b->code, $blockCode) === 0);
        if (! $matchedBlock && str_contains($blockCode, 'Extension')) {
            $baseLetter = substr($blockCode, 0, 1);
            $matchedBlock = $phaseBlocks->first(fn ($b) => strcasecmp($b->code, $baseLetter) === 0);
        }

        $resolvedSubproject = $matchedBlock?->subproject ?? $subproject;
        $unknownLocation = $phase !== null && $matchedBlock === null && ! str_contains($blockCode, 'Extension');

        return [
            'block' => $matchedBlock,
            'block_code' => $blockCode,
            'plot_number' => $plotNumber,
            'subproject' => $resolvedSubproject,
            'unknown_location' => $unknownLocation,
        ];
    }

    protected function matchPlotFirst(string $line, string $blockPattern, ?string &$plotOut, ?string &$blockOut): bool
    {
        $blk = $blockPattern !== '' ? ($blockPattern . '|[A-Z]') : '[A-Z]{1,3}\d?';
        $badNext = '(?!(?:marlas?|marle|mrla|kanal|k\b|m\b|ft\b|feet\b|sqft\b|rd\b|road\b|lac|lacs|crore|cr|cror|caror))';

        // Case A: Dotted plot+block: "75+76+77.G. @. 65.Crore", "644/4. D. @142DPC", "180+81+209+10.X. @ 2500.Lac"
        if (preg_match('/^(\d+(?:\/\d+)?(?:\s*\+\s*\d+(?:\/\d+)?)*)\s*\.\s*(' . $blk . ')\.?(?=\s*(?:@|\d|\bcorner\b|$))/i', $line, $m)) {
            $cand = strtoupper($m[2]);
            if (! $this->isStopword($cand)) {
                $plotOut = $this->cleanPlotRef($m[1]);
                $blockOut = $cand;
                return true;
            }
        }

        // Case B: Slash-separated Plot/Block anywhere: "697/2/M=4 Crore", "1097+1098/L", "458/MB=25 Crore", "158/G=6.20 Lac", "1457/Z2 on 70 feet Road=3.40 Lac"
        if (preg_match('/(?<!\d)(\d+(?:\/\d+)?(?:\s*\+\s*\d+(?:\/\d+)?)*)\s*\/\s*(' . $blk . ')\b(?=\s*(?:=|\s|$|on\b|@))/i', $line, $m)) {
            $cand = strtoupper($m[2]);
            if (! $this->isStopword($cand)) {
                $plotOut = $this->cleanPlotRef($m[1]);
                $blockOut = $cand;
                return true;
            }
        }

        // Case C: Space-joined pair before Block: "1883 1884 U Pair 950lac"
        if (preg_match('/^(\d{2,4})\s+(\d{2,4})\s+(' . $blk . ')\b/i', $line, $m)) {
            $cand = strtoupper($m[3]);
            if (! $this->isStopword($cand)) {
                $plotOut = $m[1] . '+' . $m[2];
                $blockOut = $cand;
                return true;
            }
        }

        // Case D: Standard Plot-first with hyphen/dash/space: "379-A — 185 Lac", "470 W @ 575", "3601/24+ 3601/25 Y @ 720", "422-423-Z-1250", "2553 -Y-425 Lac", "51 Cca4 4Marla 400Lac", "92 CCA 6 360 lac"
        if (preg_match('/^(\d+(?:\/\d+)?(?:[-+]\d+(?:\/\d+)?|\s*\+\s*\d+(?:\/\d+)?)*)\s*(?:[-–—]|\s)+\s*(' . $blk . ')\b\s*(?:(\d)\s*(?=\d{2,3}\b))?/i', $line, $m)) {
            $cand = strtoupper($m[2]);
            // Handle "92 CCA 6 360 lac" -> Block = CCA6, Plot = 92
            if ($cand === 'CCA' && ! empty($m[3]) && preg_match('/^\d+\s+CCA\s+([1-6])\b/i', $line, $cm)) {
                $cand = 'CCA' . $cm[1];
            }
            if (! $this->isStopword($cand) && ! preg_match('/^' . preg_quote($cand, '/') . '\s*(?:marla|kanal|ft|feet|rd|road|lac|cr)/i', substr($line, strpos($line, $m[2])))) {
                // Reject "5 Marla plot" where M matches etc.
                $afterBlock = trim(substr($line, strpos($line, $m[2]) + strlen($m[2])));
                if ($afterBlock === '' || preg_match('/^(?:[-–—@=]|pair\b|corner\b|cor\b|\d|facing\b|near\b|main\b|cca\d|\()/i', $afterBlock)) {
                    $plotOut = $this->cleanPlotRef($m[1]);
                    $blockOut = $cand;
                    return true;
                }
            }
        }

        return false;
    }

    protected function isStopword(string $token): bool
    {
        return in_array(strtoupper(trim($token)), self::BLOCK_STOPWORDS, true);
    }

    protected function cleanPlotRef(string $raw): string
    {
        $p = trim($raw, ". \t\n\r");
        $p = preg_replace('/\s*\/\.\s*/', '+', $p) ?? $p;
        $p = preg_replace('/\s*(?:&|,|\s\+\s)\s*/', '+', $p) ?? $p;
        $p = preg_replace('/(?<=\d)\.(?=\d)/', '+', $p) ?? $p; // "22.23.24" -> "22+23+24"
        $p = preg_replace('/\s+/', '', $p) ?? $p;
        return trim($p, '+.,- ');
    }
}
