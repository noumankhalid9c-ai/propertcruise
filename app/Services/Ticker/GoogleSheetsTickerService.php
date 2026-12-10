<?php

namespace App\Services\Ticker;

use App\Models\TickerSetting;
use App\Models\TickerSlide;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class GoogleSheetsTickerService
{
    public const CACHE_FEED_KEY = 'ticker:feed:v1:';
    public const CACHE_TOKEN_KEY = 'ticker:google_oauth_token';

    /**
     * Extract a clean Google Spreadsheet ID from either a URL or raw ID.
     */
    public static function extractSpreadsheetId(string $input): string
    {
        $trimmed = trim($input);
        if (preg_match('#/spreadsheets/d/([a-zA-Z0-9_-]+)#', $trimmed, $matches)) {
            return $matches[1];
        }

        return $trimmed;
    }

    /**
     * Sync only if the configured sync interval has elapsed.
     */
    public function syncIfStale(?TickerSetting $setting = null): TickerSetting
    {
        $setting = $setting ?? TickerSetting::current();
        $interval = max(15, (int) ($setting->sync_interval_seconds ?: 60));

        if ($setting->last_synced_at && $setting->last_synced_at->diffInSeconds(now()) < max(10, $interval - 3)) {
            return $setting;
        }

        $lock = Cache::lock('ticker:sync_lock:' . $setting->id, 15);
        if (! $lock->get()) {
            return $setting->fresh();
        }

        try {
            return $this->syncNow($setting);
        } finally {
            $lock->release();
        }
    }

    /**
     * Perform an immediate synchronization from Google Sheets into local storage & cache.
     */
    public function syncNow(?TickerSetting $setting = null, bool $force = false): TickerSetting
    {
        $setting = $setting ?? TickerSetting::current();
        $spreadsheetId = self::extractSpreadsheetId($setting->spreadsheet_id);

        try {
            $tabs = $this->fetchTabs($spreadsheetId);
            $activeTab = $this->resolveActiveTab($tabs, $setting->worksheet_name, $setting->worksheet_gid);

            $table = $this->fetchWorksheetTable(
                $spreadsheetId,
                $activeTab['name'] ?? $setting->worksheet_name,
                $activeTab['gid'] ?? $setting->worksheet_gid
            );

            $setting->update([
                'spreadsheet_id' => $spreadsheetId,
                'spreadsheet_title' => $table['spreadsheet_title'] ?? $setting->spreadsheet_title,
                'worksheet_name' => $activeTab['name'] ?? $setting->worksheet_name,
                'worksheet_gid' => $activeTab['gid'] ?? $setting->worksheet_gid,
                'detected_tabs' => ! empty($tabs) ? $tabs : $setting->detected_tabs,
            ]);

            return $this->syncFromTable($setting, $table['headers'], $table['rows'], $force);
        } catch (Throwable $e) {
            Log::error('Google Sheets Ticker Sync Failed', [
                'spreadsheet_id' => $spreadsheetId,
                'worksheet' => $setting->worksheet_name,
                'error' => $e->getMessage(),
            ]);

            $setting->update([
                'last_sync_status' => 'error',
                'last_sync_error' => $e->getMessage(),
            ]);

            return $setting->fresh();
        }
    }

    /**
     * Synchronize normalized headers + rows into ticker_slides with full add/edit/delete diffing.
     */
    public function syncFromTable(TickerSetting $setting, array $headers, array $rows, bool $force = false): TickerSetting
    {
        $cleanHeaders = $this->normalizeHeaders($headers);
        $normalizedSlides = [];
        $seenKeys = [];

        foreach ($rows as $index => $rowValues) {
            $rowNumber = $index + 2; // 1-indexed + header row
            $assoc = $this->mapRowToHeaders($cleanHeaders, $rowValues);

            if (! $this->isMeaningfulRow($assoc)) {
                continue;
            }

            $baseKey = $this->buildRowKey($setting->worksheet_name, $rowNumber, $assoc);
            if (isset($seenKeys[$baseKey])) {
                $baseKey .= '-r' . $rowNumber;
            }
            $seenKeys[$baseKey] = true;

            $card = $this->buildSlideAttributes($assoc, $rowNumber);
            $rowHash = hash('sha256', json_encode($assoc, JSON_UNESCAPED_UNICODE));

            $normalizedSlides[] = [
                'row_number' => $rowNumber,
                'row_key' => $baseKey,
                'row_hash' => $rowHash,
                'title' => mb_substr($card['title'], 0, 255),
                'subtitle' => $card['subtitle'] ? mb_substr($card['subtitle'], 0, 255) : null,
                'badge_text' => $card['badge_text'] ? mb_substr($card['badge_text'], 0, 100) : null,
                'primary_metric' => $card['primary_metric'] ? mb_substr($card['primary_metric'], 0, 120) : null,
                'raw_data' => $assoc,
                'sort_order' => count($normalizedSlides) + 1,
            ];
        }

        $payloadHash = hash('sha256', json_encode([
            'worksheet' => $setting->worksheet_name,
            'headers' => $cleanHeaders,
            'slides' => array_map(fn ($s) => [$s['row_key'], $s['row_hash']], $normalizedSlides),
        ]));

        if (! $force && $setting->last_sync_hash === $payloadHash && $setting->last_sync_status === 'success') {
            $setting->update([
                'last_synced_at' => now(),
                'last_sync_error' => null,
            ]);
            return $setting->fresh();
        }

        DB::transaction(function () use ($setting, $normalizedSlides, $cleanHeaders, $payloadHash) {
            $existingEnabledMap = TickerSlide::where('ticker_setting_id', $setting->id)
                ->pluck('is_enabled', 'row_key')
                ->all();

            $activeKeys = array_column($normalizedSlides, 'row_key');

            // Remove slides whose rows were deleted in Google Sheets
            if (empty($activeKeys)) {
                TickerSlide::where('ticker_setting_id', $setting->id)->delete();
            } else {
                foreach (array_chunk($activeKeys, 500) as $chunk) {
                    // Only delete outside the full active set once
                    break;
                }
                TickerSlide::where('ticker_setting_id', $setting->id)
                    ->whereNotIn('row_key', $activeKeys)
                    ->delete();
            }

            $now = now();
            foreach (array_chunk($normalizedSlides, 250) as $chunk) {
                $upsertRows = [];
                foreach ($chunk as $slide) {
                    $upsertRows[] = [
                        'ticker_setting_id' => $setting->id,
                        'row_number' => $slide['row_number'],
                        'row_key' => $slide['row_key'],
                        'row_hash' => $slide['row_hash'],
                        'title' => $slide['title'],
                        'subtitle' => $slide['subtitle'],
                        'badge_text' => $slide['badge_text'],
                        'primary_metric' => $slide['primary_metric'],
                        'raw_data' => json_encode($slide['raw_data'], JSON_UNESCAPED_UNICODE),
                        'is_enabled' => $existingEnabledMap[$slide['row_key']] ?? true,
                        'sort_order' => $slide['sort_order'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                TickerSlide::upsert(
                    $upsertRows,
                    ['ticker_setting_id', 'row_key'],
                    ['row_number', 'row_hash', 'title', 'subtitle', 'badge_text', 'primary_metric', 'raw_data', 'sort_order', 'updated_at']
                );
            }

            $setting->update([
                'detected_headers' => $cleanHeaders,
                'last_synced_at' => now(),
                'last_sync_status' => 'success',
                'last_sync_error' => null,
                'last_sync_hash' => $payloadHash,
                'last_synced_count' => count($normalizedSlides),
            ]);
        });

        $this->invalidateFeedCache($setting->id);

        return $setting->fresh();
    }

    /**
     * Get cached active feed payload for the slideshow frontend.
     */
    public function getFeedPayload(?TickerSetting $setting = null): array
    {
        $setting = $setting ?? TickerSetting::current();

        return Cache::remember(self::CACHE_FEED_KEY . $setting->id, 120, function () use ($setting) {
            $limit = (int) $setting->max_slides;

            $query = TickerSlide::where('ticker_setting_id', $setting->id)
                ->where('is_enabled', true)
                ->orderBy('sort_order');

            if ($limit > 0) {
                $query->limit($limit);
            }

            $slides = $query->get()
                ->map(fn (TickerSlide $slide) => [
                    'id' => $slide->id,
                    'row_number' => $slide->row_number,
                    'row_key' => $slide->row_key,
                    'row_hash' => $slide->row_hash,
                    'title' => $slide->title,
                    'subtitle' => $slide->subtitle,
                    'badge_text' => $slide->badge_text,
                    'primary_metric' => $slide->primary_metric,
                    'raw_data' => $slide->raw_data,
                ])
                ->values()
                ->all();

            return [
                'spreadsheet_id' => $setting->spreadsheet_id,
                'worksheet_name' => $setting->worksheet_name,
                'detected_headers' => $setting->detected_headers ?? [],
                'slide_duration_seconds' => $setting->slide_duration_seconds,
                'sync_interval_seconds' => $setting->sync_interval_seconds,
                'auto_play' => $setting->auto_play,
                'transition_effect' => $setting->transition_effect,
                'last_synced_at' => $setting->last_synced_at?->toIso8601String(),
                'last_synced_human' => $setting->last_synced_at?->diffForHumans() ?? 'Never',
                'last_sync_status' => $setting->last_sync_status,
                'last_sync_error' => $setting->last_sync_error,
                'total_synced_count' => $setting->last_synced_count,
                'sync_hash' => $setting->last_sync_hash,
                'slides' => $slides,
            ];
        });
    }

    public function invalidateFeedCache(int $settingId): void
    {
        Cache::forget(self::CACHE_FEED_KEY . $settingId);
    }

    /**
     * Build an HTTP client with proper CA bundle resolution on macOS & Linux.
     */
    protected function httpClient(int $timeout = 15): PendingRequest
    {
        $client = Http::timeout($timeout);
        $verifySsl = config('google_sheets.verify_ssl', true);

        if ($verifySsl === false || $verifySsl === 'false') {
            return $client->withOptions(['verify' => false]);
        }

        if (! ini_get('curl.cainfo') && is_file('/etc/ssl/cert.pem')) {
            $client = $client->withOptions(['verify' => '/etc/ssl/cert.pem']);
        }

        return $client;
    }

    /**
     * Detect available worksheet tabs using Service Account API v4 or public htmlview.
     */
    public function fetchTabs(string $spreadsheetId): array
    {
        if ($token = $this->getGoogleAccessToken()) {
            $resp = $this->httpClient(15)->withToken($token)->get(
                "https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheetId}",
                ['fields' => 'properties.title,sheets.properties']
            );
            if ($resp->successful()) {
                $sheets = $resp->json('sheets', []);
                return array_map(fn ($s) => [
                    'name' => $s['properties']['title'] ?? 'Sheet1',
                    'gid' => (string) ($s['properties']['sheetId'] ?? '0'),
                ], $sheets);
            }
        }

        if ($apiKey = config('google_sheets.api_key')) {
            $resp = $this->httpClient(15)->get(
                "https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheetId}",
                ['fields' => 'properties.title,sheets.properties', 'key' => $apiKey]
            );
            if ($resp->successful()) {
                $sheets = $resp->json('sheets', []);
                return array_map(fn ($s) => [
                    'name' => $s['properties']['title'] ?? 'Sheet1',
                    'gid' => (string) ($s['properties']['sheetId'] ?? '0'),
                ], $sheets);
            }
        }

        // Public htmlview fallback
        $resp = $this->httpClient(15)->get("https://docs.google.com/spreadsheets/d/{$spreadsheetId}/htmlview");
        if ($resp->successful()) {
            $html = $resp->body();
            if (preg_match_all('/items\.push\(\{name:\s*"([^"]+)",\s*pageUrl:[^,]+,\s*gid:\s*"([^"]+)"/', $html, $matches, PREG_SET_ORDER)) {
                return array_map(fn ($m) => [
                    'name' => stripcslashes($m[1]),
                    'gid' => $m[2],
                ], $matches);
            }
        }

        return [];
    }

    /**
     * Fetch worksheet headers and rows via Official Sheets API v4 or public gviz/CSV feed.
     */
    public function fetchWorksheetTable(string $spreadsheetId, ?string $worksheetName = null, ?string $gid = null): array
    {
        // 1. Official Google Sheets API v4 (Service Account OAuth2)
        if ($token = $this->getGoogleAccessToken()) {
            $range = $worksheetName ? "'{$worksheetName}'!A1:Z5000" : 'A1:Z5000';
            $resp = $this->httpClient(20)->withToken($token)->get(
                "https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheetId}/values/" . rawurlencode($range)
            );
            if ($resp->successful()) {
                $values = $resp->json('values', []);
                return [
                    'spreadsheet_title' => null,
                    'headers' => $values[0] ?? [],
                    'rows' => array_slice($values, 1),
                ];
            }
            throw new \RuntimeException('Google Sheets API error (' . $resp->status() . '): ' . ($resp->json('error.message') ?? $resp->body()));
        }

        // 2. Official Google Sheets API v4 (API Key)
        if ($apiKey = config('google_sheets.api_key')) {
            $range = $worksheetName ? "'{$worksheetName}'!A1:Z5000" : 'A1:Z5000';
            $resp = $this->httpClient(20)->get(
                "https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheetId}/values/" . rawurlencode($range),
                ['key' => $apiKey]
            );
            if ($resp->successful()) {
                $values = $resp->json('values', []);
                return [
                    'spreadsheet_title' => null,
                    'headers' => $values[0] ?? [],
                    'rows' => array_slice($values, 1),
                ];
            }
        }

        // 3. Public Google Visualization JSON endpoint (supports tab name or gid)
        $query = ['tqx' => 'out:json'];
        if ($gid !== null && $gid !== '') {
            $query['gid'] = $gid;
        } elseif ($worksheetName) {
            $query['sheet'] = $worksheetName;
        }

        $resp = $this->httpClient(20)->get("https://docs.google.com/spreadsheets/d/{$spreadsheetId}/gviz/tq", $query);

        if ($resp->successful() && str_contains($resp->body(), 'google.visualization.Query.setResponse')) {
            $body = $resp->body();
            $start = strpos($body, '{');
            $end = strrpos($body, '}');
            if ($start !== false && $end !== false) {
                $json = json_decode(substr($body, $start, $end - $start + 1), true);
                if (isset($json['status']) && $json['status'] === 'error') {
                    $msg = $json['errors'][0]['detailed_message'] ?? $json['errors'][0]['message'] ?? 'Google Sheets query error';
                    throw new \RuntimeException($msg);
                }

                $cols = $json['table']['cols'] ?? [];
                $headers = array_map(fn ($c) => trim((string) ($c['label'] ?? '')), $cols);
                $rawRows = $json['table']['rows'] ?? [];
                $rows = [];

                foreach ($rawRows as $r) {
                    $cells = $r['c'] ?? [];
                    $rowVals = [];
                    foreach ($cols as $idx => $col) {
                        $cell = $cells[$idx] ?? null;
                        $rowVals[] = $cell ? ($cell['f'] ?? $cell['v'] ?? null) : null;
                    }
                    $rows[] = $rowVals;
                }

                return [
                    'spreadsheet_title' => null,
                    'headers' => $headers,
                    'rows' => $rows,
                ];
            }
        }

        // 4. Public CSV export fallback
        $csvQuery = ['format' => 'csv'];
        if ($gid) {
            $csvQuery['gid'] = $gid;
        }
        $csvResp = $this->httpClient(20)->get("https://docs.google.com/spreadsheets/d/{$spreadsheetId}/export", $csvQuery);
        if ($csvResp->successful() && ! str_contains($csvResp->body(), '<html')) {
            $lines = preg_split("/\r\n|\n|\r/", trim($csvResp->body()));
            $parsed = array_map('str_getcsv', $lines);
            return [
                'spreadsheet_title' => null,
                'headers' => $parsed[0] ?? [],
                'rows' => array_slice($parsed, 1),
            ];
        }

        throw new \RuntimeException(
            'Unable to access Google Spreadsheet. Ensure it is shared with your Service Account email or set to "Anyone with the link can view".'
        );
    }

    /**
     * Generate & cache an OAuth2 access token from Service Account JSON if configured.
     */
    protected function getGoogleAccessToken(): ?string
    {
        $creds = null;
        if ($rawJson = config('google_sheets.service_account_json')) {
            $creds = json_decode($rawJson, true);
        } elseif (($path = config('google_sheets.credentials_path')) && is_file($path)) {
            $creds = json_decode(file_get_contents($path), true);
        }

        if (! is_array($creds) || empty($creds['client_email']) || empty($creds['private_key'])) {
            return null;
        }

        return Cache::remember(self::CACHE_TOKEN_KEY, 3000, function () use ($creds) {
            $now = time();
            $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $claim = $this->base64UrlEncode(json_encode([
                'iss' => $creds['client_email'],
                'scope' => 'https://www.googleapis.com/auth/spreadsheets.readonly',
                'aud' => 'https://oauth2.googleapis.com/token',
                'exp' => $now + 3600,
                'iat' => $now,
            ]));

            $signatureInput = $header . '.' . $claim;
            $signature = '';
            openssl_sign($signatureInput, $signature, $creds['private_key'], OPENSSL_ALGO_SHA256);
            $jwt = $signatureInput . '.' . $this->base64UrlEncode($signature);

            $resp = $this->httpClient(15)->asForm()->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

            if (! $resp->successful()) {
                throw new \RuntimeException('Google OAuth token exchange failed: ' . $resp->body());
            }

            return $resp->json('access_token');
        });
    }

    protected function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    protected function resolveActiveTab(array $tabs, ?string $preferredName, ?string $preferredGid): array
    {
        if (empty($tabs)) {
            return ['name' => $preferredName ?: 'Sheet1', 'gid' => $preferredGid];
        }

        if ($preferredName) {
            foreach ($tabs as $tab) {
                if (strcasecmp($tab['name'], $preferredName) === 0) {
                    return $tab;
                }
            }
        }

        if ($preferredGid) {
            foreach ($tabs as $tab) {
                if ((string) $tab['gid'] === (string) $preferredGid) {
                    return $tab;
                }
            }
        }

        return $tabs[0];
    }

    protected function normalizeHeaders(array $headers): array
    {
        $clean = [];
        foreach ($headers as $idx => $h) {
            $label = trim((string) $h);
            if ($label !== '') {
                $clean[$idx] = $label;
            }
        }
        return $clean;
    }

    protected function mapRowToHeaders(array $headers, array $rowValues): array
    {
        $assoc = [];
        foreach ($headers as $idx => $label) {
            $val = $rowValues[$idx] ?? null;
            if ($val !== null) {
                $val = is_string($val) ? trim($val) : $val;
            }
            if ($val !== null && $val !== '') {
                $assoc[$label] = (string) $val;
            }
        }
        return $assoc;
    }

    /**
     * Filter out empty rows and rows that only contain sheet-wide default formula/dropdown placeholders.
     */
    protected function isMeaningfulRow(array $assoc): bool
    {
        if (empty($assoc)) {
            return false;
        }

        $ignoredDefaults = ['send whatsapp', 'available'];
        foreach ($assoc as $key => $value) {
            $normalized = strtolower(trim((string) $value));
            if ($normalized !== '' && ! in_array($normalized, $ignoredDefaults, true)) {
                return true;
            }
        }

        return false;
    }

    protected function buildRowKey(?string $worksheet, int $rowNumber, array $assoc): string
    {
        $prefix = preg_replace('/[^a-z0-9]+/i', '-', strtolower($worksheet ?: 'sheet'));
        $phase = $assoc['Phase'] ?? '';
        $block = $assoc['Block'] ?? '';
        $plot = $assoc['Plot No.'] ?? ($assoc['Plot No'] ?? '');
        if ($phase !== '' || $block !== '' || $plot !== '') {
            return trim("{$prefix}-r{$rowNumber}-" . md5("{$phase}|{$block}|{$plot}"), '-');
        }

        return "{$prefix}-row-{$rowNumber}";
    }

    /**
     * Intelligently transform any dynamic row into presentation card attributes.
     */
    protected function buildSlideAttributes(array $assoc, int $rowNumber): array
    {
        // Title heuristics: real-estate Phase/Block/Plot OR generic Title/Headline/Name
        $titleParts = [];
        if (! empty($assoc['Phase'])) {
            $titleParts[] = 'Phase ' . $assoc['Phase'];
        }
        if (! empty($assoc['Block'])) {
            $b = $assoc['Block'];
            $titleParts[] = (strlen($b) <= 3 ? 'Block ' . $b : $b);
        }
        $plot = $assoc['Plot No.'] ?? ($assoc['Plot No'] ?? null);
        if (! empty($plot)) {
            $titleParts[] = is_numeric($plot) ? 'Plot #' . $plot : $plot;
        }

        if (empty($titleParts)) {
            foreach (['Title', 'Heading', 'Property', 'Subject', 'Name', 'Client Name'] as $k) {
                if (! empty($assoc[$k])) {
                    $titleParts[] = $assoc[$k];
                    break;
                }
            }
        }

        if (empty($titleParts)) {
            $firstTwo = array_slice(array_values($assoc), 0, 2);
            $titleParts = $firstTwo ?: ["Listing #{$rowNumber}"];
        }

        $title = implode(' • ', $titleParts);

        // Subtitle heuristics
        $subParts = [];
        foreach (['Size', 'Corner/Road', 'Estate', 'City', 'Location', 'Team Member'] as $k) {
            if (! empty($assoc[$k])) {
                $subParts[] = $assoc[$k];
            }
        }
        $subtitle = ! empty($subParts) ? implode(' • ', array_slice($subParts, 0, 3)) : null;

        // Primary Metric (Demand / Price / Budget)
        $primaryMetric = null;
        foreach (['Demand', 'Price', 'Budget', 'Rate', 'Amount'] as $k) {
            if (! empty($assoc[$k])) {
                $val = $assoc[$k];
                $primaryMetric = is_numeric($val) ? "{$val} Lac" : $val;
                break;
            }
        }

        // Status / Badge
        $badgeText = null;
        foreach (['Status', 'Stage', 'Category', 'Type'] as $k) {
            if (! empty($assoc[$k])) {
                $badgeText = $assoc[$k];
                break;
            }
        }

        return [
            'title' => $title,
            'subtitle' => $subtitle,
            'primary_metric' => $primaryMetric,
            'badge_text' => $badgeText,
        ];
    }
}
