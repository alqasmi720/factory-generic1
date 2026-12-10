<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class FieldDefinitionController extends Controller
{
    public function save(Request $request)
    {
        abort_unless($request->user()->role === 'Administrator / Owner', 403);
        $v = $request->validate([
            'scope' => 'required|in:order,order_item',
            'key' => ['required', 'alpha_dash', 'max:80', Rule::unique('field_definitions', 'key')],
            'label' => 'required|string|max:120', 'label_alt' => 'nullable|string|max:120',
            'help_text' => 'nullable|string|max:1000', 'placeholder' => 'nullable|string|max:160',
            'type' => 'required|in:text,textarea,number,decimal,currency,dropdown,multi-select,radio,checkbox,date,email,phone',
            'options' => 'nullable|string|max:4000', 'unit' => 'nullable|string|max:24',
            'default_value' => 'nullable|string|max:1000', 'required' => 'nullable|boolean',
            'min' => 'nullable|numeric', 'max' => 'nullable|numeric', 'max_length' => 'nullable|integer|min:1|max:10000',
            'section' => 'nullable|string|max:80', 'column_width' => 'required|in:full,half,third',
            'sort_order' => 'required|integer|min:0|max:10000',
        ]);
        $v['options'] = !empty($v['options']) ? json_encode(array_values(array_filter(array_map('trim', preg_split('/\R/', $v['options']))))) : null;
        foreach (['required', 'show_on_list', 'show_on_invoice', 'show_in_statements', 'show_in_reports', 'show_in_export'] as $flag) $v[$flag] = $request->boolean($flag);
        $v['show_on_form'] = true;
        $v['is_active'] = true;
        $v['created_at'] = now();
        $v['updated_at'] = now();
        DB::table('field_definitions')->insert($v);
        return back()->with('success', 'Order form field added.');
    }

    public function toggle(int $id)
    {
        abort_unless(auth()->user()->role === 'Administrator / Owner', 403);
        $field = DB::table('field_definitions')->find($id) ?? abort(404);
        DB::table('field_definitions')->where('id', $id)->update(['is_active' => !$field->is_active, 'updated_at' => now()]);
        return back()->with('success', $field->is_active ? 'Field hidden.' : 'Field shown.');
    }

    public function move(int $id, string $direction)
    {
        abort_unless(auth()->user()->role === 'Administrator / Owner', 403);
        abort_unless(in_array($direction, ['up', 'down'], true), 404);
        $field = DB::table('field_definitions')->find($id) ?? abort(404);
        $query = DB::table('field_definitions')->where('scope', $field->scope);
        $neighbor = $direction === 'up'
            ? (clone $query)->where('sort_order', '<', $field->sort_order)->orderByDesc('sort_order')->first()
            : (clone $query)->where('sort_order', '>', $field->sort_order)->orderBy('sort_order')->first();
        if ($neighbor) DB::transaction(function () use ($field, $neighbor) {
            DB::table('field_definitions')->where('id', $field->id)->update(['sort_order' => $neighbor->sort_order, 'updated_at' => now()]);
            DB::table('field_definitions')->where('id', $neighbor->id)->update(['sort_order' => $field->sort_order, 'updated_at' => now()]);
        });
        return back();
    }
}
