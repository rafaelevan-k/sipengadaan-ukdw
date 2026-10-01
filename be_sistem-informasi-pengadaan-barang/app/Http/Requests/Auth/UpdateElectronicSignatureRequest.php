<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class UpdateElectronicSignatureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof User;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'signature' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'signature.required' => 'Tanda tangan elektronik wajib disiapkan.',
            'signature.image' => 'Tanda tangan harus berupa gambar.',
            'signature.mimes' => 'Gunakan gambar berformat JPG, JPEG, PNG, atau WEBP.',
            'signature.max' => 'Ukuran gambar tanda tangan maksimal 2 MB.',
        ];
    }
}
