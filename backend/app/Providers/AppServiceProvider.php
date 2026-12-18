<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Gate::define('access-admin', fn (User $user): bool => $user->isAdmin() && $user->is_active && $user->email_verified_at !== null);

        ResetPassword::createUrlUsing(function (User $user, string $token): string {
            return rtrim(config('auth.frontend_url'), '/').'/reinitialiser-mot-de-passe?'.http_build_query([
                'email' => $user->email,
                'token' => $token,
            ]);
        });

        RateLimiter::for('login', function (Request $request): array {
            $email = $request->input('email');
            $key = is_string($email) ? mb_strtolower(trim($email)) : '';

            return [
                Limit::perMinute(20)->by('login-ip:'.$request->ip()),
                Limit::perMinute(5)->by('login-account:'.hash('sha256', $key)),
            ];
        });
        RateLimiter::for('registration', fn (Request $request): Limit => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('recovery', fn (Request $request): Limit => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('verification', fn (Request $request): Limit => Limit::perMinute(1)->by($request->user()->id));
        RateLimiter::for('password-change', fn (Request $request): Limit => Limit::perMinute(5)->by($request->user()->id));
    }
}
