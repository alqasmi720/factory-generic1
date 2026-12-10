<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class CompanySettings
{
    public const CACHE_KEY = 'company.settings';

    public function all(): array
    {
        try {
            if (!Schema::hasTable('business_settings')) {
                return $this->defaults();
            }

            return Cache::remember(self::CACHE_KEY, 300, function () {
                $settings = DB::table('business_settings')->pluck('value', 'key');
                $values = $this->defaults();

                $aliases = [
                    'company_name' => 'factory_name',
                    'address' => 'factory_address',
                    'phone_numbers' => 'factory_phone',
                    'currency_code' => 'currency',
                ];
                foreach ($values as $key => $default) {
                    $source = $aliases[$key] ?? $key;
                    $value = $settings->get($source);
                    if ($value !== null && $value !== '') {
                        $values[$key] = $value;
                    }
                }

                $values['logo_url'] = $settings->get('company_logo')
                    ? asset(ltrim((string) $settings->get('company_logo'), '/'))
                    : null;

                return $values;
            });
        } catch (Throwable) {
            return $this->defaults();
        }
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public function defaults(): array
    {
        return [
            'company_name' => config('app.name', 'Generic Business'),
            'tagline' => 'Business Management',
            'company_logo' => null,
            'address' => '',
            'phone_numbers' => '',
            'email' => '',
            'currency_symbol' => '',
            'currency_code' => 'USD',
            'invoice_number_prefix' => 'INV',
            'invoice_number_format' => '{PREFIX}-{YYYY}-{NUMBER}',
            'default_units' => 'pcs',
            'footer_text' => 'Thank you',
            'customer_wording' => 'Customer',
            'logo_url' => null,
            'timezone' => config('app.timezone', 'UTC'),
        ];
    }
}
