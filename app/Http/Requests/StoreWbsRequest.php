<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWbsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $proyek = $this->route('proyek');
        $proyekId = is_object($proyek) ? $proyek->id : $proyek;

        return [
            'parent_id'    => ['nullable', 'exists:wbs_items,id'],
            'kode_wbs'     => [
                'required',
                'string',
                'max:40',
                Rule::unique('wbs_items', 'kode_wbs')->where('proyek_id', $proyekId),
            ],
            'nama'         => ['required', 'string', 'max:180'],
            'bobot_persen' => ['required', 'numeric', 'min:0', 'max:100'],
            'urutan'       => ['nullable', 'integer', 'min:0'],
        ];
    }
}
