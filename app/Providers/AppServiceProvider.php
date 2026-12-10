<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use App\Services\CompanySettings;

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
        $settings = app(CompanySettings::class)->all();
        $timezone = $settings['timezone'] ?? config('app.timezone', 'UTC');
        if (!in_array($timezone, timezone_identifiers_list(), true)) {
            $timezone = 'UTC';
        }
        $companyName = $settings['company_name'] ?: 'Generic Business';

        config(['app.timezone' => $timezone, 'app.name' => $companyName]);
        date_default_timezone_set($timezone);

        View::share('companyName', $companyName);
        View::share('companyAddress', $settings['address']);
        View::share('companyTagline', $settings['tagline']);
        View::share('companyPhone', $settings['phone_numbers']);
        View::share('companyEmail', $settings['email']);
        View::share('currencySymbol', $settings['currency_symbol']);
        View::share('currencyCode', $settings['currency_code']);
        View::share('companyLogoUrl', $settings['logo_url']);
        View::share('companyFooter', $settings['footer_text']);
        View::share('customerWording', $settings['customer_wording']);
    }
}
