<?php

namespace App\Http\Controllers\Api\V1\Sales;

use App\Actions\Orders\CreateOrder;
use App\Actions\Orders\StartJob;
use App\Actions\Orders\TransitionOrderStatus;
use App\Enums\OrderPriority;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Order;
use App\Notifications\OrderHandedOffNotification;
use App\Services\Orders\OrderPricingService;
use App\Support\BranchContext;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Order::class);

        $orders = Order::query()
            ->with([
                'customer',
                'branch',
                'creator',
                'assignedManager',
                'assignedReceptionist',
                'designRequests.assignedDesigner',
                'productionJobs' => fn ($q) => $q->withoutGlobalScopes()->with('assignee'),
            ])
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->integer('branch_id')))
            ->when($request->filled('customer_id'), fn ($q) => $q->where('customer_id', $request->integer('customer_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when($request->filled('priority'), fn ($q) => $q->where('priority', $request->string('priority')->toString()))
            ->when($request->string('search')->toString(), fn ($q, $search) => $q->whereLike('number', "%{$search}%"))
            ->orderByDesc('created_at')
            ->paginate($request->integer('per_page', 20));

        return OrderResource::collection($orders);
    }

    public function store(Request $request, CreateOrder $createOrder, BranchContext $branchContext)
    {
        $this->authorize('create', Order::class);

        $data = $request->validate([
            'branch_id' => ['sometimes', 'exists:branches,id'],
            'customer_id' => ['required', 'exists:customers,id'],
            'assigned_receptionist_id' => ['nullable', 'exists:users,id'],
            'priority' => ['sometimes', 'string', 'in:low,normal,high,urgent'],
            'source' => ['sometimes', 'string', 'max:50'],
            'notes' => ['nullable', 'string'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'due_date' => ['nullable', 'date', 'after_or_equal:today'],
            'promised_at' => ['nullable', 'date'],
            'advance_amount' => ['nullable', 'numeric', 'min:0'],
            'quoted_total' => ['nullable', 'numeric', 'min:0'],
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

        $assignedReceptionistId = null;
        $receptionist = null;
        if (! empty($data['assigned_receptionist_id'])) {
            $receptionist = \App\Models\User::query()->findOrFail($data['assigned_receptionist_id']);
            if (! $receptionist->hasRole('branch_receptionist')) {
                return response()->json([
                    'message' => 'Follow-up person must be a branch receptionist.',
                    'errors' => ['assigned_receptionist_id' => ['Follow-up person must be a branch receptionist.']],
                ], 422);
            }
            $assignedReceptionistId = (int) $receptionist->id;
        } elseif ($request->user()->hasRole('branch_receptionist')) {
            $assignedReceptionistId = (int) $request->user()->id;
            $receptionist = $request->user();
        }

        $preferredBranchId = isset($data['branch_id'])
            ? (int) $data['branch_id']
            : $branchContext->resolve(
                $request->user()->branch_id !== null ? (int) $request->user()->branch_id : null
            );

        $branch = Branch::resolveForCreate($preferredBranchId);
        $customer = Customer::query()->findOrFail($data['customer_id']);

        $order = $createOrder->execute(
            branch: $branch,
            customer: $customer,
            creator: $request->user(),
            items: $data['items'],
            priority: isset($data['priority']) ? OrderPriority::from($data['priority']) : OrderPriority::Normal,
            source: $data['source'] ?? 'walk_in',
            notes: $data['notes'] ?? null,
            currency: $data['currency'] ?? 'ETB',
            dueDate: $data['due_date'] ?? null,
            promisedAt: $data['promised_at'] ?? null,
            assignedReceptionistId: $assignedReceptionistId,
            advanceAmount: (float) ($data['advance_amount'] ?? 0),
            quotedTotal: array_key_exists('quoted_total', $data) ? (float) $data['quoted_total'] : null,
        );

        if ($assignedReceptionistId !== null) {
            try {
                $receptionist?->notify(new OrderHandedOffNotification($order));
            } catch (\Throwable) {
                // Order create must succeed even if inbox notify fails.
            }
        }

        return OrderResource::make($order->load(['customer', 'branch', 'creator', 'assignedReceptionist', 'items.product']))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Order $order)
    {
        $this->authorize('view', $order);

        return OrderResource::make($order->load([
            'customer', 'branch', 'creator', 'assignedManager', 'assignedReceptionist',
            'items.product', 'statusHistories.changedBy',
            'designRequests.assignedDesigner', 'designRequests.versions',
            'attachments' => fn ($q) => $q->withoutGlobalScopes()->with('uploader'),
            'productionJobs' => fn ($q) => $q->withoutGlobalScopes()->with('assignee'),
        ]));
    }

    public function update(Request $request, Order $order, OrderPricingService $pricingService)
    {
        $this->authorize('update', $order);

        $data = $request->validate([
            'assigned_manager_id' => ['nullable', 'exists:users,id'],
            'assigned_receptionist_id' => ['nullable', 'exists:users,id'],
            'priority' => ['sometimes', 'string', 'in:low,normal,high,urgent'],
            'due_date' => ['nullable', 'date', 'after_or_equal:today'],
            'promised_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'discount' => ['sometimes', 'numeric', 'min:0'],
            'items' => ['sometimes', 'array', 'min:1'],
            'items.*.product_id' => ['required_with:items', 'exists:products,id'],
            'items.*.description' => ['nullable', 'string'],
            'items.*.qty' => ['required_with:items', 'numeric', 'min:0.01'],
            'items.*.unit' => ['required_with:items', 'string', 'max:50'],
            'items.*.width' => ['nullable', 'numeric'],
            'items.*.height' => ['nullable', 'numeric'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.discount' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_rate' => ['nullable', 'numeric', 'min:0'],
            'items.*.specs' => ['nullable', 'array'],
            'items.*.requires_design' => ['nullable', 'boolean'],
            'items.*.stage_route' => ['nullable', 'array'],
        ]);

        // Replacing items deletes order_items, which cascades to their production jobs
        // and design requests. Refuse once work has started instead of silently wiping it.
        if (isset($data['items'])
            && ($order->productionJobs()->withoutGlobalScopes()->exists()
                || $order->designRequests()->withoutGlobalScopes()->exists())) {
            return response()->json([
                'message' => 'Items cannot be changed after design or production work has started.',
                'errors' => ['items' => ['Items cannot be changed after design or production work has started.']],
            ], 422);
        }

        $handedOffTo = null;

        if (array_key_exists('assigned_receptionist_id', $data) && $data['assigned_receptionist_id'] !== null) {
            $receptionist = \App\Models\User::query()->findOrFail($data['assigned_receptionist_id']);
            if (! $receptionist->hasRole('branch_receptionist')) {
                return response()->json([
                    'message' => 'Follow-up person must be a branch receptionist.',
                    'errors' => ['assigned_receptionist_id' => ['Follow-up person must be a branch receptionist.']],
                ], 422);
            }

            if ((int) $order->assigned_receptionist_id !== (int) $receptionist->id) {
                $handedOffTo = $receptionist;
            }
        }

        DB::transaction(function () use ($order, $data, $pricingService) {
            $order->update(Arr::except($data, ['items']));

            if (isset($data['items'])) {
                $order->items()->delete();

                foreach ($data['items'] as $position => $itemData) {
                    $order->items()->create([
                        'product_id' => $itemData['product_id'],
                        'description' => $itemData['description'] ?? null,
                        'qty' => $itemData['qty'] ?? 1,
                        'unit' => $itemData['unit'],
                        'width' => $itemData['width'] ?? null,
                        'height' => $itemData['height'] ?? null,
                        'unit_price' => $itemData['unit_price'] ?? 0,
                        'discount' => $itemData['discount'] ?? 0,
                        'tax_rate' => $itemData['tax_rate'] ?? 0,
                        'specs' => $itemData['specs'] ?? null,
                        'requires_design' => $itemData['requires_design'] ?? false,
                        'stage_route' => $itemData['stage_route'] ?? null,
                        'position' => $itemData['position'] ?? $position,
                    ]);
                }

                $pricingService->recalculate($order);
            }
        });

        try {
            $handedOffTo?->notify(new OrderHandedOffNotification($order));
        } catch (\Throwable) {
            // Handoff already saved.
        }

        return OrderResource::make($order->fresh([
            'customer',
            'branch',
            'items.product',
            'assignedReceptionist',
        ]));
    }

    public function destroy(Order $order)
    {
        $this->authorize('delete', $order);

        $order->delete();

        return response()->json(['message' => 'Order deleted.']);
    }

    public function submit(Request $request, Order $order, TransitionOrderStatus $transitionOrderStatus)
    {
        $this->authorize('transition', $order);

        $order = $transitionOrderStatus->execute(
            order: $order,
            to: OrderStatus::Quotation,
            changedBy: $request->user(),
            reason: $request->input('reason'),
        );

        return OrderResource::make($order->load(['customer', 'branch']));
    }

    public function confirm(Request $request, Order $order, TransitionOrderStatus $transitionOrderStatus)
    {
        $this->authorize('transition', $order);

        $target = $order->status === OrderStatus::PendingPayment
            ? OrderStatus::Confirmed
            : OrderStatus::PendingPayment;

        $order = $transitionOrderStatus->execute(
            order: $order,
            to: $target,
            changedBy: $request->user(),
            reason: $request->input('reason'),
        );

        return OrderResource::make($order->load(['customer', 'branch']));
    }

    public function cancel(Request $request, Order $order, TransitionOrderStatus $transitionOrderStatus)
    {
        $this->authorize('transition', $order);

        $data = $request->validate([
            'reason' => ['required', 'string'],
        ]);

        $order = $transitionOrderStatus->execute(
            order: $order,
            to: OrderStatus::Cancelled,
            changedBy: $request->user(),
            reason: $data['reason'],
        );

        return OrderResource::make($order->load(['customer', 'branch']));
    }

    public function hold(Request $request, Order $order)
    {
        $this->authorize('transition', $order);

        $data = $request->validate([
            'reason' => ['nullable', 'string'],
        ]);

        if ($order->held_from_status !== null) {
            $order->update(['held_from_status' => null]);

            return OrderResource::make($order->fresh());
        }

        $order->update([
            'held_from_status' => $order->status,
        ]);

        app(\App\Services\Audit\ActivityLogger::class)->log(
            subject: $order,
            event: 'order.held',
            properties: ['reason' => $data['reason'] ?? null],
            description: "Order {$order->number} placed on hold.",
            causer: $request->user(),
        );

        return OrderResource::make($order->fresh());
    }

    public function transition(Request $request, Order $order, TransitionOrderStatus $transitionOrderStatus)
    {
        $this->authorize('transition', $order);

        $data = $request->validate([
            'status' => ['required', 'string'],
            'reason' => ['nullable', 'string'],
        ]);

        $order = $transitionOrderStatus->execute(
            order: $order,
            to: OrderStatus::from($data['status']),
            changedBy: $request->user(),
            reason: $data['reason'] ?? null,
        );

        return OrderResource::make($order->load(['customer', 'branch']));
    }

    public function start(Request $request, Order $order, StartJob $startJob)
    {
        $this->authorize('transition', $order);

        $order = $startJob->execute(
            order: $order,
            actor: $request->user(),
            reason: $request->input('reason'),
        );

        return OrderResource::make($order);
    }

    public function recordAdvance(Request $request, Order $order)
    {
        $this->authorize('update', $order);

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $amount = round((float) $data['amount'], 2);

        // Lock the row so two concurrent advances can't overwrite each other's total.
        $order = DB::transaction(function () use ($order, $amount) {
            $locked = Order::query()->withoutGlobalScopes()->lockForUpdate()->findOrFail($order->getKey());
            $locked->paid_amount = round((float) $locked->paid_amount + $amount, 2);
            $locked->save();

            return $locked;
        });

        app(\App\Services\Audit\ActivityLogger::class)->log(
            subject: $order,
            event: 'order.advance_recorded',
            properties: [
                'amount' => $amount,
                'paid_amount' => (float) $order->paid_amount,
                'notes' => $data['notes'] ?? null,
            ],
            description: "Advance payment of {$amount} {$order->currency} recorded. Total paid: {$order->paid_amount}.",
            causer: $request->user(),
        );

        return OrderResource::make($order->fresh([
            'customer', 'branch', 'creator', 'assignedReceptionist', 'items.product',
        ]));
    }

    public function history(Order $order)
    {
        $this->authorize('view', $order);

        return response()->json([
            'data' => $order->statusHistories()
                ->with('changedBy:id,name')
                ->orderBy('created_at')
                ->get(),
        ]);
    }

    public function timeline(Order $order)
    {
        $this->authorize('view', $order);

        $status = $order->statusHistories()->with('changedBy:id,name')->get()->map(fn ($h) => [
            'type' => 'status',
            'at' => $h->created_at,
            'label' => ($h->from_status?->value ?? '—').' → '.$h->to_status->value,
            'actor' => $h->changedBy?->name,
            'meta' => ['reason' => $h->reason],
        ]);

        $design = $order->designRequests()->with('versions')->get()->flatMap(function ($req) {
            return $req->versions->map(fn ($v) => [
                'type' => 'design',
                'at' => $v->created_at,
                'label' => 'Design version '.$v->version_number.' ('.$v->status->value.')',
                'actor' => null,
                'meta' => ['design_request_id' => $req->id, 'version_id' => $v->id],
            ]);
        });

        $production = $order->productionJobs()->with('stageEvents.operator')->get()->flatMap(function ($job) {
            return $job->stageEvents->map(fn ($e) => [
                'type' => 'production',
                'at' => $e->created_at,
                'label' => ($e->from_stage?->value ?? '—').' → '.$e->to_stage->value,
                'actor' => $e->operator?->name,
                'meta' => ['job_id' => $job->id, 'reason' => $e->reason],
            ]);
        });

        $timeline = $status->concat($design)->concat($production)
            ->sortBy('at')
            ->values();

        return response()->json(['data' => $timeline]);
    }
}
