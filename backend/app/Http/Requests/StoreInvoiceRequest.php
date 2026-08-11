<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesInvoiceAmounts;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInvoiceRequest extends FormRequest
{
    use ValidatesInvoiceAmounts;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'number' => ['required', 'string', 'max:22', 'regex:/^[A-Z]{2,10}-\d{4}-\d{3,6}$/', 'unique:invoices,number'],
            'supplier_name' => ['required', 'string', 'max:255'],
            'supplier_tax_id' => ['required', 'string', 'regex:/^(?:\d{8}|\d{10})$/'],
            'net_amount' => ['required', 'numeric', 'gt:0', 'lte:'.self::MAX_AMOUNT, 'decimal:0,2'],
            'vat_amount' => ['required', 'numeric', 'min:0', 'lte:'.self::MAX_AMOUNT, 'decimal:0,2'],
            'gross_amount' => ['required', 'numeric', 'gt:0', 'lte:'.self::MAX_AMOUNT, 'decimal:0,2'],
            'currency' => ['required', 'string', Rule::in(['UAH', 'USD', 'EUR', 'PLN'])],
            'status' => ['required', Rule::in(['pending', 'approved', 'rejected'])],
            'issue_date' => ['required', 'date_format:Y-m-d'],
            'due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:issue_date'],
        ];
    }
}
