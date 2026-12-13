<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAddendumRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'no_addendum'      => ['nullable', 'string', 'max:80', 'unique:contract_addendums,no_addendum'],
            'judul'            => ['required', 'string', 'max:200'],
            'perubahan_nilai'  => ['required', 'numeric'],
            'perubahan_hari'   => ['required', 'integer'],
            'tanggal_addendum' => ['required', 'date'],
            'alasan'           => ['nullable', 'string'],
        ];
    }
}
