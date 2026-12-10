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

        // sizes on the screens: 1572864 => "1.5 MB" (no intl extension needed, unlike Number::fileSize())
        Str::macro('fileSize', function ($bytes): string {
            $units = ['B', 'KB', 'MB', 'GB', 'TB'];
            $size = max(0, (float) $bytes);
            for ($i = 0; $size >= 1024 && $i < count($units) - 1; $i++) {
                $size /= 1024;
            }

            return number_format($size, $i === 0 || $size >= 100 ? 0 : 1) . ' ' . $units[$i];
        });

        // human dates on the screens, in the app locale (formats in messages.ui.formats): Str::date($at) => "Thu, 10 Dec 2026",
        // Str::dateTime($at) => "Thu, 10 Dec 2026 · 1:30 PM", Str::shortDate($at) => "Thu, 10 Dec"; null => ""
        $format = function ($date, string $key): string {
            if ($date === null || $date === '') {
                return '';
            }

            return \Illuminate\Support\Carbon::parse($date)->locale(app()->getLocale())->translatedFormat(__('messages.ui.formats.' . $key));
        };
        Str::macro('date', fn ($date): string => $format($date, 'date'));
        Str::macro('shortDate', fn ($date): string => $format($date, 'short_date'));
        Str::macro('dateTime', fn ($date): string => $date === null || $date === ''
            ? '' : __('messages.ui.formats.date_time', ['date' => $format($date, 'date'), 'time' => $format($date, 'time')]));

        // super-admin passes every permission check; only admins can hold it
        Gate::before(function ($user, $ability) {
            return $user instanceof User && $user->hasUserableType(Admin::class) && $user->hasRole('super-admin') ? true : null;
        });
    }
}
