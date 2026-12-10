<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\FormulaEvaluator;

class SettingsController extends Controller
{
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

    public function saveFormula(Request $request, AuditLogger $audit, FormulaEvaluator $evaluator)
    {
        abort_unless(auth()->user()->role === 'Administrator / Owner', 403);
        $v = $request->validate(['kind' => 'required|in:nali,kat', 'name' => 'required|string|max:120', 'expression' => 'required|string|max:500', 'active' => 'nullable|boolean']);
        if (!empty($v['active'])) {
            try { $evaluator->validate($v['expression']); }
            catch (\InvalidArgumentException $e) { throw \Illuminate\Validation\ValidationException::withMessages(['expression' => $e->getMessage()]); }
        }
        $before = DB::table('dimension_formulas')->where('kind', $v['kind'])->first();
        DB::table('dimension_formulas')->updateOrInsert(['kind' => $v['kind']], ['name' => $v['name'], 'expression' => $v['expression'], 'active' => !empty($v['active']), 'updated_at' => now(), 'created_at' => $before->created_at ?? now()]);
        $audit->record('formula_changed', 'dimension_formula', null, $before ? (array) $before : null, $v);
        return back()->with('success', ucfirst($v['kind']).' formula saved.');
    }





    public function prepareWorkspace(Request $request, string $page, array $data): array
    {
        if ($page === 'settings') { abort_unless($request->user()->role==='Administrator / Owner',403); $data['settings']=DB::table('business_settings')->orderBy('key')->get(); $data['dimensionFormulas']=DB::table('dimension_formulas')->get()->keyBy('kind'); $data['plans']=DB::table('installment_plans')->orderBy('name')->get(); $data['fieldDefinitions']=DB::table('field_definitions')->orderBy('scope')->orderBy('sort_order')->get(); }
        return $data;
    }
}
