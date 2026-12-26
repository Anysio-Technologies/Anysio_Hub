<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PaymentDetailRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_platform_admin;
    }

    public function rules(): array
    {
        return [
            'company' => ['required', 'string', 'max:255'],
            'bank_name' => ['required', 'string', 'max:255'],
            'bank_account_name' => ['required', 'string', 'max:255'],
            'bank_account_no' => ['required', 'string', 'max:50', 'regex:/^[0-9][0-9 \-]*$/'],
            'qr' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_qr' => ['nullable', 'boolean'],
            // Whoever changes this decides where customers' money goes, so an open session is not enough.
            'current_password' => $this->user()->hasPassword() ? ['required', 'current_password'] : ['exclude'],
        ];
    }

    public function messages(): array
    {
        return ['bank_account_no.regex' => 'The account number can only have digits, spaces and dashes.'];
    }

    public function attributes(): array
    {
        return ['bank_account_name' => 'account name', 'bank_account_no' => 'account number', 'qr' => 'DuitNow QR'];
    }
}
