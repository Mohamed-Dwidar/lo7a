<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Modules\AdminModule\app\Models\Admin;
use Modules\UserModule\app\Models\User;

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
        // drop menu options text: "day_use" / "day use" => "Day Use" (Arabic and the existing capitals are kept)
        Str::macro('humanize', function (?string $text): string {
            return ucwords(trim(preg_replace('/\s+/u', ' ', str_replace('_', ' ', (string) $text))));
        });

        // prices on the screens: 1250.5 => "1,250.50 EGP" (messages.ui.money); null => ""
        Str::macro('money', function ($amount): string {
            return $amount === null || $amount === '' ? '' : __('messages.ui.money', ['amount' => number_format((float) $amount, 2)]);
        });

        // super-admin passes every permission check; only admins can hold it
        Gate::before(function ($user, $ability) {
            return $user instanceof User && $user->hasUserableType(Admin::class) && $user->hasRole('super-admin') ? true : null;
        });
    }
}
