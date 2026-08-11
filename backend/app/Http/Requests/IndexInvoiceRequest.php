<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'status' => ['sometimes', Rule::in(['pending', 'approved', 'rejected'])],
            'sort' => ['sometimes', Rule::in([
                'newest',
                'oldest',
                'due_soon',
                'due_late',
                'amount_desc',
                'amount_asc',
                'status_attention',
                'supplier_asc',
            ])],
        ];
    }
}
