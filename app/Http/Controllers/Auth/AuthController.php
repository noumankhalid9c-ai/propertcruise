<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::withoutGlobalScopes()->where('email', $credentials['email'])->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials do not match our records.'],
            ]);
        }

        if (!$user->is_active) {
            return $this->error('Your account has been deactivated. Please contact support.', 403);
        }

        // If user belongs to a tenant company, check if company is active
        if ($user->company_id) {
            $company = $user->company;
            if (!$company || !$company->is_active || $company->isSuspended()) {
                return $this->error('Your agency workspace is currently suspended.', 403);
            }
        }

        $token = $user->createToken('auth-token')->plainTextToken;

        AuditLogger::log(
            event: 'login',
            auditableType: User::class,
            auditableId: $user->id,
            description: "User {$user->email} logged in successfully."
        );

        return $this->success([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'user_type' => $user->user_type->value,
                'company_id' => $user->company_id,
                'company' => $user->company ? [
                    'id' => $user->company->id,
                    'name' => $user->company->name,
                    'slug' => $user->company->slug,
                ] : null,
                'roles' => $user->roles->pluck('slug'),
            ],
        ], 'Login successful.');
    }

    public function user(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->load(['company.activeSubscription.package', 'roles.permissions']);

        return $this->success($user);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user) {
            $user->currentAccessToken()?->delete();
            AuditLogger::log(
                event: 'logout',
                auditableType: User::class,
                auditableId: $user->id,
                description: "User {$user->email} logged out."
            );
        }

        return $this->success(null, 'Logged out successfully.');
    }
}

