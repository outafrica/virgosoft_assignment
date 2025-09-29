<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AllTransactionsRequest extends FormRequest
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
     */
    public function rules(): array
    {
        return [
            'per_page' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
            'order_by' => 'nullable|string|in:id,amount,status,created_at,updated_at',
            'order_direction' => 'nullable|string|in:asc,desc',
            'search_text' => 'nullable|string|max:255',
        ];
    }
}