<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Throwable;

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
        $timezone = config('app.timezone', 'Asia/Karachi');
        $companyName = config('app.name', 'FactoryOS');
        $companyAddress = null;

        try {
            if (Schema::hasTable('business_settings')) {
                $settings = DB::table('business_settings')
                    ->whereIn('key', ['timezone', 'factory_name', 'factory_address'])
                    ->pluck('value', 'key');

                $configuredTimezone = $settings->get('timezone');
                if ($configuredTimezone && in_array($configuredTimezone, timezone_identifiers_list(), true)) {
                    $timezone = $configuredTimezone;
                }

                $companyName = $settings->get('factory_name') ?: $companyName;
                $companyAddress = $settings->get('factory_address');
            }
        } catch (Throwable) {
            // Keep application defaults available during setup and migrations.
        }

        config(['app.timezone' => $timezone, 'app.name' => $companyName]);
        date_default_timezone_set($timezone);

        View::share('companyName', $companyName);
        View::share('companyAddress', $companyAddress);
    }
}
