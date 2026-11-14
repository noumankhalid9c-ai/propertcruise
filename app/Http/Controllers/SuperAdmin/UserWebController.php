<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\UserRole;
use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\LoginHistory;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserWebController extends Controller
{
    /**
     * List all platform and tenant users with global search and filters.
     */
    public function index(Request $request)
    {
        $query = User::withoutGlobalScopes()
            ->with(['company', 'roles'])
            ->latest();

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($companyId = $request->query('company_id')) {
            $query->where('company_id', $companyId);
        }

        if ($userType = $request->query('user_type')) {
            $query->where('user_type', $userType);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($roleSlug = $request->query('role')) {
            $query->whereHas('roles', fn ($q) => $q->where('slug', $roleSlug));
        }

        $users = $query->paginate(20)->withQueryString();
        $companies = Company::orderBy('name')->get();
        $roles = Role::whereNull('company_id')->get();

        return view('admin.users.index', compact('users', 'companies', 'roles'));
    }

    /**
     * View user details across any tenant.
     */
    public function show(int $id)
    {
        $user = User::withoutGlobalScopes()
            ->with(['company', 'roles.permissions', 'manager'])
            ->findOrFail($id);

        $loginHistory = LoginHistory::where('user_id', $user->id)
            ->latest('login_at')
            ->limit(15)
            ->get();

        return view('admin.users.show', compact('user', 'loginHistory'));
    }

    /**
     * Change account status (active, inactive, suspended).
     */
    public function updateStatus(Request $request, int $id)
    {
        $user = User::withoutGlobalScopes()->findOrFail($id);

        if ($user->id === Auth::id()) {
            return back()->with('error', 'You cannot change your own super admin account status.');
        }

        $validated = $request->validate([
            'status' => 'required|in:active,inactive,suspended',
            'reason' => 'nullable|string|max:255',
        ]);

        $oldStatus = $user->status;
        $newStatus = $validated['status'];
        $isActive = ($newStatus === 'active');

        $user->update([
            'status' => $newStatus,
            'is_active' => $isActive,
        ]);

        AuditLogger::log(
            event: 'admin_user_status_changed',
            auditableType: User::class,
            auditableId: $user->id,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $newStatus],
            description: "Super Admin changed status of {$user->name} ({$user->email}) to '{$newStatus}'" . ($validated['reason'] ? " (Reason: {$validated['reason']})" : "")
        );

        return back()->with('success', "User status updated to '{$newStatus}'.");
    }

    /**
     * Platform-wide login history.
     */
    public function loginHistory(Request $request)
    {
        $query = LoginHistory::with(['user', 'company'])->latest('login_at');

        if ($search = $request->query('search')) {
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('email', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $histories = $query->paginate(25)->withQueryString();

        return view('admin.users.login-history', compact('histories'));
    }
}

