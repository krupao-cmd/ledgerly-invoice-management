<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexInvoiceRequest;
use App\Http\Requests\StoreInvoiceRequest;
use App\Http\Requests\UpdateInvoiceRequest;
use App\Models\Invoice;
use App\Services\InvoiceService;
use Illuminate\Http\JsonResponse;

class InvoiceController extends Controller
{
    public function __construct(private readonly InvoiceService $invoices) {}

    public function index(IndexInvoiceRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $query = Invoice::query()
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status));

        $sort = $filters['sort'] ?? 'newest';

        if ($sort === 'status_attention') {
            $query->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'rejected' THEN 1 ELSE 2 END")
                ->orderByDesc('created_at');
        } else {
            [$column, $direction] = match ($sort) {
                'oldest' => ['created_at', 'asc'],
                'due_soon' => ['due_date', 'asc'],
                'due_late' => ['due_date', 'desc'],
                'amount_desc' => ['gross_amount', 'desc'],
                'amount_asc' => ['gross_amount', 'asc'],
                'supplier_asc' => ['supplier_name', 'asc'],
                default => ['created_at', 'desc'],
            };

            $query->orderBy($column, $direction);
        }

        $page = $query->orderByDesc('id')->paginate(10);
        $statusCounts = Invoice::query()
            ->selectRaw('status, COUNT(*) AS aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return response()->json([
            ...$page->toArray(),
            'status_counts' => [
                'pending' => (int) ($statusCounts['pending'] ?? 0),
                'approved' => (int) ($statusCounts['approved'] ?? 0),
                'rejected' => (int) ($statusCounts['rejected'] ?? 0),
            ],
            'currencies' => Invoice::query()
                ->distinct()
                ->orderBy('currency')
                ->pluck('currency'),
        ]);
    }

    public function show(Invoice $invoice): JsonResponse
    {
        return response()->json(['data' => $invoice]);
    }

    public function store(StoreInvoiceRequest $request): JsonResponse
    {
        $invoice = $this->invoices->create($request->validated());

        return response()->json(['data' => $invoice], 201);
    }

    public function update(UpdateInvoiceRequest $request, Invoice $invoice): JsonResponse
    {
        if ($invoice->status !== 'pending') {
            return response()->json([
                'message' => 'Only pending invoices can be updated.',
            ], 409);
        }

        return response()->json([
            'data' => $this->invoices->update($invoice, $request->validated()),
        ]);
    }
}
