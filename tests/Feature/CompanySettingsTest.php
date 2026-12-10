<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\CompanySettings;
use App\Services\DocumentNumber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class CompanySettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_save_company_settings_and_logo(): void
    {
        $owner = User::factory()->create(['role' => 'Administrator / Owner', 'active' => true]);
        $this->actingAs($owner);

        $this->post('/settings/company', [
            'company_name' => 'Example Trading Co.',
            'tagline' => 'Reliable service',
            'address' => '1 Market Road',
            'phone_numbers' => '111-222',
            'email' => 'hello@example.test',
            'currency_symbol' => 'Rs',
            'currency_code' => 'PKR',
            'invoice_number_prefix' => 'INV',
            'invoice_number_format' => '{PREFIX}-{YYYY}-{NUMBER}',
            'default_units' => 'pcs, kg',
            'footer_text' => 'Thank you',
            'customer_wording' => 'Client',
            'timezone' => 'Asia/Karachi',
        ])->assertRedirect();

        app(CompanySettings::class)->forget();
        $settings = app(CompanySettings::class)->all();
        self::assertSame('Example Trading Co.', $settings['company_name']);
        self::assertSame('PKR', $settings['currency_code']);
        self::assertSame('Client', $settings['customer_wording']);

        $logo = UploadedFile::fake()->image('logo.png', 300, 100);
        $this->post('/settings/company/logo', ['logo' => $logo])->assertRedirect();

        $path = DB::table('business_settings')->where('key', 'company_logo')->value('value');
        self::assertNotNull($path);
        self::assertTrue(File::exists(public_path($path)));

        app(CompanySettings::class)->forget();
        $this->get('/?page_name=settings')
            ->assertOk()
            ->assertSee('Example Trading Co.')
            ->assertSee('Company settings');

        $this->delete('/settings/company/logo')->assertRedirect();
        self::assertNull(DB::table('business_settings')->where('key', 'company_logo')->value('value'));
    }

    public function test_non_owner_cannot_save_company_settings(): void
    {
        $manager = User::factory()->create(['role' => 'Manager', 'active' => true]);
        $this->actingAs($manager);

        $this->post('/settings/company', [
            'company_name' => 'Unauthorized',
            'currency_code' => 'USD',
            'invoice_number_prefix' => 'INV',
            'invoice_number_format' => '{PREFIX}-{YYYY}-{NUMBER}',
            'customer_wording' => 'Customer',
            'timezone' => 'UTC',
        ])->assertForbidden();
    }

    public function test_invoice_number_format_is_applied_by_document_number_service(): void
    {
        $owner = User::factory()->create(['role' => 'Administrator / Owner', 'active' => true]);
        $this->actingAs($owner);

        DB::table('business_settings')->updateOrInsert(
            ['key' => 'invoice_number_prefix'],
            ['value' => 'SO', 'created_at' => now(), 'updated_at' => now()]
        );
        DB::table('business_settings')->updateOrInsert(
            ['key' => 'invoice_number_format'],
            ['value' => '{PREFIX}/{YY}/{NUMBER}', 'created_at' => now(), 'updated_at' => now()]
        );
        app(CompanySettings::class)->forget();

        $number = app(DocumentNumber::class)->next('order', 'ORD');
        self::assertMatchesRegularExpression('/^SO\/\\d{2}\\/000001$/', $number);
    }
}
