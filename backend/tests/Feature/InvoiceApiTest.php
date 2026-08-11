<?php

namespace Tests\Feature;

use App\Models\Invoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_an_invoice_and_calculates_the_stored_total(): void
    {
        $response = $this->postJson('/api/invoices', $this->payload());

        $response->assertCreated()
            ->assertJsonPath('data.gross_amount', '120.00')
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'number',
                    'supplier_name',
                    'supplier_tax_id',
                    'net_amount',
                    'vat_amount',
                    'gross_amount',
                    'currency',
                    'status',
                    'issue_date',
                    'due_date',
                    'created_at',
                    'updated_at',
                ],
            ]);

        $this->assertDatabaseHas('invoices', [
            'number' => 'INV-2026-001',
            'gross_amount' => 120,
        ]);
    }

    public function test_it_rejects_an_incorrect_total_and_invalid_due_date(): void
    {
        $response = $this->postJson('/api/invoices', $this->payload([
            'gross_amount' => '119.99',
            'due_date' => '2026-07-31',
        ]));

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['gross_amount', 'due_date']);
    }

    public function test_server_validation_rejects_invalid_invoice_fields_as_json(): void
    {
        $this->postJson('/api/invoices', $this->payload([
            'number' => 'invoice 1',
            'supplier_tax_id' => '12AB',
            'net_amount' => '0',
            'vat_amount' => '-1',
            'gross_amount' => '99',
            'currency' => 'GBP',
            'status' => 'draft',
        ]))->assertUnprocessable()
            ->assertHeader('content-type', 'application/json')
            ->assertJsonValidationErrors([
                'number',
                'supplier_tax_id',
                'net_amount',
                'vat_amount',
                'gross_amount',
                'currency',
                'status',
            ]);
    }

    public function test_server_rejects_amounts_above_the_invoice_limit(): void
    {
        $this->postJson('/api/invoices', $this->payload([
            'net_amount' => '100.00',
            'vat_amount' => '10000000000.00',
            'gross_amount' => '10000000100.00',
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors(['vat_amount', 'gross_amount']);

        $invoice = Invoice::create($this->modelPayload());

        $this->putJson("/api/invoices/{$invoice->id}", [
            'net_amount' => '10000000000.00',
            'vat_amount' => '0.00',
            'gross_amount' => '10000000000.00',
            'due_date' => '2026-08-20',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['net_amount', 'gross_amount']);
    }

    public function test_invoice_number_must_be_unique(): void
    {
        Invoice::create($this->modelPayload());

        $this->postJson('/api/invoices', $this->payload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('number');
    }

    public function test_it_accepts_a_ten_digit_tax_number_and_supported_currency(): void
    {
        $this->postJson('/api/invoices', $this->payload([
            'number' => 'PLN-2026-010',
            'supplier_tax_id' => '3123456789',
            'currency' => 'PLN',
        ]))->assertCreated()
            ->assertJsonPath('data.supplier_tax_id', '3123456789')
            ->assertJsonPath('data.currency', 'PLN');
    }

    public function test_it_paginates_ten_invoices_and_lists_latest_first(): void
    {
        $older = Invoice::create($this->modelPayload(['number' => 'INV-OLD']));
        $older->forceFill(['created_at' => now()->subDay()])->saveQuietly();

        foreach (range(1, 10) as $index) {
            $middle = Invoice::create($this->modelPayload(['number' => "INV-MIDDLE-{$index}"]));
            $middle->forceFill(['created_at' => now()->subHour()])->saveQuietly();
        }

        $newer = Invoice::create($this->modelPayload(['number' => 'INV-NEW']));

        $this->getJson('/api/invoices')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('per_page', 10)
            ->assertJsonPath('total', 12)
            ->assertJsonPath('data.0.id', $newer->id);

        $this->getJson('/api/invoices?page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('current_page', 2)
            ->assertJsonPath('data.1.id', $older->id);

        $this->getJson("/api/invoices/{$older->id}")
            ->assertOk()
            ->assertJsonPath('data.number', 'INV-OLD');
    }

    public function test_list_filters_and_sorts_on_the_server(): void
    {
        Invoice::create($this->modelPayload([
            'number' => 'INV-PENDING',
            'gross_amount' => '120.00',
        ]));
        Invoice::create($this->modelPayload([
            'number' => 'INV-APPROVED-LOW',
            'status' => 'approved',
            'net_amount' => '50.00',
            'vat_amount' => '10.00',
            'gross_amount' => '60.00',
        ]));
        $highest = Invoice::create($this->modelPayload([
            'number' => 'INV-APPROVED-HIGH',
            'status' => 'approved',
            'net_amount' => '200.00',
            'vat_amount' => '40.00',
            'gross_amount' => '240.00',
        ]));

        $this->getJson('/api/invoices?status=approved&sort=amount_desc')
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('data.0.id', $highest->id)
            ->assertJsonPath('status_counts.pending', 1)
            ->assertJsonPath('status_counts.approved', 2);

        $this->getJson('/api/invoices?sort=unknown')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sort');
    }

    public function test_missing_invoice_returns_json_not_found(): void
    {
        $this->get('/api/invoices/999999')
            ->assertNotFound()
            ->assertHeader('content-type', 'application/json');
    }

    public function test_only_pending_invoices_can_be_updated(): void
    {
        $invoice = Invoice::create($this->modelPayload(['status' => 'approved']));

        $this->putJson("/api/invoices/{$invoice->id}", [
            'net_amount' => '150.00',
            'vat_amount' => '30.00',
            'gross_amount' => '180.00',
            'due_date' => '2026-08-20',
        ])->assertConflict();
    }

    public function test_pending_invoice_update_revalidates_and_recalculates_amounts(): void
    {
        $invoice = Invoice::create($this->modelPayload());

        $this->putJson("/api/invoices/{$invoice->id}", [
            'net_amount' => '150.00',
            'vat_amount' => '30.00',
            'gross_amount' => '180.00',
            'due_date' => '2026-08-20',
        ])->assertOk()
            ->assertJsonPath('data.gross_amount', '180.00');
    }

    public function test_pending_invoice_update_rejects_invalid_amounts_and_due_date(): void
    {
        $invoice = Invoice::create($this->modelPayload());

        $this->putJson("/api/invoices/{$invoice->id}", [
            'net_amount' => '0',
            'vat_amount' => '-1',
            'gross_amount' => '-1',
            'due_date' => '2026-07-31',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors([
                'net_amount',
                'vat_amount',
                'gross_amount',
                'due_date',
            ]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge($this->modelPayload(), $overrides);
    }

    private function modelPayload(array $overrides = []): array
    {
        return array_merge([
            'number' => 'INV-2026-001',
            'supplier_name' => 'Test Supplier',
            'supplier_tax_id' => '12345678',
            'net_amount' => '100.00',
            'vat_amount' => '20.00',
            'gross_amount' => '120.00',
            'currency' => 'UAH',
            'status' => 'pending',
            'issue_date' => '2026-08-01',
            'due_date' => '2026-08-15',
        ], $overrides);
    }
}
