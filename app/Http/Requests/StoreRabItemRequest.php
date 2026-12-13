<?php

namespace App\Http\Requests;

use App\Domain\Engineering\Models\RabItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRabItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'wbs_item_id'   => ['required', 'exists:wbs_items,id'],
            'boq_item_id'   => ['nullable', 'exists:boq_items,id'],
            'cost_category' => ['required', Rule::in(array_keys(RabItem::COST_CATEGORIES))],
            'uraian'        => ['required', 'string', 'max:220'],
            'satuan'        => ['required', 'string', 'max:30'],
            'volume'        => ['required', 'numeric', 'gt:0'],
            'harga_satuan'  => ['required', 'numeric', 'min:0'],
        ];
    }
}
