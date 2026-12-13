<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBoqRequest extends FormRequest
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
            'wbs_item_id'    => ['required', 'exists:wbs_items,id'],
            'material_id'    => ['nullable', 'exists:materials,id'],
            'kode_item'      => [
                'required',
                'string',
                'max:60',
                Rule::unique('boq_items', 'kode_item')->where('proyek_id', $proyekId),
            ],
            'uraian'         => ['required', 'string', 'max:220'],
            'satuan'         => ['required', 'string', 'max:30'],
            'volume_kontrak' => ['required', 'numeric', 'gt:0'],
            'harga_satuan'   => ['required', 'numeric', 'min:0'],
        ];
    }
}
