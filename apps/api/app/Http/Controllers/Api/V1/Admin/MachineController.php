<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\MachineResource;
use App\Models\Machine;
use Illuminate\Http\Request;

class MachineController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Machine::class);

        $machines = Machine::query()
            ->with('branch')
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->integer('branch_id')))
            ->when($request->filled('stage'), fn ($q) => $q->where('stage', $request->string('stage')->toString()))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->orderBy('name')
            ->paginate($request->integer('per_page', 20));

        return MachineResource::collection($machines);
    }

    public function store(Request $request)
    {
        $this->authorize('create', Machine::class);

        $data = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'code' => ['required', 'string', 'max:50', 'unique:machines,code'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string'],
            'stage' => ['required', 'string'],
            'status' => ['sometimes', 'string'],
            'capacity_per_hour' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        $machine = Machine::query()->create($data);

        return MachineResource::make($machine->load('branch'))->response()->setStatusCode(201);
    }

    public function show(Machine $machine)
    {
        $this->authorize('view', $machine);

        return MachineResource::make($machine->load('branch'));
    }

    public function update(Request $request, Machine $machine)
    {
        $this->authorize('update', $machine);

        $data = $request->validate([
            'branch_id' => ['sometimes', 'exists:branches,id'],
            'code' => ['sometimes', 'string', 'max:50', 'unique:machines,code,'.$machine->id],
            'name' => ['sometimes', 'string', 'max:255'],
            'type' => ['sometimes', 'string'],
            'stage' => ['sometimes', 'string'],
            'status' => ['sometimes', 'string'],
            'capacity_per_hour' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        $machine->update($data);

        return MachineResource::make($machine->load('branch'));
    }

    public function destroy(Machine $machine)
    {
        $this->authorize('delete', $machine);

        $machine->delete();

        return response()->json(['message' => 'Machine deleted.']);
    }

    public function updateStatus(Request $request, Machine $machine)
    {
        $this->authorize('update', $machine);

        $data = $request->validate([
            'status' => ['required', 'string', 'in:idle,running,maintenance,offline'],
        ]);

        $machine->update(['status' => $data['status']]);

        return MachineResource::make($machine->fresh('branch'));
    }
}
