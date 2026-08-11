<?php

namespace App\Services;

use App\Models\Invoice;

class InvoiceService
{
    public function create(array $data): Invoice
    {
        $data['gross_amount'] = $this->gross($data['net_amount'], $data['vat_amount']);

        return Invoice::create($data);
    }

    public function update(Invoice $invoice, array $data): Invoice
    {
        $data['gross_amount'] = $this->gross($data['net_amount'], $data['vat_amount']);
        $invoice->update($data);

        return $invoice->refresh();
    }

    public function gross(string|float|int $net, string|float|int $vat): string
    {
        return bcadd((string) $net, (string) $vat, 2);
    }
}
