<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class MidtransWebhookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['status_code', 'gross_amount'] as $field) {
            $value = $this->input($field);
            if (is_int($value) || is_float($value)) {
                $normalized[$field] = (string) $value;
            }
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'order_id' => ['required', 'string', 'max:64'],
            'status_code' => ['required', 'string', 'max:16'],
            'gross_amount' => ['required', 'string', 'max:32'],
            'signature_key' => ['required', 'string', 'max:256'],
            'transaction_status' => ['required', 'string', 'max:50'],
            'fraud_status' => ['nullable', 'string', 'max:50'],
            'payment_type' => ['nullable', 'string', 'max:50'],
            'transaction_id' => ['nullable', 'string', 'max:100'],
        ];
    }
}
