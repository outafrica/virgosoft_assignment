<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MakePaymentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'wallet_account_number' => 'required|integer|digits:8|exists:user_wallets,account_number',
            'amount' => 'required|numeric|min:0.01|max:50000',
        ];
    }

    /**
     * Get custom error messages for validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'wallet_account_number.required' => 'Wallet account number is required.',
            'wallet_account_number.integer' => 'Wallet account number must be a number.',
            'wallet_account_number.digits' => 'Wallet account number must be exactly 8 digits.',
            'wallet_account_number.exists' => 'Wallet account number not found.',
            'amount.required' => 'Amount is required.',
            'amount.numeric' => 'Amount must be a valid number.',
            'amount.min' => 'Amount must be at least 0.01.',
            'amount.max' => 'Amount cannot exceed 50,000.',
        ];
    }
}
