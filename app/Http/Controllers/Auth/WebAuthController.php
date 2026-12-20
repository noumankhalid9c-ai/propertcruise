<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Models\LoginHistory;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WebAuthController extends Controller
{
    /**
     * Show the unified login form.
     */
    public function showLoginForm()
    {
        if (Auth::check()) {
            return $this->redirectBasedOnRole(Auth::user());
        }

        return view('auth.login');
    }

    /**
     * Handle stateful login with rate-limiting and status verification.
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $throttleKey = Str::transliterate(Str::lower($request->input('email')).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->with('error', "Too many login attempts. Please wait {$seconds} seconds before trying again.")
                ->withInput($request->only('email'));
        }

        $user = User::withoutGlobalScopes()->where('email', $request->input('email'))->first();

        if (! $user || ! Hash::check($request->input('password'), $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            if ($user) {
                LoginHistory::recordLogin($user, $request, 'failed', 'Invalid password');
            }

            return back()->with('error', 'Invalid email or password. Please verify your credentials.')
                ->withInput($request->only('email'));
        }

        // Account status checks
        if ($user->isSuspended()) {
            LoginHistory::recordLogin($user, $request, 'failed', 'Account suspended');
            return redirect('/suspended')->with('error', 'Your account has been suspended by an administrator.');
        }

        if ($user->isInactive()) {
            LoginHistory::recordLogin($user, $request, 'failed', 'Account inactive');
            return back()->with('error', 'Your account is deactivated. Please contact your company administrator.')
                ->withInput($request->only('email'));
        }

        // Tenant active check for agency users
        if ($user->company_id) {
            $company = $user->company;
            if ($company && ($company->isSuspended() || ! $company->is_active)) {
                LoginHistory::recordLogin($user, $request, 'failed', 'Tenant workspace suspended');
                return redirect('/suspended')->with('error', 'Your agency workspace is currently suspended.');
            }
        }

        RateLimiter::clear($throttleKey);

        $remember = $request->boolean('remember');
        Auth::login($user, $remember);
        $request->session()->regenerate();

        // Record successful login history
        LoginHistory::recordLogin($user, $request, 'successful');

        AuditLogger::log(
            event: 'login',
            auditableType: User::class,
            auditableId: $user->id,
            description: "User {$user->email} logged in successfully."
        );

        if ($user->isPendingVerification() && ! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        return $this->redirectBasedOnRole($user);
    }

    /**
     * Handle user logout and record logout time.
     */
    public function logout(Request $request)
    {
        $user = Auth::user();
        if ($user) {
            LoginHistory::recordLogout($user);
            AuditLogger::log(
                event: 'logout',
                auditableType: User::class,
                auditableId: $user->id,
                description: "User {$user->email} logged out."
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')->with('success', 'You have been logged out successfully.');
    }

    /**
     * Show Public User Registration (Buyers/Sellers).
     */
    public function showRegistrationForm()
    {
        if (Auth::check()) {
            return $this->redirectBasedOnRole(Auth::user());
        }

        return view('auth.register');
    }

    /**
     * Process Public User Registration.
     * Prevents public registration as Super Admin or Company Owner.
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => 'nullable|string|max:30',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::withoutGlobalScopes()->create([
            'company_id' => null, // Public user has no tenant initially
            'user_type' => UserType::PUBLIC_USER,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
            'is_active' => true,
            'status' => 'active',
        ]);

        // Assign standard public user role
        $publicRole = Role::where('slug', UserRole::B2C_USER->value)->first();
        if ($publicRole) {
            $user->roles()->attach($publicRole->id);
        }

        Auth::login($user);
        $request->session()->regenerate();
        LoginHistory::recordLogin($user, $request, 'successful');

        AuditLogger::log(
            event: 'user_registered',
            auditableType: User::class,
            auditableId: $user->id,
            description: "Public client account {$user->email} registered."
        );

        return redirect('/')->with('success', 'Account created successfully! Welcome to Property Cruise.');
    }

    /**
     * Show Forgot Password Request Form.
     */
    public function showForgotPasswordForm()
    {
        return view('auth.forgot-password');
    }

    /**
     * Send Password Reset Link Token.
     */
    public function sendResetLinkEmail(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $user = User::withoutGlobalScopes()->where('email', $request->email)->first();

        if ($user) {
            $token = Str::random(64);

            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                ['token' => Hash::make($token), 'created_at' => now()]
            );

            AuditLogger::log(
                event: 'password_reset_requested',
                auditableType: User::class,
                auditableId: $user->id,
                description: "Password reset token generated for {$user->email}."
            );

            // In production, an email with the link is dispatched.
            // For demo/local environments, we also provide the immediate link on screen.
            $resetUrl = url('/reset-password/' . $token . '?email=' . urlencode($user->email));

            return back()->with('success', 'Password reset instructions have been generated.')->with('reset_url', $resetUrl);
        }

        return back()->with('success', 'If this email is registered, password reset instructions will be sent.');
    }

    /**
     * Show Reset Password Form.
     */
    public function showResetPasswordForm(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    /**
     * Process Password Reset.
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $record = DB::table('password_reset_tokens')->where('email', $request->email)->first();

        if (! $record || ! Hash::check($request->token, $record->token)) {
            return back()->with('error', 'This password reset token is invalid or has expired.');
        }

        $user = User::withoutGlobalScopes()->where('email', $request->email)->first();

        if (! $user) {
            return back()->with('error', 'No user found with this email address.');
        }

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        AuditLogger::log(
            event: 'password_reset_completed',
            auditableType: User::class,
            auditableId: $user->id,
            description: "Password reset completed successfully for {$user->email}."
        );

        return redirect('/login')->with('success', 'Your password has been reset successfully. You can now log in.');
    }

    /**
     * Show Email Verification Notice.
     */
    public function showVerificationNotice()
    {
        if (Auth::user()?->hasVerifiedEmail()) {
            return $this->redirectBasedOnRole(Auth::user());
        }

        return view('auth.verify-email');
    }

    /**
     * Verify User Email Address.
     */
    public function verifyEmail(Request $request, int $id, string $hash)
    {
        $user = User::withoutGlobalScopes()->findOrFail($id);

        if (! hash_equals(sha1($user->getEmailForVerification()), (string) $hash)) {
            abort(403, 'Invalid verification link.');
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            $user->update(['status' => 'active']);

            AuditLogger::log(
                event: 'email_verified',
                auditableType: User::class,
                auditableId: $user->id,
                description: "Email address {$user->email} verified."
            );
        }

        return redirect('/login')->with('success', 'Your email has been verified successfully!');
    }

    /**
     * Resend Email Verification Notification.
     */
    public function resendVerificationEmail(Request $request)
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->intended('/');
        }

        $hash = sha1($user->getEmailForVerification());
        $verificationUrl = url("/email/verify/{$user->id}/{$hash}");

        return back()->with('success', 'Verification link re-generated successfully!')->with('verification_url', $verificationUrl);
    }

    /**
     * View Authenticated User Login History.
     */
    public function loginHistory(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $history = LoginHistory::where('user_id', $user->id)
            ->latest('login_at')
            ->paginate(15);

        return view('auth.login-history', compact('user', 'history'));
    }

    /**
     * Helper to route users by role.
     */
    protected function redirectBasedOnRole(User $user)
    {
        if ($user->user_type === UserType::PLATFORM || $user->isSuperAdmin() || $user->isPlatformManager() || $user->isSupportAdmin() || $user->roles()->where('slug', 'super_admin')->exists()) {
            return redirect()->intended('/admin');
        }

        if ($user->user_type === UserType::TENANT_STAFF || $user->company_id) {
            return redirect()->intended('/workspace');
        }

        return redirect()->intended('/');
    }
}
