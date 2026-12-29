<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class GeneratePayrollRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        return $user !== null && ($user->isAccounts() || $user->isHr());
    }

    public function rules(): array
    {
        return [
            'month' => ['required', 'date_format:Y-m'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $month = $this->input('month');
                if (!$validator->errors()->has('month') && $month > now()->format('Y-m')) {
                    $validator->errors()->add('month', 'Payroll can only be generated for the current or a past month.');
                }
            },
        ];
    }
}
