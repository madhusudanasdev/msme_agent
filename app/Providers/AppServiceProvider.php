<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('manage-scheme-documents', fn (User $user): bool => $user->is_scheme_admin);
        Gate::define('access-business-area', fn (?User $user): bool => ! $user?->is_scheme_admin);

        ResetPassword::createUrlUsing(fn (User $user, string $token): string =>
            rtrim(config('app.url'), '/').route('password.reset', [
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ], absolute: false)
        );
    }
}
