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
        $this->merge([
            'order_code' => is_string($this->input('order_code'))
                ? strtoupper(trim($this->input('order_code')))
                : $this->input('order_code'),
            'buyer_email' => is_string($this->input('buyer_email'))
                ? strtolower(trim($this->input('buyer_email')))
                : $this->input('buyer_email'),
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
