<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $employee = $this->route('employee');

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($employee?->user_id),
            ],
            'password' => [$employee ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('employees', 'code')->ignore($employee?->id),
            ],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'company_id' => ['nullable', 'integer', 'exists:companies,id'],
            'designation' => ['required', 'string', 'max:100'],
            'joining_date' => ['required', 'date'],
            'basic' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'hra' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'allowance' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'tds' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'professional_tax' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'active' => ['required', 'boolean'],
        ];
    }
}
