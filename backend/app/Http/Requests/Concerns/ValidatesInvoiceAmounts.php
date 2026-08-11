<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Validation\Validator;

trait ValidatesInvoiceAmounts
{
    public const MAX_AMOUNT = '999999999.99';

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $net = $this->input('net_amount');
            $vat = $this->input('vat_amount');
            $gross = $this->input('gross_amount');

            if (! is_numeric($net) || ! is_numeric($vat) || ! is_numeric($gross)) {
                return;
            }

            if (bccomp((string) $gross, bcadd((string) $net, (string) $vat, 2), 2) !== 0) {
                $validator->errors()->add(
                    'gross_amount',
                    'The gross amount must equal net amount plus VAT amount.'
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'number.regex' => 'Номер має формат INV-2026-005: латинський префікс, рік і порядковий номер.',
            'supplier_tax_id.regex' => 'Податковий номер має містити рівно 8 або 10 цифр.',
            'currency.in' => 'Доступні валюти: UAH, USD, EUR або PLN.',
            'net_amount.lte' => 'Сума без ПДВ не може перевищувати 999 999 999,99.',
            'vat_amount.lte' => 'Сума ПДВ не може перевищувати 999 999 999,99.',
            'gross_amount.lte' => 'Загальна сума не може перевищувати 999 999 999,99.',
        ];
    }
}
