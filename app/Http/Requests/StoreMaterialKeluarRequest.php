<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMaterialKeluarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'material_id'  => ['required', 'exists:materials,id'],
            'proyek_id'    => ['required', 'exists:proyeks,id'],
            'warehouse_id' => ['nullable', 'exists:warehouses,id'],
            'jumlah'       => ['required', 'numeric', 'gt:0'],
            'tanggal'      => ['required', 'date'],
            'keterangan'   => ['nullable', 'string'],
        ];
    }
}
