<?php

namespace App\Models;

use App\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;

class LoginHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'company_id',
        'login_at',
        'logout_at',
        'ip_address',
        'user_agent',
        'browser',
        'platform',
        'status',
        'failure_reason',
    ];

    protected $casts = [
        'login_at' => 'datetime',
        'logout_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Record a new login attempt.
     */
    public static function recordLogin(User $user, Request $request, string $status = 'successful', ?string $failureReason = null): self
    {
        $userAgent = $request->userAgent() ?? '';
        $browser = self::detectBrowser($userAgent);
        $platform = self::detectPlatform($userAgent);

        $record = self::create([
            'user_id' => $user->id,
            'company_id' => $user->company_id,
            'login_at' => now(),
            'ip_address' => $request->ip(),
            'user_agent' => substr($userAgent, 0, 500),
            'browser' => $browser,
            'platform' => $platform,
            'status' => $status,
            'failure_reason' => $failureReason,
        ]);

        if ($status === 'successful') {
            $user->update(['last_login_at' => now()]);
        }

        return $record;
    }

    /**
     * Record logout timestamp for the user's latest session.
     */
    public static function recordLogout(User $user): void
    {
        self::where('user_id', $user->id)
            ->whereNull('logout_at')
            ->latest('login_at')
            ->first()
            ?->update(['logout_at' => now()]);
    }

    private static function detectBrowser(string $userAgent): string
    {
        if (str_contains($userAgent, 'Edg')) return 'Edge';
        if (str_contains($userAgent, 'Chrome')) return 'Chrome';
        if (str_contains($userAgent, 'Firefox')) return 'Firefox';
        if (str_contains($userAgent, 'Safari')) return 'Safari';
        if (str_contains($userAgent, 'Opera') || str_contains($userAgent, 'OPR')) return 'Opera';
        return 'Unknown Browser';
    }

    private static function detectPlatform(string $userAgent): string
    {
        if (str_contains($userAgent, 'Windows')) return 'Windows';
        if (str_contains($userAgent, 'Macintosh') || str_contains($userAgent, 'Mac OS')) return 'macOS';
        if (str_contains($userAgent, 'Linux')) return 'Linux';
        if (str_contains($userAgent, 'Android')) return 'Android';
        if (str_contains($userAgent, 'iPhone') || str_contains($userAgent, 'iPad')) return 'iOS';
        return 'Unknown OS';
    }
}

