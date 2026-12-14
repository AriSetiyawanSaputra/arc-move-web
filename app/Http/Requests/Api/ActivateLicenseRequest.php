<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class ActivateLicenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'license_key' => is_string($this->input('license_key'))
                ? strtoupper(trim($this->input('license_key')))
                : $this->input('license_key'),
            'device_hash' => is_string($this->input('device_hash'))
                ? strtolower(trim($this->input('device_hash')))
                : $this->input('device_hash'),
            'device_model' => is_string($this->input('device_model'))
                ? trim($this->input('device_model'))
                : $this->input('device_model'),
        ]);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'license_key' => ['required', 'string', 'max:24'],
            'device_hash' => ['required', 'string', 'size:64', 'regex:/^[a-f0-9]{64}$/'],
            'device_model' => ['required', 'string', 'max:120'],
            'app_version_code' => ['required', 'integer', 'min:1'],
        ];
    }
}
