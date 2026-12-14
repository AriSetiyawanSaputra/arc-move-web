<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UploadGuidePdfRequest extends FormRequest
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
            'guide_pdf' => ['required', 'file', 'mimes:pdf', 'max:25600'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'guide_pdf.required' => 'File PDF panduan penggunaan wajib dipilih.',
            'guide_pdf.file' => 'Unggahan panduan harus berupa file yang valid.',
            'guide_pdf.mimes' => 'File panduan harus berformat PDF (.pdf).',
            'guide_pdf.max' => 'Ukuran file PDF panduan maksimal 25 MB.',
        ];
    }
}
