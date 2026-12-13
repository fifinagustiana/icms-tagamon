<?php

namespace App\Http\Requests;

use App\Models\Proyek;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProyekRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'kode_proyek'        => ['nullable', 'string', 'max:50', 'unique:proyeks,kode_proyek'],
            'nama'               => ['required', 'string', 'max:150'],
            'lokasi'             => ['nullable', 'string', 'max:255'],
            'klien'              => ['nullable', 'string', 'max:150'],
            'jenis_pekerjaan'    => ['nullable', Rule::in(array_keys(Proyek::JENIS_PEKERJAAN))],
            'nilai_kontrak'      => ['nullable', 'numeric', 'min:0'],
            'retensi_persen'     => ['nullable', 'numeric', 'min:0', 'max:100'],
            'project_manager_id' => ['nullable', 'exists:users,id'],
            'tanggal_mulai'      => ['nullable', 'date'],
            'tanggal_selesai'    => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'status'             => ['required', 'in:aktif,selesai,ditunda'],
            'deskripsi'          => ['nullable', 'string'],
        ];
    }
}
