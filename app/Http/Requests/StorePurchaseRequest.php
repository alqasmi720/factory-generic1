<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StorePurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, [
            'Administrator / Owner',
            'Manager',
            'Accounts Staff',
        ], true);
    }

    public function rules(): array
    {
        return [
            'supplier_id' => 'required|exists:suppliers,id',
            'purchased_at' => 'required|date',
            'description' => 'required|string|max:180',
            'total' => 'required|numeric|min:0.01|max:999999999999.99|decimal:0,2',
            'notes' => 'nullable|string|max:2000',
            'initial_payment' => 'nullable|numeric|min:0|max:999999999999.99|decimal:0,2',
            'receipt' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:10240',
        ];
    }

    public function messages(): array
    {
        return [
            'receipt.mimes' => 'The supplier receipt must be a JPG, JPEG, PNG, WEBP, or PDF file.',
            'receipt.max' => 'The supplier receipt must not exceed 10 MB.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->has('total') || $validator->errors()->has('initial_payment')) {
                return;
            }

            $total = (string) ($this->input('total') ?? '0');
            $initial = (string) ($this->input('initial_payment') ?: '0');

            if (is_numeric($total) && is_numeric($initial) && bccomp($initial, $total, 2) > 0) {
                $validator->errors()->add('initial_payment', 'Initial payment cannot exceed purchase total.');
            }
        });
    }
}
