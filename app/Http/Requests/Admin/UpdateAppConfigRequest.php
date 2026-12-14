<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAppConfigRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'maintenance_mode' => filter_var($this->input('maintenance_mode', false), FILTER_VALIDATE_BOOLEAN),
            'announcement_text' => is_string($this->input('announcement_text'))
                ? trim($this->input('announcement_text'))
                : '',
            'support_email' => is_string($this->input('support_email'))
                ? strtolower(trim($this->input('support_email')))
                : $this->input('support_email'),
            'support_whatsapp' => is_string($this->input('support_whatsapp'))
                ? trim($this->input('support_whatsapp'))
                : $this->input('support_whatsapp'),
        ]);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'min_app_version_code' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'maintenance_mode' => ['required', 'boolean'],
            'announcement_text' => ['nullable', 'string', 'max:2000'],
            'support_email' => ['required', 'email', 'max:150'],
            'support_whatsapp' => ['required', 'string', 'min:9', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
        ];
    }
}
