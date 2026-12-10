<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\OrderFieldService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use App\Services\CompanySettings;

class SettingsController extends Controller
{
    public function saveCompany(Request $request, AuditLogger $audit, CompanySettings $company)
    {
        abort_unless(auth()->user()->role === 'Administrator / Owner', 403);
        $v = $request->validate([
            'company_name' => 'required|string|max:160',
            'tagline' => 'nullable|string|max:160',
            'address' => 'nullable|string|max:2000',
            'phone_numbers' => 'nullable|string|max:300',
            'email' => 'nullable|email|max:160',
            'currency_symbol' => 'nullable|string|max:12',
            'currency_code' => 'required|string|max:12',
            'invoice_number_prefix' => 'required|string|max:20',
            'invoice_number_format' => 'required|string|max:80',
            'default_units' => 'nullable|string|max:200',
            'footer_text' => 'nullable|string|max:1000',
            'customer_wording' => 'required|string|max:40',
            'timezone' => 'required|timezone',
        ]);

        $keys = [
            'company_name' => $v['company_name'],
            'factory_name' => $v['company_name'],
            'tagline' => $v['tagline'] ?? '',
            'factory_address' => $v['address'] ?? '',
            'address' => $v['address'] ?? '',
            'factory_phone' => $v['phone_numbers'] ?? '',
            'phone_numbers' => $v['phone_numbers'] ?? '',
            'email' => $v['email'] ?? '',
            'currency_symbol' => $v['currency_symbol'] ?? '',
            'currency' => $v['currency_code'],
            'currency_code' => $v['currency_code'],
            'invoice_number_prefix' => $v['invoice_number_prefix'],
            'invoice_number_format' => $v['invoice_number_format'],
            'default_units' => $v['default_units'] ?? '',
            'footer_text' => $v['footer_text'] ?? '',
            'customer_wording' => $v['customer_wording'],
            'timezone' => $v['timezone'],
        ];

        DB::transaction(function () use ($keys) {
            foreach ($keys as $key => $value) {
                DB::table('business_settings')->updateOrInsert(
                    ['key' => $key],
                    ['value' => $value, 'created_at' => now(), 'updated_at' => now()]
                );
            }
        });

        $company->forget();
        $audit->record('setting_changed', 'company_settings', null, null, $keys);
        return back()->with('success', 'Company settings saved.');
    }

    public function saveLogo(Request $request, CompanySettings $company)
    {
        abort_unless(auth()->user()->role === 'Administrator / Owner', 403);
        $request->validate(['logo' => 'required|file|mimes:png,jpg,jpeg,webp,svg|max:2048']);
        $old = DB::table('business_settings')->where('key', 'company_logo')->value('value');
        $file = $request->file('logo');
        $directory = public_path('company-logos');
        if (!is_dir($directory)) mkdir($directory, 0755, true);
        $filename = 'logo-' . uniqid('', true) . '.' . strtolower($file->getClientOriginalExtension());
        $file->move($directory, $filename);
        $path = 'company-logos/' . $filename;
        DB::table('business_settings')->updateOrInsert(
            ['key' => 'company_logo'],
            ['value' => $path, 'created_at' => now(), 'updated_at' => now()]
        );
        if ($old && File::exists(public_path($old))) File::delete(public_path($old));
        $company->forget();
        return back()->with('success', 'Company logo uploaded.');
    }

    public function removeLogo(CompanySettings $company)
    {
        abort_unless(auth()->user()->role === 'Administrator / Owner', 403);
        $old = DB::table('business_settings')->where('key', 'company_logo')->value('value');
        DB::table('business_settings')->where('key', 'company_logo')->delete();
        if ($old && File::exists(public_path($old))) File::delete(public_path($old));
        $company->forget();
        return back()->with('success', 'Company logo removed.');
    }
    public function saveSetting(Request $request, AuditLogger $audit)
    {
        abort_unless(auth()->user()->role==='Administrator / Owner',403);
        $v=$request->validate([
            'key'=>'required|in:factory_name,factory_address,factory_phone,currency,timezone,document_footer,attendance_method,standard_working_hours,work_start_time,work_end_time',
            'value'=>'nullable|string|max:1000'
        ]);
        if($v['key']==='timezone')$request->validate(['value'=>'required|timezone']);
        if($v['key']==='attendance_method')$request->validate(['value'=>'required|in:check_in_out,present_absent']);
        if($v['key']==='standard_working_hours')$request->validate(['value'=>'required|numeric|min:1|max:24']);
        if(in_array($v['key'],['work_start_time','work_end_time'],true))$request->validate(['value'=>'required|date_format:H:i']);
        if($v['key']==='currency')$request->validate(['value'=>'required|string|max:16']);
        $before=DB::table('business_settings')->where('key',$v['key'])->value('value');
        DB::table('business_settings')->updateOrInsert(['key'=>$v['key']],['value'=>$v['value']??'','updated_at'=>now(),'created_at'=>now()]);
        $audit->record('setting_changed','business_setting',null,['key'=>$v['key'],'value'=>$before],$v);
        return back()->with('success','Business setting saved.');
    }

    public function prepareWorkspace(Request $request, string $page, array $data): array
    {
        if ($page === 'settings') { abort_unless($request->user()->role==='Administrator / Owner',403); $data['settings']=DB::table('business_settings')->orderBy('key')->get(); $data['plans']=DB::table('installment_plans')->orderBy('name')->get(); $data['fieldDefinitions']=DB::table('field_definitions')->orderBy('scope')->orderBy('sort_order')->get(); $data['coreFieldDefinitions']=app(OrderFieldService::class)->coreDefinitions(); }
        return $data;
    }
}
