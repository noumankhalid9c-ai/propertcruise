<?php

namespace App\Services\Inventory;

use App\Models\InventoryActivityLog;
use App\Models\InventoryProperty;
use App\Models\InventorySyncState;
use App\Services\Ticker\GoogleSheetsTickerService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class GoogleSheetsInventoryService
{
    public function __construct(
        protected GoogleSheetsTickerService $sheetsClient
    ) {}

    /**
     * Sync only if the configured interval has elapsed.
     */
    public function syncIfStale(?InventorySyncState $state = null): InventorySyncState
    {
        $state = $state ?? InventorySyncState::current();
        $interval = max(30, (int) ($state->sync_interval_seconds ?: 60));

        if ($state->last_synced_at && $state->last_synced_at->diffInSeconds(now()) < max(25, $interval - 5)) {
            return $state;
        }

        return $this->syncNow($state);
    }

    /**
     * Perform a locked synchronization from Google Sheets into inventory_properties.
     */
    public function syncNow(?InventorySyncState $state = null, bool $force = false, ?int $triggeredByUserId = null): InventorySyncState
    {
        $state = $state ?? InventorySyncState::current();
        $lock = Cache::lock('inventory:sync_lock:' . $state->id, 90);

        if (! $lock->get()) {
            return $state->fresh();
        }

        $spreadsheetId = GoogleSheetsTickerService::extractSpreadsheetId($state->spreadsheet_id);

        try {
            $state->update([
                'sync_status' => 'syncing',
                'last_sync_error' => null,
            ]);

            $tabs = $this->sheetsClient->fetchTabs($spreadsheetId);
            $activeTab = $this->resolveActiveTab($tabs, $state->worksheet_name, $state->worksheet_gid);

            $table = $this->sheetsClient->fetchWorksheetTable(
                $spreadsheetId,
                $activeTab['name'] ?? $state->worksheet_name,
                $activeTab['gid'] ?? $state->worksheet_gid
            );

            $state->update([
                'spreadsheet_id' => $spreadsheetId,
                'spreadsheet_title' => $table['spreadsheet_title'] ?? $state->spreadsheet_title,
                'worksheet_name' => $activeTab['name'] ?? $state->worksheet_name,
                'worksheet_gid' => $activeTab['gid'] ?? $state->worksheet_gid,
                'detected_tabs' => ! empty($tabs) ? $tabs : $state->detected_tabs,
            ]);

            return $this->syncFromTable($state, $table['headers'], $table['rows'], $force, $triggeredByUserId);
        } catch (Throwable $e) {
            Log::error('Google Sheets Inventory Bank Sync Failed', [
                'spreadsheet_id' => $spreadsheetId,
                'worksheet' => $state->worksheet_name,
                'error' => $e->getMessage(),
            ]);

            $state->update([
                'sync_status' => 'failed',
                'last_sync_error' => $e->getMessage(),
            ]);

            InventoryActivityLog::create([
                'user_id' => $triggeredByUserId,
                'action' => 'sync_failed',
                'description' => 'Google Sheets synchronization failed: ' . $e->getMessage(),
                'metadata' => ['spreadsheet_id' => $spreadsheetId],
            ]);

            return $state->fresh();
        } finally {
            $lock->release();
        }
    }

    /**
     * Synchronize normalized headers & rows into inventory_properties with change detection.
     */
    public function syncFromTable(
        InventorySyncState $state,
        array $headers,
        array $rows,
        bool $force = false,
        ?int $triggeredByUserId = null
    ): InventorySyncState {
        $cleanHeaders = $this->normalizeHeaders($headers);
        $worksheetName = $state->worksheet_name ?: 'Pc Sheet';
        $now = now();

        $parsedRows = [];
        $seenRowIds = [];

        $baselineRow = (int) ($state->baseline_row_number ?? 0);

        foreach ($rows as $index => $rowValues) {
            $rowNumber = $index + 2; // 1-indexed + header row
            if ($baselineRow > 0 && $rowNumber <= $baselineRow) {
                continue;
            }

            $assoc = $this->mapRowToHeaders($cleanHeaders, $rowValues);

            if (! $this->isMeaningfulRow($assoc)) {
                continue;
            }

            $sourceRowId = $worksheetName . ':row:' . $rowNumber;
            if (isset($seenRowIds[$sourceRowId])) {
                $sourceRowId .= ':dup:' . $index;
            }
            $seenRowIds[$sourceRowId] = true;

            $contentHash = hash('sha256', json_encode($assoc, JSON_UNESCAPED_UNICODE));
            $parsedRows[$sourceRowId] = [
                'row_number' => $rowNumber,
                'assoc' => $assoc,
                'hash' => $contentHash,
            ];
        }

        $added = 0;
        $updated = 0;
        $deleted = 0;

        DB::transaction(function () use ($state, $worksheetName, $parsedRows, $force, $now, $baselineRow, &$added, &$updated, &$deleted) {
            $existing = InventoryProperty::query()
                ->where('source_sheet_id', $state->spreadsheet_id)
                ->where('source_origin', 'google_sheet')
                ->get(['id', 'source_row_id', 'content_hash', 'is_global_lead', 'is_deleted_from_sheet', 'is_locally_edited'])
                ->keyBy('source_row_id');

            $toInsert = [];

            foreach ($parsedRows as $sourceRowId => $item) {
                $record = $existing->get($sourceRowId);
                $attrs = $this->extractIndexedAttributes($item['assoc']);

                if (! $record) {
                    $initialStatus = $this->resolveInitialInternalStatus($attrs['sheet_status']);
                    $toInsert[] = array_merge($attrs, [
                        'source_sheet_id' => $state->spreadsheet_id,
                        'source_worksheet' => $worksheetName,
                        'source_row_id' => $sourceRowId,
                        'source_row_number' => $item['row_number'],
                        'source_origin' => 'google_sheet',
                        'content_hash' => $item['hash'],
                        'source_data' => json_encode($item['assoc'], JSON_UNESCAPED_UNICODE),
                        'internal_status' => $initialStatus,
                        'is_global_lead' => false,
                        'is_deleted_from_sheet' => false,
                        'last_synced_at' => $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                    $added++;
                    continue;
                }

                if (! $record->is_locally_edited && ($force || $record->content_hash !== $item['hash'] || $record->is_deleted_from_sheet)) {
                    InventoryProperty::where('id', $record->id)->update(array_merge($attrs, [
                        'source_worksheet' => $worksheetName,
                        'source_row_number' => $item['row_number'],
                        'content_hash' => $item['hash'],
                        'source_data' => $item['assoc'],
                        'is_deleted_from_sheet' => false,
                        'last_synced_at' => $now,
                    ]));
                    $updated++;
                }
            }

            foreach (array_chunk($toInsert, 250) as $chunk) {
                InventoryProperty::insert($chunk);
            }

            // Only mirror deletions when not in new-rows-only baseline mode (otherwise keep existing system data intact)
            if ($baselineRow === 0) {
                $missingIdsToDelete = [];
                $missingIdsToSoftMark = [];
                foreach ($existing as $sourceRowId => $record) {
                    if (! isset($parsedRows[$sourceRowId]) && ! $record->is_deleted_from_sheet) {
                        if ($record->is_global_lead) {
                            $missingIdsToSoftMark[] = $record->id;
                        } else {
                            $missingIdsToDelete[] = $record->id;
                        }
                        $deleted++;
                    }
                }

                if (! empty($missingIdsToDelete)) {
                    foreach (array_chunk($missingIdsToDelete, 250) as $chunk) {
                        InventoryProperty::whereIn('id', $chunk)->delete();
                    }
                }

                if (! empty($missingIdsToSoftMark)) {
                    InventoryProperty::whereIn('id', $missingIdsToSoftMark)->update([
                        'is_deleted_from_sheet' => true,
                        'last_synced_at' => $now,
                    ]);
                }
            }
        });

        $totalActive = InventoryProperty::query()
            ->where('source_sheet_id', $state->spreadsheet_id)
            ->where('is_deleted_from_sheet', false)
            ->count();

        $state->update([
            'detected_headers' => $cleanHeaders,
            'sync_status' => 'synced',
            'last_synced_at' => $now,
            'last_sync_error' => null,
            'total_synced_count' => $totalActive,
            'last_added_count' => $added,
            'last_updated_count' => $updated,
            'last_deleted_count' => $deleted,
        ]);

        if ($added > 0 || $updated > 0 || $deleted > 0 || $triggeredByUserId !== null) {
            InventoryActivityLog::create([
                'user_id' => $triggeredByUserId,
                'action' => 'sync_completed',
                'description' => "Synced {$totalActive} inventory records (+{$added} added, {$updated} updated, {$deleted} removed).",
                'metadata' => [
                    'added' => $added,
                    'updated' => $updated,
                    'deleted' => $deleted,
                    'total' => $totalActive,
                ],
            ]);
        }

        return $state->fresh();
    }

    /**
     * Optionally append a manually added row to Google Sheets when Service Account write credentials exist.
     *
     * @return array{pushed: bool, message: string}
     */
    public function appendRowToSheet(InventorySyncState $state, array $assocRow): array
    {
        $credsPath = config('google_sheets.credentials_path');
        $rawJson = config('google_sheets.service_account_json');

        $creds = null;
        if (! empty($rawJson)) {
            $creds = json_decode((string) $rawJson, true);
        } elseif ($credsPath && is_file($credsPath)) {
            $creds = json_decode((string) file_get_contents($credsPath), true);
        }

        if (! is_array($creds) || empty($creds['client_email']) || empty($creds['private_key'])) {
            return [
                'pushed' => false,
                'message' => 'Saved locally. Google Sheets write-back requires a configured Service Account JSON with Editor access.',
            ];
        }

        try {
            $token = $this->getWriteAccessToken($creds);
            if (! $token) {
                return [
                    'pushed' => false,
                    'message' => 'Saved locally. Could not obtain Google OAuth write token.',
                ];
            }

            $headers = $state->detected_headers ?: array_keys($assocRow);
            $values = [];
            foreach ($headers as $header) {
                $values[] = (string) ($assocRow[$header] ?? '');
            }

            $range = urlencode(($state->worksheet_name ?: 'Pc Sheet') . '!A1');
            $url = "https://sheets.googleapis.com/v4/spreadsheets/{$state->spreadsheet_id}/values/{$range}:append?valueInputOption=USER_ENTERED";

            $http = Http::timeout(15)->withToken($token);
            if (! filter_var(config('google_sheets.verify_ssl', true), FILTER_VALIDATE_BOOLEAN)) {
                $http = $http->withoutVerifying();
            }

            $response = $http->post($url, [
                'values' => [$values],
            ]);

            if ($response->successful()) {
                return [
                    'pushed' => true,
                    'message' => 'Saved locally and appended to Google Sheets.',
                ];
            }

            return [
                'pushed' => false,
                'message' => 'Saved locally, but Google Sheets append returned HTTP ' . $response->status() . '.',
            ];
        } catch (Throwable $e) {
            Log::warning('Inventory manual append to Google Sheets failed', ['error' => $e->getMessage()]);

            return [
                'pushed' => false,
                'message' => 'Saved locally. Google Sheets write-back error: ' . $e->getMessage(),
            ];
        }
    }

    protected function getWriteAccessToken(array $creds): ?string
    {
        $now = time();
        $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claim = $this->base64UrlEncode(json_encode([
            'iss' => $creds['client_email'],
            'scope' => 'https://www.googleapis.com/auth/spreadsheets',
            'aud' => 'https://oauth2.googleapis.com/token',
            'exp' => $now + 3600,
            'iat' => $now,
        ]));

        $signature = '';
        if (! openssl_sign("{$header}.{$claim}", $signature, $creds['private_key'], 'SHA256')) {
            return null;
        }

        $jwt = "{$header}.{$claim}." . $this->base64UrlEncode($signature);
        $http = Http::timeout(15);
        if (! filter_var(config('google_sheets.verify_ssl', true), FILTER_VALIDATE_BOOLEAN)) {
            $http = $http->withoutVerifying();
        }

        $res = $http->asForm()->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt,
        ]);

        return $res->successful() ? $res->json('access_token') : null;
    }

    protected function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    protected function resolveActiveTab(array $tabs, ?string $preferredName, ?string $preferredGid): array
    {
        if (empty($tabs)) {
            return ['name' => $preferredName ?: 'Pc Sheet', 'gid' => $preferredGid];
        }

        foreach ($tabs as $tab) {
            if ($preferredName && strcasecmp($tab['name'], $preferredName) === 0) {
                return $tab;
            }
        }

        foreach ($tabs as $tab) {
            if ($preferredGid && (string) ($tab['gid'] ?? '') === (string) $preferredGid) {
                return $tab;
            }
        }

        return $tabs[0];
    }

    protected function normalizeHeaders(array $headers): array
    {
        $result = [];
        $seen = [];

        foreach ($headers as $i => $raw) {
            $clean = trim((string) $raw);
            if ($clean === '') {
                continue;
            }

            if (isset($seen[$clean])) {
                $seen[$clean]++;
                $clean .= ' (' . $seen[$clean] . ')';
            } else {
                $seen[$clean] = 1;
            }

            $result[$i] = $clean;
        }

        return $result;
    }

    protected function mapRowToHeaders(array $headers, array $rowValues): array
    {
        $assoc = [];
        foreach ($headers as $colIndex => $headerName) {
            $val = isset($rowValues[$colIndex]) ? trim((string) $rowValues[$colIndex]) : '';
            $assoc[$headerName] = $val;
        }

        return $assoc;
    }

    protected function isMeaningfulRow(array $assoc): bool
    {
        foreach ($assoc as $val) {
            if (trim((string) $val) !== '') {
                return true;
            }
        }

        return false;
    }

    protected function extractIndexedAttributes(array $assoc): array
    {
        $find = function (array $candidates) use ($assoc): ?string {
            foreach ($assoc as $key => $value) {
                $norm = preg_replace('/[^a-z0-9]/', '', strtolower((string) $key));
                foreach ($candidates as $candidate) {
                    if ($norm === $candidate && trim((string) $value) !== '') {
                        return trim((string) $value);
                    }
                }
            }
            return null;
        };

        $rawDemand = $find(['demand', 'price', 'amount', 'rate', 'budget']);
        $numericDemand = null;
        if ($rawDemand !== null) {
            $cleaned = preg_replace('/[^0-9.]/', '', str_replace(',', '', $rawDemand));
            if ($cleaned !== '' && is_numeric($cleaned)) {
                $numericDemand = round((float) $cleaned, 2);
            }
        }

        $size = $find(['size', 'area', 'plotsize', 'marla', 'kanal']);
        $remarks = $find(['remarks', 'remark', 'requirement', 'requirements', 'notes', 'description', 'details']);
        $propertyType = $find(['propertytype', 'type', 'category']);

        if ($propertyType === null) {
            $haystack = strtolower(($size ?? '') . ' ' . ($remarks ?? '') . ' ' . ($find(['plotno', 'plot']) ?? ''));
            if (str_contains($haystack, 'commercial') || str_contains($haystack, 'shop') || str_contains($haystack, 'plaza')) {
                $propertyType = 'Commercial';
            } elseif (str_contains($haystack, 'house') || str_contains($haystack, 'home') || str_contains($haystack, 'villa')) {
                $propertyType = 'House';
            } elseif (str_contains($haystack, 'file')) {
                $propertyType = 'File';
            } else {
                $propertyType = 'Plot';
            }
        }

        $searchParts = [];
        foreach ($assoc as $v) {
            $v = trim((string) $v);
            if ($v !== '') {
                $searchParts[] = $v;
            }
        }

        $sheetDate = mb_substr((string) $find(['date', 'listeddate', 'sheetdate']), 0, 60) ?: null;

        return [
            'sheet_date' => $sheetDate,
            'sort_date' => InventoryProperty::parseSheetDate($sheetDate),
            'phase' => mb_substr((string) $find(['phase', 'sector']), 0, 60) ?: null,
            'block' => mb_substr((string) $find(['block', 'street']), 0, 60) ?: null,
            'plot_no' => mb_substr((string) $find(['plotno', 'plot', 'plotnumber', 'propertyno']), 0, 100) ?: null,
            'demand' => $numericDemand,
            'size' => mb_substr((string) $size, 0, 80) ?: null,
            'property_type' => mb_substr((string) $propertyType, 0, 80) ?: null,
            'corner_road' => mb_substr((string) $find(['cornerroad', 'corner', 'road', 'facing', 'category']), 0, 120) ?: null,
            'dealer_name' => mb_substr((string) $find(['name', 'dealername', 'dealer', 'owner', 'contactperson']), 0, 160) ?: null,
            'estate' => mb_substr((string) $find(['estate', 'agency', 'company', 'office']), 0, 160) ?: null,
            'phone_number' => mb_substr((string) $find(['number', 'phone', 'mobile', 'contact', 'whatsapp']), 0, 80) ?: null,
            'remarks' => $remarks,
            'sheet_status' => mb_substr((string) $find(['status', 'availability', 'sheetstatus']), 0, 80) ?: null,
            'team_member' => mb_substr((string) $find(['teammember', 'member', 'agent', 'handledby']), 0, 120) ?: null,
            'search_text' => mb_strtolower(implode(' | ', $searchParts)),
        ];
    }

    protected function resolveInitialInternalStatus(?string $sheetStatus): string
    {
        if (! $sheetStatus) {
            return 'Available';
        }

        $norm = strtolower(trim($sheetStatus));
        return match (true) {
            str_contains($norm, 'sold') => 'Sold',
            str_contains($norm, 'biana'), str_contains($norm, 'reserve') => 'Reserved',
            str_contains($norm, 'hold') => 'Hold',
            str_contains($norm, 'not confirm'), str_contains($norm, 'pending') => 'Pending Verification',
            str_contains($norm, 'inactive') => 'Inactive',
            default => 'Available',
        };
    }
}
