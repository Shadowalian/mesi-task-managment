<?php

namespace App\Http\Controllers\Api\V1\Sales;

use App\Actions\Orders\TransitionOrderStatus;
use App\Enums\OrderStatus;
use App\Enums\QuotationStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\QuotationResource;
use App\Models\Order;
use App\Models\Quotation;
use App\Services\Audit\ActivityLogger;
use App\StateMachines\QuotationStateMachine;
use App\Support\BranchContext;
use App\Support\SequenceGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QuotationController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Quotation::class);

        $quotations = Quotation::query()
            ->with(['customer', 'order', 'preparedBy'])
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->integer('branch_id')))
            ->when($request->filled('order_id'), fn ($q) => $q->where('order_id', $request->integer('order_id')))
            ->when($request->filled('customer_id'), fn ($q) => $q->where('customer_id', $request->integer('customer_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->orderByDesc('created_at')
            ->paginate($request->integer('per_page', 20));

        return QuotationResource::collection($quotations);
    }

    public function store(Request $request, BranchContext $branchContext, SequenceGenerator $sequenceGenerator)
    {
        $this->authorize('create', Quotation::class);

        $data = $request->validate([
            'order_id' => ['nullable', 'exists:orders,id'],
            'branch_id' => ['sometimes', 'exists:branches,id'],
            'customer_id' => ['required', 'exists:customers,id'],
            'valid_until' => ['nullable', 'date'],
            'terms' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.description' => ['nullable', 'string'],
            'items.*.qty' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit' => ['required', 'string', 'max:50'],
            'items.*.width' => ['nullable', 'numeric'],
            'items.*.height' => ['nullable', 'numeric'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.discount' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_rate' => ['nullable', 'numeric', 'min:0'],
            'items.*.specs' => ['nullable', 'array'],
            'items.*.requires_design' => ['nullable', 'boolean'],
            'items.*.stage_route' => ['nullable', 'array'],
        ]);

        $branchId = $data['branch_id'] ?? $branchContext->resolve($request->user()->branch_id);

        $quotation = DB::transaction(function () use ($data, $branchId, $request, $sequenceGenerator) {
            $prefix = $sequenceGenerator->monthlyPrefix('QT');
            $number = $sequenceGenerator->next($prefix, function () use ($prefix) {
                $latest = Quotation::query()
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

            $quotation = Quotation::query()->create([
                'number' => $number,
                'order_id' => $data['order_id'] ?? null,
                'branch_id' => $branchId,
                'customer_id' => $data['customer_id'],
                'prepared_by' => $request->user()->id,
                'status' => QuotationStatus::Draft,
                'valid_until' => $data['valid_until'] ?? null,
                'terms' => $data['terms'] ?? null,
            ]);

            $subtotal = 0;
            $tax = 0;

            foreach ($data['items'] as $position => $itemData) {
                $qty = (float) ($itemData['qty'] ?? 1);
                $unitPrice = (float) ($itemData['unit_price'] ?? 0);
                $discount = (float) ($itemData['discount'] ?? 0);
                $taxRate = (float) ($itemData['tax_rate'] ?? 0);
                $lineBase = ($qty * $unitPrice) - $discount;
                $lineTax = round($lineBase * ($taxRate / 100), 2);

                $quotation->items()->create([
                    'product_id' => $itemData['product_id'],
                    'description' => $itemData['description'] ?? null,
                    'qty' => $qty,
                    'unit' => $itemData['unit'],
                    'width' => $itemData['width'] ?? null,
                    'height' => $itemData['height'] ?? null,
                    'unit_price' => $unitPrice,
                    'discount' => $discount,
                    'tax_rate' => $taxRate,
                    'line_total' => round($lineBase + $lineTax, 2),
                    'specs' => $itemData['specs'] ?? null,
                    'requires_design' => $itemData['requires_design'] ?? false,
                    'stage_route' => $itemData['stage_route'] ?? null,
                    'position' => $itemData['position'] ?? $position,
                ]);

                $subtotal += $lineBase;
                $tax += $lineTax;
            }

            $quotation->update([
                'subtotal' => round($subtotal, 2),
                'tax' => round($tax, 2),
                'total' => round($subtotal + $tax, 2),
            ]);

            return $quotation;
        });

        return QuotationResource::make($quotation->load(['items.product', 'customer']))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Quotation $quotation)
    {
        $this->authorize('view', $quotation);

        return QuotationResource::make($quotation->load(['items.product', 'customer', 'preparedBy', 'order']));
    }

    public function update(Request $request, Quotation $quotation)
    {
        $this->authorize('update', $quotation);

        $data = $request->validate([
            'valid_until' => ['nullable', 'date'],
            'terms' => ['nullable', 'string'],
        ]);

        $quotation->update($data);

        return QuotationResource::make($quotation->load(['items.product', 'customer']));
    }

    public function destroy(Quotation $quotation)
    {
        $this->authorize('delete', $quotation);

        $quotation->delete();

        return response()->json(['message' => 'Quotation deleted.']);
    }

    public function send(Request $request, Quotation $quotation, QuotationStateMachine $stateMachine, ActivityLogger $activityLogger)
    {
        $this->authorize('update', $quotation);

        $stateMachine->assertTransition($quotation->status, QuotationStatus::Sent);

        $quotation->update([
            'status' => QuotationStatus::Sent,
            'sent_at' => now(),
        ]);

        $activityLogger->log(
            subject: $quotation,
            event: 'quotation.sent',
            description: "Quotation {$quotation->number} sent to customer.",
            causer: $request->user(),
        );

        return QuotationResource::make($quotation->fresh());
    }

    public function accept(
        Request $request,
        Quotation $quotation,
        QuotationStateMachine $stateMachine,
        ActivityLogger $activityLogger,
        TransitionOrderStatus $transitionOrderStatus,
    ) {
        $this->authorize('update', $quotation);

        $data = $request->validate(['note' => ['nullable', 'string']]);

        $stateMachine->assertTransition($quotation->status, QuotationStatus::Accepted);

        $quotation->update([
            'status' => QuotationStatus::Accepted,
            'decided_at' => now(),
            'decision_note' => $data['note'] ?? null,
        ]);

        if ($quotation->order !== null && $quotation->order->status === OrderStatus::Quotation) {
            $transitionOrderStatus->execute(
                order: $quotation->order,
                to: OrderStatus::PendingPayment,
                changedBy: $request->user(),
                reason: 'Quotation accepted.',
            );
        }

        $activityLogger->log(
            subject: $quotation,
            event: 'quotation.accepted',
            description: "Quotation {$quotation->number} accepted.",
            causer: $request->user(),
        );

        return QuotationResource::make($quotation->fresh());
    }

    public function reject(Request $request, Quotation $quotation, QuotationStateMachine $stateMachine, ActivityLogger $activityLogger)
    {
        $this->authorize('update', $quotation);

        $data = $request->validate(['note' => ['nullable', 'string']]);

        $stateMachine->assertTransition($quotation->status, QuotationStatus::Rejected);

        $quotation->update([
            'status' => QuotationStatus::Rejected,
            'decided_at' => now(),
            'decision_note' => $data['note'] ?? null,
        ]);

        $activityLogger->log(
            subject: $quotation,
            event: 'quotation.rejected',
            description: "Quotation {$quotation->number} rejected.",
            causer: $request->user(),
        );

        return QuotationResource::make($quotation->fresh());
    }

    public function convert(Request $request, Quotation $quotation, ActivityLogger $activityLogger)
    {
        $this->authorize('update', $quotation);

        if ($quotation->status !== QuotationStatus::Accepted) {
            return response()->json(['message' => 'Only accepted quotations can be converted to an order.'], 422);
        }

        $order = DB::transaction(function () use ($quotation, $request) {
            if ($quotation->order !== null) {
                $order = $quotation->order;
            } else {
                $order = Order::query()->create([
                    'number' => app(\App\Services\Orders\OrderNumberGenerator::class)->generate($quotation->branch),
                    'branch_id' => $quotation->branch_id,
                    'customer_id' => $quotation->customer_id,
                    'created_by' => $request->user()->id,
                    'status' => OrderStatus::Draft,
                    'currency' => 'USD',
                    'notes' => "Converted from quotation {$quotation->number}.",
                ]);

                $quotation->update(['order_id' => $order->id]);
            }

            foreach ($quotation->items as $qItem) {
                $order->items()->create([
                    'product_id' => $qItem->product_id,
                    'description' => $qItem->description,
                    'qty' => $qItem->qty,
                    'unit' => $qItem->unit,
                    'width' => $qItem->width,
                    'height' => $qItem->height,
                    'unit_price' => $qItem->unit_price,
                    'discount' => $qItem->discount,
                    'tax_rate' => $qItem->tax_rate,
                    'line_total' => $qItem->line_total,
                    'specs' => $qItem->specs,
                    'requires_design' => $qItem->requires_design,
                    'stage_route' => $qItem->stage_route,
                    'position' => $qItem->position,
                ]);
            }

            app(\App\Services\Orders\OrderPricingService::class)->recalculate($order);

            return $order;
        });

        $activityLogger->log(
            subject: $order,
            event: 'quotation.converted',
            properties: ['quotation_id' => $quotation->id],
            description: "Quotation {$quotation->number} converted to order {$order->number}.",
            causer: $request->user(),
        );

        return QuotationResource::make($quotation->fresh(['order']));
    }
}
