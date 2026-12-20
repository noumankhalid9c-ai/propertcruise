<?php

namespace App\Services\Parser;

class DhaDealerExtractorService
{
    public const ESTATE_REGEX = '/\b(?:estate|estates|est\.?|property|properties|propertis|properits|associates?|associate\'?s|builders?|builder\'?s|marketing(?:\s+network)?|realty|realtors?|linker\'?s|linkers|corp|group|groups|developers?|developer\'?s|homes?|land\s+expert|property\s+vision|property\s+leaders|easy\s+deal|consultants?|advisors?|enterprises?)\b/i';

    public const NON_NAME_REGEX = '/\b(?:phase|ph-?\d|dha|lahore|lhr|town|towan|prism|rehbar|rahbar|eme|ivy|green|broadway|cbw|avenue|park\s*view|extension|ext|zone|oval|plot|plots|marla|marle|mrla|kanal|lac|lacs|lakh|lqc|crore|cror|caror|core|block|sector|corner|coner|road|rd|ft|feet|facing|park|mosque|masjid|hospital|commercial|affidavit|allocation|possession|non\s*possession|ndc|adc|dpc|dp\s*pol|dp\s*pool|db\s*pole|pole|clear|paper|papers|document|documents|file|biana|token|offer|demand|meeting|available|confirm|confirmation|direct|urgent|sale|sasta|almost|final|paid|excess|overseas|executive|transfer|fbr|cash|specialist|trusted|partner|details|visit|follow|channel|whatsapp|inventory|today|jang|add|p\s*o|rent|bed|story|plaza|shop|pair|non\s*cor|all\s*plot|note|all\s*options|only|owner|one\s*call|1\s*call|ready|to|hot\s*location|exact\s*number|main\s*ki\s*back)\b/i';

    /**
     * Extract Dealer Name, Estate Name, Primary Contact, Additional Contacts, and signature line indices from a single message.
     *
     * @return array{
     *   dealer_name: ?string,
     *   estate_name: ?string,
     *   contact_number: ?string,
     *   additional_contacts: array<int, string>,
     *   signature_lines: array<int, int>
     * }
     */
    public function extract(string $rawMessage): array
    {
        $phones = $this->extractPhones($rawMessage);
        $primary = $phones[0] ?? null;
        $additional = array_slice($phones, 1);

        $rawLines = preg_split('/\n+/', $rawMessage) ?: [];
        $cleanLines = [];
        $phoneLineIndices = [];

        foreach ($rawLines as $idx => $rawLine) {
            $line = $this->cleanSignatureLine($rawLine);
            $cleanLines[$idx] = $line;
            if ($line !== '' && ! empty($this->extractPhones($line))) {
                $phoneLineIndices[] = $idx;
            }
        }

        // Build candidate search indices prioritized around phone lines (bottom-up), then tail lines, then header lines
        $candidateIndices = [];
        if (! empty($phoneLineIndices)) {
            $maxPhoneIdx = max($phoneLineIndices);
            $minPhoneIdx = min($phoneLineIndices);
            // Check lines near the contact block first (up to 4 lines before first phone and down to end)
            $start = max(0, $minPhoneIdx - 4);
            $end = count($cleanLines) - 1;
            for ($i = $end; $i >= $start; $i--) {
                $candidateIndices[] = $i;
            }
        }
        // Fallback: check last 10 lines & top 3 lines (some dealers put agency name at the very top like "AL KHAIR ESTATE DHA")
        for ($i = count($cleanLines) - 1; $i >= max(0, count($cleanLines) - 12); $i--) {
            if (! in_array($i, $candidateIndices, true)) {
                $candidateIndices[] = $i;
            }
        }
        foreach ([0, 1, 2] as $topIdx) {
            if ($topIdx < count($cleanLines) && ! in_array($topIdx, $candidateIndices, true)) {
                $candidateIndices[] = $topIdx;
            }
        }

        $estate = null;
        $dealer = null;
        $signatureLines = $phoneLineIndices;

        // Pass 1: Identify Estate / Agency Name & Dealer Name when phone is shared on the same line
        foreach ($candidateIndices as $idx) {
            $line = $cleanLines[$idx] ?? '';
            if ($line === '') {
                continue;
            }

            // Skip office address lines (e.g. "209.C / Broadway Commercial Phase 8 DHA Lahore")
            if (preg_match('/\b(?:broadway|commercial|phase\s*\d|sector|plaza|office|floor|basement)\b/i', $line) && preg_match('/\d/', $line)) {
                if (! empty($phoneLineIndices) && $idx >= min($phoneLineIndices) - 2 && $idx <= max($phoneLineIndices) + 2) {
                    $signatureLines[] = $idx;
                }
                continue;
            }

            // Strip any phone numbers out of this line to inspect leftover text (e.g. "RAO IQBAL 03035539151" -> "RAO IQBAL")
            $withoutPhones = $this->stripPhones($line);
            $withoutPhones = trim(preg_replace('/^[|,:;\-–—\s]+|[|,:;\-–—\s]+$/u', '', $withoutPhones) ?? $withoutPhones);

            if ($withoutPhones === '' || preg_match('/https?:\/\//i', $withoutPhones)) {
                continue;
            }

            // Estate detection
            if (
                ! $estate
                && preg_match(self::ESTATE_REGEX, $withoutPhones)
                && ! preg_match('/[@=]|\b(?:lac|cror|crore|trusted\s+real\s+estate\s+partner|real\s+estate\s+partner)\b/i', $withoutPhones)
            ) {
                $estate = $this->utf8Safe($withoutPhones);
                $signatureLines[] = $idx;
                continue;
            }

            // Skip lines that are taglines, property lines, contain digits, or start with non-person tokens
            if (
                preg_match('/[@=]|\d/', $withoutPhones)
                || preg_match(self::NON_NAME_REGEX, $withoutPhones)
                || preg_match(self::ESTATE_REGEX, $withoutPhones)
            ) {
                continue;
            }

            // Person names normally sit near a phone line (within 4 lines) or at the bottom; ignore random early headings
            $nearPhone = empty($phoneLineIndices) || $idx >= min($phoneLineIndices) - 4;
            if (! $nearPhone) {
                continue;
            }

            // Clean dealer prefixes & titles ("For Details:", "Contact:", "Ch Abid CEO" -> "Ch Abid")
            $nameCand = preg_replace('/\b(?:ceo|c\.e\.o|director|founder|owner|partner|for\s+details|contact|regards|call|whatsapp|direct\s+deals)\b[:\s&]*/i', ' ', $withoutPhones) ?? $withoutPhones;
            $nameCand = trim(preg_replace('/\s+/', ' ', trim($nameCand, ".:|,-•[]()®\t ")) ?? '');

            if (! $dealer && mb_strlen($nameCand) >= 3 && mb_strlen($nameCand) <= 45 && preg_match('/\pL/u', $nameCand)) {
                if (str_word_count($nameCand) <= 5) {
                    $dealer = $this->utf8Safe($nameCand);
                    $signatureLines[] = $idx;
                }
            }
        }

        return [
            'dealer_name' => $dealer,
            'estate_name' => $estate,
            'contact_number' => $primary,
            'additional_contacts' => $additional,
            'signature_lines' => array_values(array_unique($signatureLines)),
        ];
    }

