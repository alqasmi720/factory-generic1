<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderFieldService
{
    public function coreDefaults(): array
    {
        return [
            ['key' => 'customer', 'label' => 'Customer', 'label_alt' => null, 'help_text' => null, 'section' => 'Order information', 'column_width' => 'half', 'sort_order' => 10],
            ['key' => 'ordered_at', 'label' => 'Order date', 'label_alt' => null, 'help_text' => null, 'section' => 'Order information', 'column_width' => 'half', 'sort_order' => 20],
            ['key' => 'number', 'label' => 'Order number', 'label_alt' => null, 'help_text' => null, 'section' => 'Order information', 'column_width' => 'half', 'sort_order' => 30],
            ['key' => 'description', 'label' => 'Item', 'label_alt' => null, 'help_text' => null, 'section' => 'Items', 'column_width' => 'full', 'sort_order' => 40],
            ['key' => 'quantity', 'label' => 'Quantity', 'label_alt' => null, 'help_text' => null, 'section' => 'Items', 'column_width' => 'third', 'sort_order' => 50],
            ['key' => 'unit_price', 'label' => 'Rate', 'label_alt' => null, 'help_text' => null, 'section' => 'Items', 'column_width' => 'third', 'sort_order' => 60],
            ['key' => 'line_total', 'label' => 'Line total', 'label_alt' => null, 'help_text' => null, 'section' => 'Items', 'column_width' => 'third', 'sort_order' => 70],
            ['key' => 'payments', 'label' => 'Payments', 'label_alt' => null, 'help_text' => null, 'section' => 'Payment', 'column_width' => 'full', 'sort_order' => 80],
            ['key' => 'totals', 'label' => 'Totals', 'label_alt' => null, 'help_text' => null, 'section' => 'Payment', 'column_width' => 'full', 'sort_order' => 90],
        ];
    }

    public function coreDefinitions(): array
    {
        $saved = DB::table('order_core_field_settings')->get()->keyBy('key');
        $rows = [];
        foreach ($this->coreDefaults() as $default) {
            $row = $saved->get($default['key']);
            $rows[] = (object) ($row ? (array) $row : $default);
        }
        return collect($rows)->sortBy('sort_order')->values()->all();
    }

    public function coreLabel(string $key, ?string $fallback = null): string
    {
        foreach ($this->coreDefinitions() as $field) {
            if ($field->key === $key) return $field->label;
        }
        return $fallback ?: $key;
    }

    public function definitions(string $scope): array
    {
        return DB::table('field_definitions')->where('scope', $scope)->where('is_active', true)
            ->where('show_on_form', true)->orderBy('sort_order')->orderBy('id')->get()->all();
    }

    public function rules(string $scope): array
    {
        $rules = [];
        foreach ($this->definitions($scope) as $field) {
            $path = ($scope === 'order' ? 'custom_fields.' : 'items.*.custom_fields.') . $field->key;
            $type = match ($field->type) {
                'number', 'decimal', 'currency' => 'numeric',
                'date' => 'date', 'email' => 'email', 'phone' => 'string',
                'checkbox' => 'boolean', 'multi-select' => 'array',
                default => 'string',
            };
            $fieldRules = [$field->required ? 'required' : 'nullable', $type];
            if ($field->min !== null && in_array($type, ['numeric', 'string'], true)) $fieldRules[] = 'min:'.$field->min;
            if ($field->max !== null && $type === 'numeric') $fieldRules[] = 'max:'.$field->max;
            if ($field->max_length !== null && $type === 'string') $fieldRules[] = 'max:'.$field->max_length;
            if (in_array($field->type, ['dropdown', 'radio'], true)) $fieldRules[] = Rule::in((array) json_decode($field->options ?: '[]', true));
            if ($field->type === 'multi-select') $fieldRules[] = 'array';
            $rules[$path] = $fieldRules;
        }
        return $rules;
    }

    public function values(array $input, string $scope): array
    {
        $values = [];
        foreach ($this->definitions($scope) as $field) {
            if (array_key_exists($field->key, $input)) $values[$field->key] = $input[$field->key];
        }
        return $values;
    }
}
