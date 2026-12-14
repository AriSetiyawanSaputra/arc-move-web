<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ExtendLicenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'mode' => ['required', 'in:days,lifetime'],
            'extend_days' => ['nullable', 'required_if:mode,days', 'integer', 'min:1', 'max:3650'],
        ];
    }
}
