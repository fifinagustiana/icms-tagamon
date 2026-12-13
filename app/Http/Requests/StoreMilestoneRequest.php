<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMilestoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'judul'          => ['required', 'string', 'max:180'],
            'target_tanggal' => ['required', 'date'],
            'bobot_persen'   => ['required', 'numeric', 'min:0', 'max:100'],
            'status'         => ['required', 'in:pending,in_progress,achieved,delayed'],
            'tanggal_capai'  => ['nullable', 'date'],
            'keterangan'     => ['nullable', 'string'],
        ];
    }
}
