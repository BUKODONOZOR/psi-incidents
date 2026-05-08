<?php

namespace App\Http\Requests;

use App\Models\Incident;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermissionTo('incidents.create', 'web') ?? false;
    }

    public function rules(): array
    {
        return [
            'title'       => 'required|string|max:200',
            'description' => 'required|string|max:5000',
            'priority'    => ['required', Rule::in(Incident::PRIORITIES)],
            'status'      => ['nullable', Rule::in(Incident::STATUSES)],
            'assigned_to' => 'nullable|exists:users,id',
            'due_date'    => 'nullable|date|after_or_equal:today',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required'       => 'El título es obligatorio.',
            'description.required' => 'La descripción es obligatoria.',
            'priority.required'    => 'La prioridad es obligatoria.',
            'priority.in'          => 'La prioridad seleccionada no es válida.',
            'status.in'            => 'El estado seleccionado no es válido.',
            'assigned_to.exists'   => 'El usuario asignado no existe.',
            'due_date.after_or_equal' => 'La fecha de vencimiento no puede ser anterior a hoy.',
        ];
    }
}
