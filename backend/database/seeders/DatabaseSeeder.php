<?php

namespace Database\Seeders;

use App\Models\Invoice;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $invoices = [
            ['INV-2026-001', 'ТОВ Техно Поставка', '40123456', '12500.00', '2500.00', '15000.00', 'UAH', 'pending', '2026-08-01', '2026-08-20'],
            ['INV-2026-002', 'Cloud Office Sp. z o.o.', 'PL5250001009', '780.00', '156.00', '936.00', 'EUR', 'approved', '2026-07-22', '2026-08-05'],
            ['INV-2026-003', 'Design Systems LLC', 'US94-1234567', '2300.00', '0.00', '2300.00', 'USD', 'rejected', '2026-07-15', '2026-07-30'],
            ['INV-2026-004', 'ФОП Коваль Олена', '3123456789', '8400.00', '1680.00', '10080.00', 'UAH', 'pending', '2026-08-08', '2026-08-25'],
        ];

        $suppliers = [
            'ТОВ Альфа Логістик',
            'ФОП Мельник Ірина',
            'ПП Будкомплект',
            'ТОВ Карпатські Продукти',
            'Northwind Studio',
            'Baltic Office Sp. z o.o.',
            'ТОВ Енерго Сервіс',
            'ФОП Шевченко Максим',
            'Digital Craft LLC',
            'ТОВ Медтех Україна',
            'Praha Consulting s.r.o.',
            'ТОВ Гранд Пак',
        ];
        $currencies = ['UAH', 'UAH', 'UAH', 'EUR', 'USD', 'PLN'];
        $statuses = ['pending', 'pending', 'approved', 'rejected'];
        $money = static fn (int $cents): string => sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
        $start = CarbonImmutable::create(2026, 1, 1);

        for ($index = 5; $index <= 100; $index++) {
            $netCents = 200_000 + (($index * 137_953) % 8_000_000);
            $vatCents = $index % 7 === 0 ? 0 : intdiv($netCents * 20, 100);
            $issued = $start->addDays(($index * 2) % 220);

            $invoices[] = [
                sprintf('DEMO-2026-%03d', $index),
                $suppliers[$index % count($suppliers)].' · '.$index,
                sprintf('%08d', 41_000_000 + $index),
                $money($netCents),
                $money($vatCents),
                $money($netCents + $vatCents),
                $currencies[$index % count($currencies)],
                $statuses[$index % count($statuses)],
                $issued->toDateString(),
                $issued->addDays(14 + ($index % 30))->toDateString(),
            ];
        }

        foreach ($invoices as [$number, $supplier, $taxId, $net, $vat, $gross, $currency, $status, $issued, $due]) {
            Invoice::updateOrCreate(['number' => $number], [
                'supplier_name' => $supplier,
                'supplier_tax_id' => $taxId,
                'net_amount' => $net,
                'vat_amount' => $vat,
                'gross_amount' => $gross,
                'currency' => $currency,
                'status' => $status,
                'issue_date' => $issued,
                'due_date' => $due,
            ]);
        }
    }
}
