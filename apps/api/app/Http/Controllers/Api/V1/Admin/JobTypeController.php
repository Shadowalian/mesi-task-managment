<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\JobTypeResource;
use App\Models\JobType;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JobTypeController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', JobType::class);

        $jobTypes = JobType::query()
            ->withCount('products')
            ->when($request->boolean('with_products'), fn ($q) => $q->with(['products' => fn ($p) => $p->orderBy('name')]))
            ->when($request->boolean('active_only'), fn ($q) => $q->where('is_active', true))
            ->when($request->string('search')->toString(), fn ($q, $search) => $q->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%");
            }))
            ->orderBy('name')
            ->paginate($request->integer('per_page', 50));

        return JobTypeResource::collection($jobTypes);
    }

    public function store(Request $request)
    {
        $this->authorize('create', JobType::class);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:job_types,code'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $jobType = JobType::query()->create($data);

        return JobTypeResource::make($jobType->loadCount('products'))->response()->setStatusCode(201);
    }

    public function show(JobType $jobType)
    {
        $this->authorize('view', $jobType);

        return JobTypeResource::make($jobType->load(['products' => fn ($q) => $q->orderBy('name')])->loadCount('products'));
    }

    public function update(Request $request, JobType $jobType)
    {
        $this->authorize('update', $jobType);

        $data = $request->validate([
            'code' => ['sometimes', 'string', 'max:50', 'unique:job_types,code,'.$jobType->id],
            'name' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $jobType->update($data);

        return JobTypeResource::make($jobType->fresh()->loadCount('products'));
    }

    public function destroy(JobType $jobType)
    {
        $this->authorize('delete', $jobType);

        DB::transaction(function () use ($jobType): void {
            $products = Product::query()->where('job_type_id', $jobType->id)->get();

            foreach ($products as $product) {
                $product->forceFill([
                    'is_active' => false,
                    'code' => $product->code.'__deleted_'.$product->id,
                ])->save();
                $product->delete();
            }

            // Soft-deleted products still hold the FK — clear it before removing the type.
            Product::withTrashed()
                ->where('job_type_id', $jobType->id)
                ->update(['job_type_id' => null]);

            $jobType->delete();
        });

        return response()->json(['message' => 'Job type deleted.']);
    }
}
