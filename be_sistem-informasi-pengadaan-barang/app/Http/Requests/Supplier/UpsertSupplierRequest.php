<?php

namespace App\Http\Requests\Supplier;

use App\Models\Supplier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertSupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $supplier = $this->route('supplier');
        $uniqueName = Rule::unique('supplier', 'supplier_name');

        if ($supplier instanceof Supplier) {
            $uniqueName->ignore($supplier->supplier_id, 'supplier_id');
        }

        return [
            'supplier_id' => ['prohibited'],
            'supplier_code' => ['prohibited'],
            'supplier_name' => ['required', 'string', 'max:255', $uniqueName],
            'no_telp' => ['required', 'string', 'max:30'],
            'jenis_barang' => ['required', 'string', 'max:100'],
            'alamat' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'supplier_id.prohibited' => 'ID internal supplier tidak boleh diisi atau diubah.',
            'supplier_code.prohibited' => 'ID Supplier dibuat otomatis oleh sistem.',
            'supplier_name.unique' => 'Nama supplier sudah terdaftar.',
            'no_telp.required' => 'Nomor telepon wajib diisi.',
        ];
    }
}
