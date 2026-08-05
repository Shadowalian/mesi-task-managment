<?php

namespace App\Actions\Billing;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Events\PaymentRecorded;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Services\Audit\ActivityLogger;
use App\StateMachines\InvoiceStateMachine;
use Illuminate\Support\Facades\DB;

class RecordPayment
{
    public function __construct(
        private readonly InvoiceStateMachine $invoiceStateMachine,
        private readonly ActivityLogger $activityLogger,
    ) {}

    public function execute(
        Invoice $invoice,
        float $amount,
        PaymentMethod $method,
        User $receivedBy,
        ?string $reference = null,
        ?string $notes = null,
        PaymentStatus $status = PaymentStatus::Cleared,
    ): Payment {
        return DB::transaction(function () use (
            $invoice,
            $amount,
            $method,
            $receivedBy,
            $reference,
            $notes,
            $status,
        ): Payment {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->getKey());

            $payment = Payment::query()->create([
                'invoice_id' => $invoice->getKey(),
                'branch_id' => $invoice->branch_id,
                'method' => $method,
                'status' => $status,
                'amount' => $amount,
                'reference' => $reference,
                'received_by' => $receivedBy->getKey(),
                'received_at' => now(),
                'notes' => $notes,
            ]);

            $invoice->paid_amount = (float) $invoice->paid_amount + $amount;
            $invoice->balance = max(0, (float) $invoice->total - (float) $invoice->paid_amount);

            $newStatus = match (true) {
                $invoice->balance <= 0 => InvoiceStatus::Paid,
                $invoice->paid_amount > 0 => InvoiceStatus::PartiallyPaid,
                default => $invoice->status,
            };

            if ($newStatus !== $invoice->status) {
                $this->invoiceStateMachine->assertTransition($invoice->status, $newStatus);
                $invoice->status = $newStatus;
            }

            $invoice->save();

            if ($invoice->order !== null) {
                $invoice->order->increment('paid_amount', $amount);
            }

            $this->activityLogger->log(
                subject: $payment,
                event: 'payment.recorded',
                properties: [
                    'invoice_id' => $invoice->getKey(),
                    'amount' => $amount,
                    'method' => $method->value,
                ],
                description: "Payment of {$amount} recorded.",
                causer: $receivedBy,
            );

            PaymentRecorded::dispatch($payment, $receivedBy);

            return $payment->fresh();
        });
    }
}
