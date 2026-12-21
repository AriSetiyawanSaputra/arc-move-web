<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ResetLicenseDeviceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $platform = $this->input('platform');

        $this->merge([
            'platform' => is_string($platform) && trim($platform) !== ''
                ? strtolower(trim($platform))
                : 'all',
        ]);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'platform' => ['required', 'string', 'in:android,windows,all'],
        ];
    }
}
