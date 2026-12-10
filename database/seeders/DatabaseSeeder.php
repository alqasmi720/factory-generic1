<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $coreDefaults = app(\App\Services\OrderFieldService::class)->coreDefaults();
        foreach ($coreDefaults as $field) {
            DB::table('order_core_field_settings')->updateOrInsert(
                ['key' => $field['key']],
                $field + ['created_at' => now(), 'updated_at' => now()]
            );
        }
        if (DB::table('field_definitions')->where('key', 'notes')->doesntExist()) {
            DB::table('field_definitions')->insert([
                'scope' => 'order_item', 'key' => 'notes', 'label' => 'Notes', 'type' => 'text',
                'required' => false, 'column_width' => 'full', 'sort_order' => 100,
                'show_on_form' => true, 'show_on_list' => false, 'show_on_invoice' => true,
                'show_in_statements' => false, 'show_in_reports' => false, 'show_in_export' => false,
                'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $defaultDepts = [
            ['name' => 'Operations', 'description' => 'Day-to-day operations'],
            ['name' => 'Administration', 'description' => 'Administration and management'],
            ['name' => 'Accounts', 'description' => 'Financial tracking and payroll'],
        ];
        foreach ($defaultDepts as $dept) {
            DB::table('departments')->updateOrInsert(['name' => $dept['name']], $dept + ['created_at' => now(), 'updated_at' => now()]);
        }

        $defaultSettings = [
            'attendance_method' => 'check_in_out',
            'standard_working_hours' => '9',
            'work_start_time' => '08:00',
            'work_end_time' => '17:00',
        ];
        foreach ($defaultSettings as $key => $val) {
            if (!DB::table('business_settings')->where('key', $key)->exists()) {
                DB::table('business_settings')->insert(['key' => $key, 'value' => $val, 'created_at' => now(), 'updated_at' => now()]);
            }
        }

        if (DB::table('customers')->exists() || DB::table('suppliers')->exists()) return;
        DB::table('customers')->insert([
            ['code'=>'CUS-0001','name'=>'Example Customer','business_name'=>'Example Customer Business','phone'=>'0000 0000000','address'=>'Example address','active'=>true,'created_at'=>now(),'updated_at'=>now()],
            ['code'=>'CUS-0002','name'=>'Sample Customer','business_name'=>'Sample Customer Business','phone'=>'0000 0000001','address'=>'Sample address','active'=>true,'created_at'=>now(),'updated_at'=>now()],
        ]);
        DB::table('suppliers')->insert([
            ['code'=>'SUP-0001','name'=>'Example Supplier','business_name'=>'Example Supplier Business','phone'=>'0000 0000002','address'=>'Example supplier address','active'=>true,'created_at'=>now(),'updated_at'=>now()],
        ]);
    }
}
