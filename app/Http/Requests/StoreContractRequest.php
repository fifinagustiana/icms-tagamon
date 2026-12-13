<?php

namespace App\Http\Requests;

use App\Domain\Project\Models\ProjectContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContractRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $contract = $this->route('contract');
        $contractId = $contract instanceof ProjectContract ? $contract->id : $contract;

        return [
            'no_kontrak'      => ['nullable', 'string', 'max:80', Rule::unique('project_contracts', 'no_kontrak')->ignore($contractId)],
            'judul'           => ['required', 'string', 'max:200'],
            'pihak_klien'     => ['required', 'string', 'max:150'],
            'nilai_kontrak'   => ['required', 'numeric', 'min:0'],
            'tanggal_kontrak' => ['required', 'date'],
            'tanggal_mulai'   => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
        ];
    }
}