    /**
     * @return array<int, string>
     */
    public function extractPhones(string $text): array
    {
        if (! preg_match_all('/(?<!\d)(?:\+?92[\s\-.]*|0[\s\-.]*)?3\d{2}(?:[\s\-.]*\d){7}(?!\d)/', $text, $m)) {
            return [];
        }

        $numbers = [];
        foreach ($m[0] as $raw) {
            $digits = preg_replace('/\D+/', '', $raw) ?? '';
            if (str_starts_with($digits, '92')) {
                $digits = '0' . substr($digits, 2);
            }
            if (strlen($digits) === 11 && str_starts_with($digits, '03')) {
                $numbers[] = $digits;
            }
        }

        return array_values(array_unique($numbers));
    }

    protected function stripPhones(string $text): string
    {
        return trim(preg_replace('/(?<!\d)(?:\+?92[\s\-.]*|0[\s\-.]*)?3\d{2}(?:[\s\-.]*\d){7}(?!\d)/', ' ', $text) ?? $text);
    }

    protected function cleanSignatureLine(string $rawLine): string
    {
        $line = strtr($rawLine, ['Ģ' => 'G', 'ģ' => 'g', '®️' => '®', '©️' => '']);
        $line = preg_replace('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}\x{200B}-\x{200F}\x{202A}-\x{202E}\x{FEFF}\x{20E3}\x{00A0}]/u', ' ', $line) ?? $line;
        $line = preg_replace('/^[\s*_•▪●\-–—━_=|\[\]\\\\]+|[\s*_•▪●\-–—━_=|\[\]\\\\]+$/u', '', $line) ?? $line;
        return trim(preg_replace('/\s+/', ' ', $line) ?? $line);
    }

    protected function utf8Safe(?string $val): ?string
    {
        if ($val === null || $val === '') {
            return null;
        }
        $clean = @iconv('UTF-8', 'UTF-8//IGNORE', $val);
        if ($clean === false || $clean === '') {
            $clean = mb_convert_encoding($val, 'UTF-8', 'UTF-8');
        }
        // Strip 4-byte supplementary UTF-8 sequences that break 3-byte utf8 MySQL columns if table charset varies
        $clean = preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', $clean) ?? $clean;
        return trim($clean) !== '' ? trim($clean) : null;
    }
}
