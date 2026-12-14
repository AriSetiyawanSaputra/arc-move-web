<?php

namespace App\Http\Requests\Storefront;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $whatsapp = is_string($this->input('buyer_whatsapp'))
            ? trim($this->input('buyer_whatsapp'))
            : $this->input('buyer_whatsapp');

        $this->merge([
            'buyer_name' => is_string($this->input('buyer_name'))
                ? trim($this->input('buyer_name')) ?: null
                : $this->input('buyer_name'),
            'buyer_email' => is_string($this->input('buyer_email'))
                ? strtolower(trim($this->input('buyer_email')))
                : $this->input('buyer_email'),
            'buyer_whatsapp' => $whatsapp,
        ]);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'package_id' => ['required', 'integer', 'exists:packages,id'],
            'buyer_name' => ['nullable', 'string', 'max:100'],
            'buyer_email' => ['required', 'email', 'max:150'],
            'buyer_whatsapp' => ['required', 'string', 'min:9', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'agreed_terms' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'buyer_email.required' => 'Email aktif wajib diisi untuk pengiriman License Key.',
            'buyer_email.email' => 'Format email tidak valid.',
            'buyer_whatsapp.required' => 'Nomor WhatsApp aktif wajib diisi.',
            'buyer_whatsapp.regex' => 'Format nomor WhatsApp tidak valid.',
            'agreed_terms.accepted' => 'Anda harus menyetujui Syarat & Ketentuan serta Kebijakan Refund.',
        ];
    }
}
