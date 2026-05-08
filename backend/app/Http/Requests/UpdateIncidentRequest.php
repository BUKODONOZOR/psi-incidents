<?php

namespace App\Http\Requests;

use App\Models\Incident;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateIncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermissionTo('incidents.update', 'web') ?? false;
    }

    public function rules(): array
    {
        return [
            'title'       => 'sometimes|required|string|max:200',
            'description' => 'sometimes|required|string|max:5000',
            'priority'    => ['sometimes', 'required', Rule::in(Incident::PRIORITIES)],
            'status'      => ['sometimes', 'required', Rule::in(Incident::STATUSES)],
            'assigned_to' => 'sometimes|nullable|exists:users,id',
            'due_date'    => 'sometimes|nullable|date',
        ];
    }
}
