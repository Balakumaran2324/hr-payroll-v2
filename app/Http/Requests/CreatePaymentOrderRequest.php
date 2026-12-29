<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreatePaymentOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAccounts() ?? false;
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:1', 'max:500000', 'decimal:0,2'],
            'note' => ['required', 'string', 'min:2', 'max:100'],
        ];
    }
}
