<?php

namespace App\Http\Requests\Admin;

use App\Models\AppRelease;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class StoreAppReleaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $platform = $this->input('platform');
        $externalUrl = $this->input('external_download_url');
        $sha256 = $this->input('sha256_checksum');

        $this->merge([
            'platform' => is_string($platform) && trim($platform) !== ''
                ? strtolower(trim($platform))
                : AppRelease::PLATFORM_ANDROID,
            'version_name' => is_string($this->input('version_name'))
                ? trim($this->input('version_name'))
                : $this->input('version_name'),
            'external_download_url' => is_string($externalUrl)
                ? (trim($externalUrl) ?: null)
                : $externalUrl,
            'sha256_checksum' => is_string($sha256)
                ? (strtolower(trim($sha256)) ?: null)
                : $sha256,
            'set_as_latest' => filter_var($this->input('set_as_latest', true), FILTER_VALIDATE_BOOLEAN),
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $platform = (string) $this->input('platform', AppRelease::PLATFORM_ANDROID);
        $isWindows = $platform === AppRelease::PLATFORM_WINDOWS;
        $hasExternalUrl = filled($this->input('external_download_url'));

        return [
            'platform' => ['required', 'string', Rule::in([AppRelease::PLATFORM_ANDROID, AppRelease::PLATFORM_WINDOWS])],
            'version_code' => [
                'required',
                'integer',
                'min:1',
                'max:2147483647',
                Rule::unique('app_releases', 'version_code')->where(
                    fn ($query) => $query->where('platform', $platform)
                ),
            ],
            'version_name' => ['required', 'string', 'max:30', 'regex:/^[0-9A-Za-z._-]+$/'],
            'external_download_url' => [
                $isWindows && ! $this->hasFile('apk_file') ? 'required' : 'nullable',
                'string',
                'max:500',
                'url:https',
            ],
            'apk_file' => [
                ! $isWindows || ! $hasExternalUrl ? 'required' : 'nullable',
                'file',
                'max:262144',
                function (string $attribute, mixed $value, Closure $fail) use ($isWindows): void {
                    if ($value === null) {
                        return;
                    }

                    if (! $value instanceof UploadedFile) {
                        $fail($isWindows ? 'File installer Windows wajib valid.' : 'File APK wajib diunggah.');

                        return;
                    }

                    $extension = strtolower($value->getClientOriginalExtension());

                    if ($isWindows) {
                        if (! in_array($extension, ['exe', 'msi'], true)) {
                            $fail('File installer Windows wajib berekstensi .exe atau .msi.');
                        }

                        return;
                    }

                    if ($extension !== 'apk') {
                        $fail('File yang diunggah wajib berekstensi .apk.');
                    }
                },
            ],
            'sha256_checksum' => ['nullable', 'string', 'size:64', 'regex:/^[a-f0-9]{64}$/'],
            'release_notes' => ['nullable', 'string', 'max:5000'],
            'set_as_latest' => ['required', 'boolean'],
        ];
    }
}
