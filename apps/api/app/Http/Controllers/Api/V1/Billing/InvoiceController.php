<?php

namespace App\Http\Controllers\Api\V1\Billing;

use App\Enums\InvoiceStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use App\Models\Order;
use App\Services\Audit\ActivityLogger;
use App\StateMachines\InvoiceStateMachine;
use App\Support\SequenceGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Invoice::class);

        $invoices = Invoice::query()
            ->with(['customer', 'order', 'issuedBy'])
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->integer('branch_id')))
            ->when($request->filled('order_id'), fn ($q) => $q->where('order_id', $request->integer('order_id')))
            ->when($request->filled('customer_id'), fn ($q) => $q->where('customer_id', $request->integer('customer_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->orderByDesc('created_at')
            ->paginate($request->integer('per_page', 20));

        return InvoiceResource::collection($invoices);
    }

    public function store(Request $request, SequenceGenerator $sequenceGenerator)
    {
        $this->authorize('create', Invoice::class);

        $data = $request->validate([
            'order_id' => ['required', 'exists:orders,id'],
            'due_at' => ['nullable', 'date'],
        ]);

        $order = Order::query()->with('items')->findOrFail($data['order_id']);

        $invoice = DB::transaction(function () use ($order, $data, $request, $sequenceGenerator) {
            $prefix = $sequenceGenerator->monthlyPrefix('INV');
            $number = $sequenceGenerator->next($prefix, function () use ($prefix) {
                $latest = Invoice::query()
                    // Numbers are globally unique: ignore branch scope and soft deletes.
                    ->withoutGlobalScopes()
                    ->whereLike('number', $prefix.'-%')
                    ->lockForUpdate()
                    ->orderByDesc('number')
                    ->value('number');

                if ($latest === null) {
                    return 0;
                }

                $parts = explode('-', $latest);

                return (int) end($parts);
            });

            $invoice = Invoice::query()->create([
                'number' => $number,
                'order_id' => $order->id,
                'branch_id' => $order->branch_id,
                'customer_id' => $order->customer_id,
                'issued_by' => $request->user()->id,
                'status' => InvoiceStatus::Draft,
                'subtotal' => $order->subtotal,
                'discount' => $order->discount,
                'tax' => $order->tax,
                'total' => $order->total,
                'balance' => $order->total,
                'due_at' => $data['due_at'] ?? null,
            ]);

            foreach ($order->items as $item) {
                $invoice->lines()->create([
                    'order_item_id' => $item->id,
                    'description' => $item->description ?? $item->product?->name ?? 'Item',
                    'qty' => $item->qty,
                    'unit_price' => $item->unit_price,
                    'tax_rate' => $item->tax_rate,
                    'line_total' => $item->line_total,
                ]);
            }

            return $invoice;
        });

        return InvoiceResource::make($invoice->load(['lines', 'customer']))->response()->setStatusCode(201);
    }

    public function show(Invoice $invoice)
    {
        $this->authorize('view', $invoice);

        return InvoiceResource::make($invoice->load(['lines', 'payments', 'customer', 'issuedBy', 'order']));
    }

    public function issue(Request $request, Invoice $invoice, InvoiceStateMachine $stateMachine, ActivityLogger $activityLogger)
    {
        $this->authorize('update', $invoice);

        $stateMachine->assertTransition($invoice->status, InvoiceStatus::Issued);

        $invoice->update([
            'status' => InvoiceStatus::Issued,
            'issued_at' => now(),
        ]);

        $activityLogger->log(
            subject: $invoice,
            event: 'invoice.issued',
            description: "Invoice {$invoice->number} issued.",
            causer: $request->user(),
        );

        return InvoiceResource::make($invoice->fresh());
    }

    public function void(Request $request, Invoice $invoice, InvoiceStateMachine $stateMachine, ActivityLogger $activityLogger)
    {
        $this->authorize('update', $invoice);

        $data = $request->validate(['reason' => ['required', 'string']]);

        $stateMachine->assertTransition($invoice->status, InvoiceStatus::Void);

        $invoice->update([
            'status' => InvoiceStatus::Void,
            'void_reason' => $data['reason'],
        ]);

        $activityLogger->log(
            subject: $invoice,
            event: 'invoice.voided',
            properties: ['reason' => $data['reason']],
            description: "Invoice {$invoice->number} voided.",
            causer: $request->user(),
        );

        return InvoiceResource::make($invoice->fresh());
    }

    public function pdf(Invoice $invoice)
    {
        $this->authorize('view', $invoice);

        $invoice->load(['customer', 'branch', 'lines', 'order']);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('invoices.pdf', ['invoice' => $invoice]);

        return $pdf->download($invoice->number.'.pdf');
    }
}
