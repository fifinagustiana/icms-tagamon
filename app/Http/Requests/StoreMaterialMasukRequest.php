<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMaterialMasukRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'material_id'  => ['required', 'exists:materials,id'],
            'supplier_id'  => ['required', 'exists:suppliers,id'],
            'proyek_id'    => ['nullable', 'exists:proyeks,id'],
            'warehouse_id' => ['nullable', 'exists:warehouses,id'],
            'jumlah'       => ['required', 'numeric', 'gt:0'],
            'unit_price'   => ['nullable', 'numeric', 'min:0'],
            'tanggal'      => ['required', 'date'],
            'keterangan'   => ['nullable', 'string'],
        ];
    }
}
