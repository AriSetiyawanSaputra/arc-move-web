<?php

namespace App\Http\Requests\Admin;

use App\Models\Package;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdatePackageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $isLifetime = filter_var($this->input('is_lifetime', false), FILTER_VALIDATE_BOOLEAN);
        $slug = is_string($this->input('slug')) && trim($this->input('slug')) !== ''
            ? Str::slug($this->input('slug'))
            : Str::slug((string) $this->input('name', ''));

        $features = $this->parseFeatures();

        $this->merge([
            'slug' => $slug,
            'is_lifetime' => $isLifetime,
            'duration_days' => $isLifetime ? null : ($this->input('duration_days') !== '' ? $this->input('duration_days') : null),
            'badge_text' => is_string($this->input('badge_text')) ? trim($this->input('badge_text')) ?: null : null,
            'features_json' => $features,
            'is_active' => filter_var($this->input('is_active', false), FILTER_VALIDATE_BOOLEAN),
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var Package|null $package */
        $package = $this->route('package');

        return [
            'name' => ['required', 'string', 'max:100'],
            'slug' => [
                'required',
                'string',
                'max:80',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('packages', 'slug')->ignore($package?->id),
            ],
            'is_lifetime' => ['required', 'boolean'],
            'duration_days' => ['nullable', 'required_if:is_lifetime,false', 'integer', 'min:1', 'max:3650'],
            'price_idr' => ['required', 'integer', 'min:1000', 'max:100000000'],
            'badge_text' => ['nullable', 'string', 'max:50'],
            'features_json' => ['required', 'array', 'min:1'],
            'features_json.*' => ['required', 'string', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return list<string>
     */
    private function parseFeatures(): array
    {
        if (is_array($this->input('features_json'))) {
            return array_values(array_filter(
                array_map(fn ($item): string => trim((string) $item), $this->input('features_json')),
                fn (string $item): bool => $item !== '',
            ));
        }

        $text = (string) $this->input('features_text', '');
        $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];

        return array_values(array_filter(
            array_map('trim', $lines),
            fn (string $line): bool => $line !== '',
        ));
    }
}
