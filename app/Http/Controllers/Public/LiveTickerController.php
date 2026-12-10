<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\TickerSetting;
use App\Services\Ticker\GoogleSheetsTickerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LiveTickerController extends Controller
{
    public function __construct(
        protected GoogleSheetsTickerService $tickerService
    ) {}

    public function show(Request $request)
    {
        $setting = TickerSetting::current();

        if (! $setting->last_synced_at) {
            $setting = $this->tickerService->syncIfStale($setting);
        }

        $feed = $this->tickerService->getFeedPayload($setting);
        $isFullscreenDefault = $request->boolean('fullscreen') || $request->is('ticker/tv');

        return view('ticker.show', compact('setting', 'feed', 'isFullscreenDefault'));
    }

    public function feed(Request $request): JsonResponse
    {
        $setting = $this->tickerService->syncIfStale();
        $feed = $this->tickerService->getFeedPayload($setting);

        $clientHash = $request->query('hash');
        $clientUpdated = $request->query('updated_at');

        if (
            $clientHash
            && $clientHash === ($feed['sync_hash'] ?? null)
            && $clientUpdated === ($feed['last_synced_at'] ?? null)
        ) {
            return response()->json([
                'changed' => false,
                'sync_hash' => $feed['sync_hash'],
                'last_synced_at' => $feed['last_synced_at'],
                'last_synced_human' => $feed['last_synced_human'],
                'last_sync_status' => $feed['last_sync_status'],
            ]);
        }

        return response()->json([
            'changed' => true,
            'data' => $feed,
        ]);
    }

    public function webhook(Request $request): JsonResponse
    {
        $setting = TickerSetting::current();
        $expectedSecret = $setting->webhook_secret ?: config('google_sheets.webhook_secret');

        if ($expectedSecret) {
            $provided = $request->header('X-Webhook-Secret') ?? $request->input('secret');
            if (! hash_equals((string) $expectedSecret, (string) $provided)) {
                return response()->json(['message' => 'Unauthorized webhook secret'], 403);
            }
        }

        $updated = $this->tickerService->syncNow($setting, true);

        return response()->json([
            'status' => $updated->last_sync_status,
            'synced_count' => $updated->last_synced_count,
            'last_synced_at' => $updated->last_synced_at?->toIso8601String(),
            'error' => $updated->last_sync_error,
        ]);
    }
}
