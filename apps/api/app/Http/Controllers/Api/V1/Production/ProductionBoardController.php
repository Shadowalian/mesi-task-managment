<?php

namespace App\Http\Controllers\Api\V1\Production;

use App\Enums\ProductionStage;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProductionJobResource;
use App\Models\ProductionJob;
use Illuminate\Http\Request;

class ProductionBoardController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', ProductionJob::class);

        $user = $request->user();

        $jobs = ProductionJob::query()
            ->with(['order.customer', 'orderItem.product', 'assignee', 'machine'])
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->integer('branch_id')))
            ->when($request->filled('machine_id'), fn ($q) => $q->where('machine_id', $request->integer('machine_id')))
            ->when(
                $user !== null
                    && $user->hasRole('workshop_receptionist')
                    && ! $user->can('branches.view_all'),
                fn ($q) => $q->where('assigned_to', $user->id),
            )
            ->whereNotIn('status', ['cancelled'])
            ->orderByDesc('priority')
            ->orderBy('scheduled_start')
            ->get();

        $board = collect(ProductionStage::cases())->mapWithKeys(function (ProductionStage $stage) use ($jobs) {
            return [
                $stage->value => [
                    'stage' => $stage->value,
                    'label' => $stage->label(),
                    'jobs' => ProductionJobResource::collection(
                        $jobs->where('current_stage', $stage)->values(),
                    ),
                ],
            ];
        });

        return response()->json(['data' => $board->values()]);
    }
}
