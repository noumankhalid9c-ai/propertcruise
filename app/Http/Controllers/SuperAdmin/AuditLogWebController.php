<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogWebController extends Controller
{
    public function index(Request $request): View
    {
        $query = AuditLog::with('user:id,name,email');

        if ($request->filled('event')) {
            $query->where('event', $request->query('event'));
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->query('user_id'));
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('created_at', [
                "{$request->query('start_date')} 00:00:00",
                "{$request->query('end_date')} 23:59:59"
            ]);
        }

        $logs = $query->latest()->paginate(25);
        $events = AuditLog::select('event')->distinct()->pluck('event');
        $users = User::withoutGlobalScopes()->where('is_active', true)->select('id', 'name')->get();

        return view('admin.audit_logs.index', compact('logs', 'events', 'users'));
    }

    public function export(Request $request)
    {
        $query = AuditLog::with('user:id,name');

        if ($request->filled('event')) {
            $query->where('event', $request->query('event'));
        }

        $logs = $query->latest()->limit(5000)->get();

        $output = fopen('php://temp', 'r+');
        fputcsv($output, ['ID', 'Timestamp', 'Event', 'User', 'Target Type', 'Target ID', 'Description', 'IP Address']);

        foreach ($logs as $log) {
            fputcsv($output, [
                $log->id,
                $log->created_at->format('Y-m-d H:i:s'),
                $log->event,
                $log->user?->name ?? 'System',
                class_basename($log->auditable_type ?? 'N/A'),
                $log->auditable_id ?? 'N/A',
                $log->description ?? '',
                $log->ip_address ?? '127.0.0.1',
            ]);
        }

        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="audit_logs_' . date('Ymd_His') . '.csv"',
        ]);
    }
}

