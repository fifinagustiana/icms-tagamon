<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'wbs_item_id'         => ['nullable', 'exists:wbs_items,id'],
            'nama'                => ['required', 'string', 'max:180'],
            'planned_start'       => ['required', 'date'],
            'planned_end'         => ['required', 'date', 'after_or_equal:planned_start'],
            'bobot_rencana'       => ['required', 'numeric', 'min:0', 'max:100'],
            'predecessor_task_id' => ['nullable', 'exists:project_tasks,id'],
            'dependency_type'     => ['nullable', 'in:FS,SS,FF'],
        ];
    }
}
