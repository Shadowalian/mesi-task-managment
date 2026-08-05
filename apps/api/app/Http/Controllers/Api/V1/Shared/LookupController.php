<?php

namespace App\Http\Controllers\Api\V1\Shared;

use App\Enums\BranchType;
use App\Enums\DeliveryStatus;
use App\Enums\DeliveryType;
use App\Enums\DesignRequestStatus;
use App\Enums\DesignVersionStatus;
use App\Enums\InvoiceStatus;
use App\Enums\MachineStatus;
use App\Enums\MachineType;
use App\Enums\OrderPriority;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ProductionJobStatus;
use App\Enums\ProductionStage;
use App\Enums\QuotationStatus;
use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Http\Resources\BranchResource;
use App\Http\Resources\ProductResource;
use App\Models\Branch;
use App\Models\Product;
use Illuminate\Http\Request;

class LookupController extends Controller
{
    public function index(Request $request)
    {
        return response()->json([
            'data' => [
                'roles' => collect(RoleName::cases())->map(fn (RoleName $role) => [
                    'value' => $role->value,
                    'label' => $role->label(),
                ])->values(),
                'branch_types' => collect(BranchType::cases())->map(fn (BranchType $type) => [
                    'value' => $type->value,
                    'label' => $type->label(),
                ])->values(),
                'order_statuses' => $this->enumOptions(OrderStatus::cases()),
                'order_priorities' => $this->enumOptions(OrderPriority::cases()),
                'quotation_statuses' => $this->enumOptions(QuotationStatus::cases()),
                'design_request_statuses' => $this->enumOptions(DesignRequestStatus::cases()),
                'design_version_statuses' => $this->enumOptions(DesignVersionStatus::cases()),
                'production_stages' => $this->enumOptions(ProductionStage::cases()),
                'production_job_statuses' => $this->enumOptions(ProductionJobStatus::cases()),
                'delivery_types' => $this->enumOptions(DeliveryType::cases()),
                'delivery_statuses' => $this->enumOptions(DeliveryStatus::cases()),
                'invoice_statuses' => $this->enumOptions(InvoiceStatus::cases()),
                'payment_methods' => $this->enumOptions(PaymentMethod::cases()),
                'payment_statuses' => $this->enumOptions(PaymentStatus::cases()),
                'machine_types' => $this->enumOptions(MachineType::cases()),
                'machine_statuses' => $this->enumOptions(MachineStatus::cases()),
                'branches' => BranchResource::collection(
                    Branch::query()
                        ->where('is_active', true)
                        ->when(
                            ! $request->user()->can('branches.view_all'),
                            fn ($q) => $q->whereIn('id', $request->user()->accessibleBranchIds()),
                        )
                        ->orderBy('name')
                        ->get(),
                ),
                'products' => ProductResource::collection(
                    Product::query()->where('is_active', true)->orderBy('name')->get(),
                ),
            ],
        ]);
    }

    /**
     * @param  array<int, \BackedEnum&object{label(): string}>  $cases
     * @return \Illuminate\Support\Collection<int, array{value: string, label: string}>
     */
    private function enumOptions(array $cases): \Illuminate\Support\Collection
    {
        return collect($cases)->map(fn ($case) => [
            'value' => $case->value,
            'label' => $case->label(),
        ])->values();
    }
}
