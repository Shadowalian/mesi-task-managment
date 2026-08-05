<?php

namespace App\Http\Controllers\Api\V1\Billing;

use App\Actions\Billing\RecordPayment;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentResource;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Payment::class);

        $payments = Payment::query()
            ->with(['invoice.customer', 'receivedBy'])
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->integer('branch_id')))
            ->when($request->filled('invoice_id'), fn ($q) => $q->where('invoice_id', $request->integer('invoice_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->orderByDesc('created_at')
            ->paginate($request->integer('per_page', 20));

        return PaymentResource::collection($payments);
    }

    public function store(Request $request, RecordPayment $recordPayment)
    {
        $this->authorize('create', Payment::class);

        $data = $request->validate([
            'invoice_id' => ['required', 'exists:invoices,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', 'string', 'in:cash,card,bank_transfer,cheque,wallet'],
            'reference' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string'],
        ]);

        $invoice = Invoice::query()->findOrFail($data['invoice_id']);

        $payment = $recordPayment->execute(
            invoice: $invoice,
            amount: (float) $data['amount'],
            method: PaymentMethod::from($data['method']),
            receivedBy: $request->user(),
            reference: $data['reference'] ?? null,
            notes: $data['notes'] ?? null,
        );

        return PaymentResource::make($payment->load('receivedBy'))->response()->setStatusCode(201);
    }

    public function show(Payment $payment)
    {
        $this->authorize('view', $payment);

        return PaymentResource::make($payment->load(['invoice.customer', 'receivedBy']));
    }
}
