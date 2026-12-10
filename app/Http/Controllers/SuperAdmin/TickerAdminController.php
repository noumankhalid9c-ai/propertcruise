<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\TickerSetting;
use App\Models\TickerSlide;
use App\Services\Ticker\GoogleSheetsTickerService;
use Illuminate\Http\Request;

class TickerAdminController extends Controller
{
    public function __construct(
        protected GoogleSheetsTickerService $tickerService
    ) {}

    public function index(Request $request)
    {
        $setting = TickerSetting::current();

        $slidesQuery = TickerSlide::where('ticker_setting_id', $setting->id)->orderBy('sort_order');

        if ($search = trim((string) $request->query('q'))) {
            $slidesQuery->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('subtitle', 'like', "%{$search}%")
                    ->orWhere('badge_text', 'like', "%{$search}%")
                    ->orWhere('primary_metric', 'like', "%{$search}%");
            });
        }

        $slides = $slidesQuery->paginate(25)->withQueryString();
        $enabledCount = TickerSlide::where('ticker_setting_id', $setting->id)->where('is_enabled', true)->count();

        return view('admin.ticker.index', compact('setting', 'slides', 'enabledCount', 'search'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'spreadsheet_id' => ['required', 'string', 'max:255'],
            'worksheet_name' => ['required', 'string', 'max:120'],
            'slide_duration_seconds' => ['required', 'integer', 'min:3', 'max:120'],
            'sync_interval_seconds' => ['required', 'integer', 'min:15', 'max:600'],
            'max_slides' => ['required', 'integer', 'min:0', 'max:10000'],
            'transition_effect' => ['required', 'in:fade,slide,zoom'],
            'webhook_secret' => ['nullable', 'string', 'max:120'],
        ]);

        $setting = TickerSetting::current();
        $cleanId = GoogleSheetsTickerService::extractSpreadsheetId($validated['spreadsheet_id']);

        $setting->update([
            'spreadsheet_id' => $cleanId,
            'spreadsheet_url' => "https://docs.google.com/spreadsheets/d/{$cleanId}/edit",
            'worksheet_name' => $validated['worksheet_name'],
            'worksheet_gid' => null, // Re-resolve gid for the newly chosen worksheet_name
            'slide_duration_seconds' => $validated['slide_duration_seconds'],
            'sync_interval_seconds' => $validated['sync_interval_seconds'],
            'max_slides' => $validated['max_slides'],
            'auto_play' => $request->boolean('auto_play'),
            'transition_effect' => $validated['transition_effect'],
            'webhook_secret' => $validated['webhook_secret'] ?: null,
        ]);

        $synced = $this->tickerService->syncNow($setting, true);

        if ($synced->last_sync_status === 'success') {
            return redirect()->route('admin.ticker.index')->with(
                'success',
                "Ticker settings saved and synchronized {$synced->last_synced_count} slides from [{$synced->worksheet_name}]."
            );
        }

        return redirect()->route('admin.ticker.index')->with(
            'error',
            'Settings saved, but Google Sheets sync returned an error: ' . $synced->last_sync_error
        );
    }

    public function syncNow()
    {
        $setting = $this->tickerService->syncNow(null, true);

        if ($setting->last_sync_status === 'success') {
            return redirect()->route('admin.ticker.index')->with(
                'success',
                "Synchronized {$setting->last_synced_count} slides from [{$setting->worksheet_name}] at " . now()->format('h:i:s A') . '.'
            );
        }

        return redirect()->route('admin.ticker.index')->with(
            'error',
            'Sync failed: ' . ($setting->last_sync_error ?? 'Unknown error')
        );
    }

    public function toggleSlide(int $id)
    {
        $slide = TickerSlide::findOrFail($id);
        $slide->update(['is_enabled' => ! $slide->is_enabled]);
        $this->tickerService->invalidateFeedCache($slide->ticker_setting_id);

        return back()->with('success', "Slide \"{$slide->title}\" " . ($slide->is_enabled ? 'enabled' : 'disabled') . '.');
    }
}
