<?php

namespace App\Http\Controllers\Api\V1\Production;

use App\Actions\Production\AdvanceStage;
use App\Enums\ProductionStage;
use App\Exceptions\InvalidStateTransition;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProductionJobResource;
use App\Models\ProductionJob;
use App\StateMachines\ProductionStageMachine;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ProductionStageController extends Controller
{
    public function advance(Request $request, ProductionJob $productionJob, AdvanceStage $advanceStage, ProductionStageMachine $stageMachine)
    {
        $this->authorize('advance', $productionJob);

        $data = $request->validate([
            'to_stage' => ['nullable', 'string'],
            'machine_id' => ['nullable', 'exists:machines,id'],
            'qty_ok' => ['sometimes', 'numeric', 'min:0'],
            'qty_rejected' => ['sometimes', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        try {
            $toStage = isset($data['to_stage'])
                ? ProductionStage::from($data['to_stage'])
                : $this->resolveNextStage($productionJob, $stageMachine);
        } catch (\ValueError $e) {
            throw ValidationException::withMessages([
                'to_stage' => 'That workshop stage is not valid.',
            ]);
        }

        try {
            $job = $advanceStage->execute(
                job: $productionJob,
                toStage: $toStage,
                operator: $request->user(),
                machineId: $data['machine_id'] ?? null,
                qtyOk: (float) ($data['qty_ok'] ?? 0),
                qtyRejected: (float) ($data['qty_rejected'] ?? 0),
                notes: $data['notes'] ?? null,
                type: 'advance',
            );
        } catch (InvalidStateTransition $e) {
            throw ValidationException::withMessages([
                'to_stage' => $e->getMessage() ?: 'Cannot move this workshop job forward.',
            ]);
        }

        return ProductionJobResource::make($job->load(['machine', 'stageEvents']));
    }

    private function resolveNextStage(ProductionJob $job, ProductionStageMachine $stageMachine): ProductionStage
    {
        if ($job->current_stage === ProductionStage::Completed) {
            return ProductionStage::ReturnedToBranch;
        }

        if ($job->current_stage === ProductionStage::ReturnedToBranch) {
            throw ValidationException::withMessages([
                'to_stage' => 'This job is already finished and returned to the branch.',
            ]);
        }

        $route = $stageMachine->normalizeRoute($job->stage_route ?? []);
        if ($route === []) {
            $route = $stageMachine->normalizeRoute([]);
        }

        $current = $job->current_stage;
        $index = array_search($current, $route, true);

        if ($index !== false && isset($route[$index + 1])) {
            return $route[$index + 1];
        }

        // End of route (or packaging without Completed in route) → finish & return.
        if (
            $current === ProductionStage::Packaging
            || ($index !== false && $index === count($route) - 1)
        ) {
            return ProductionStage::Completed;
        }

        throw ValidationException::withMessages([
            'to_stage' => 'No next workshop stage is available for this job.',
        ]);
    }

    public function rework(Request $request, ProductionJob $productionJob, AdvanceStage $advanceStage)
    {
        $this->authorize('advance', $productionJob);

        $data = $request->validate([
            'to_stage' => ['required', 'string'],
            'reason' => ['required', 'string'],
            'machine_id' => ['nullable', 'exists:machines,id'],
            'qty_rejected' => ['sometimes', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        $toStage = ProductionStage::from($data['to_stage']);

        $job = $advanceStage->execute(
            job: $productionJob,
            toStage: $toStage,
            operator: $request->user(),
            machineId: $data['machine_id'] ?? null,
            qtyRejected: (float) ($data['qty_rejected'] ?? 0),
            reason: $data['reason'],
            notes: $data['notes'] ?? null,
            type: 'rework',
        );

        return ProductionJobResource::make($job->load(['machine', 'stageEvents']));
    }

    public function events(ProductionJob $productionJob)
    {
        $this->authorize('view', $productionJob);

        return response()->json([
            'data' => $productionJob->stageEvents()
                ->with(['operator:id,name', 'machine:id,name'])
                ->orderBy('created_at')
                ->get(),
        ]);
    }
}
