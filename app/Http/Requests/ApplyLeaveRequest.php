<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ApplyLeaveRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        return $user !== null
            && $user->hasRole('employee')
            && $user->employee()->exists();
    }

    public function rules(): array
    {
        return [
            'from_date' => ['required', 'date', 'after_or_equal:today'],
            'to_date' => ['required', 'date', 'after_or_equal:today', 'after_or_equal:from_date'],
            'type' => ['required', 'in:paid,unpaid'],
            'reason' => ['required', 'string', 'min:5', 'max:200'],
        ];
    }
}
