<?php

namespace App\Http\Requests\SuperAdmin;

use Illuminate\Foundation\Http\FormRequest;

class MergeUnitsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'source_unit_ids' => ['required', 'array', 'min:1', 'max:100'],
            'source_unit_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
            'target_unit_id' => ['required', 'integer', 'min:1'],
        ];
    }
}
