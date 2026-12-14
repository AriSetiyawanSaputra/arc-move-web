<?php

namespace App\Http\Requests\Admin;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class StoreAppReleaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'version_name' => is_string($this->input('version_name'))
                ? trim($this->input('version_name'))
                : $this->input('version_name'),
            'set_as_latest' => filter_var($this->input('set_as_latest', true), FILTER_VALIDATE_BOOLEAN),
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'version_code' => ['required', 'integer', 'min:1', 'max:2147483647', 'unique:app_releases,version_code'],
            'version_name' => ['required', 'string', 'max:30', 'regex:/^[0-9A-Za-z._-]+$/'],
            'apk_file' => [
                'required',
                'file',
                'max:131072',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! $value instanceof UploadedFile) {
                        $fail('File APK wajib diunggah.');

                        return;
                    }

                    if (strtolower($value->getClientOriginalExtension()) !== 'apk') {
                        $fail('File yang diunggah wajib berekstensi .apk.');
                    }
                },
            ],
            'release_notes' => ['nullable', 'string', 'max:5000'],
            'set_as_latest' => ['required', 'boolean'],
        ];
    }
}
