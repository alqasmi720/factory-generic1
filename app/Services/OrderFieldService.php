<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderFieldService
{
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
