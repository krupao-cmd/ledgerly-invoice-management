<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesInvoiceAmounts;
use Illuminate\Foundation\Http\FormRequest;

class UpdateInvoiceRequest extends FormRequest
{
    use ValidatesInvoiceAmounts;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $issueDate = $this->route('invoice')->issue_date->format('Y-m-d');

        return [
            'net_amount' => ['required', 'numeric', 'gt:0', 'lte:'.self::MAX_AMOUNT, 'decimal:0,2'],
            'vat_amount' => ['required', 'numeric', 'min:0', 'lte:'.self::MAX_AMOUNT, 'decimal:0,2'],
            'gross_amount' => ['required', 'numeric', 'gt:0', 'lte:'.self::MAX_AMOUNT, 'decimal:0,2'],
            'due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$issueDate],
        ];
    }
}
