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
            ['name' => 'Production', 'description' => 'Manufacturing and assembly line operations'],
            ['name' => 'Packaging', 'description' => 'Box folding, bundling, and packaging'],
            ['name' => 'Warehouse', 'description' => 'Raw material storage and finished goods logistics'],
            ['name' => 'Maintenance', 'description' => 'Machinery upkeep and technical repairs'],
            ['name' => 'Administration', 'description' => 'Plant management and operations oversight'],
            ['name' => 'Accounts', 'description' => 'Financial tracking, billing, and payroll'],
            ['name' => 'Security', 'description' => 'Facility protection and gate control'],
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

        $defaultProductTypes = [
            'Shopping Bag',
            'Paper Bag',
            'Box',
            'Carton Box',
            'Envelope',
            'Printed Sheet',
            'Packaging',
            'Other',
        ];
        foreach ($defaultProductTypes as $typeName) {
            DB::table('product_types')->updateOrInsert(
                ['name' => $typeName],
                ['active' => true, 'created_at' => now(), 'updated_at' => now()]
            );
        }

        if (DB::table('customers')->exists() || DB::table('suppliers')->exists()) return;
        DB::table('customers')->insert([
            ['code'=>'CUS-0001','name'=>'Northstar Packaging','business_name'=>'Northstar Foods','phone'=>'0300 1234567','address'=>'Lahore','active'=>true,'created_at'=>now(),'updated_at'=>now()],
            ['code'=>'CUS-0002','name'=>'Crescent Traders','business_name'=>'Crescent Retail','phone'=>'0301 9876543','address'=>'Gujranwala','active'=>true,'created_at'=>now(),'updated_at'=>now()],
        ]);
        DB::table('suppliers')->insert([
            ['code'=>'SUP-0001','name'=>'Pak Paper Mills','business_name'=>'Pak Paper Mills','phone'=>'042 5550123','address'=>'Sheikhupura','active'=>true,'created_at'=>now(),'updated_at'=>now()],
        ]);
    }
}
