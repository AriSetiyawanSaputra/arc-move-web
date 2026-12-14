<?php

namespace App\Http\Requests\Storefront;

use Illuminate\Foundation\Http\FormRequest;

class LookupOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $orderCode = $this->input('order_code');
        if (is_string($orderCode)) {
            $orderCode = preg_replace('/[\p{Z}\p{Cf}\s]+/u', '', $orderCode) ?? $orderCode;
            $orderCode = ltrim($orderCode, '#');
            $orderCode = strtoupper($orderCode);
        }

        $buyerEmail = $this->input('buyer_email');
        if (is_string($buyerEmail)) {
            $buyerEmail = preg_replace('/[\p{Cf}]+/u', '', $buyerEmail) ?? $buyerEmail;
            $buyerEmail = preg_replace('/^[\p{Z}\s]+|[\p{Z}\s]+$/u', '', $buyerEmail) ?? trim($buyerEmail);
            $buyerEmail = strtolower($buyerEmail);
        }

        $this->merge([
            'order_code' => $orderCode,
            'buyer_email' => $buyerEmail,
        ]);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'order_code' => ['required', 'string', 'max:32'],
            'buyer_email' => ['required', 'email', 'max:150'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'order_code.required' => 'Nomor pesanan wajib diisi.',
            'buyer_email.required' => 'Email pembeli wajib diisi.',
            'buyer_email.email' => 'Format email tidak valid.',
        ];
    }
}
