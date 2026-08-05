<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Product::class);

        $products = Product::query()
            ->with('jobType')
            ->when($request->string('search')->toString(), fn ($q, $search) => $q->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%");
            }))
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->string('category')->toString()))
            ->when($request->filled('job_type_id'), fn ($q) => $q->where('job_type_id', $request->integer('job_type_id')))
            ->when($request->boolean('active_only'), fn ($q) => $q->where('is_active', true))
            ->orderBy('name')
            ->paginate($request->integer('per_page', 20));

        return ProductResource::collection($products);
    }

    public function store(Request $request)
    {
        $this->authorize('create', Product::class);

        $data = $request->validate([
            'job_type_id' => ['required', 'exists:job_types,id'],
            'code' => ['required', 'string', 'max:50', Rule::unique('products', 'code')->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'unit' => ['required', 'string', 'max:50'],
            'base_price' => ['sometimes', 'numeric', 'min:0'],
            'requires_design' => ['sometimes', 'boolean'],
            'default_stage_route' => ['nullable', 'array'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $data['base_price'] = $data['base_price'] ?? 0;

        $product = Product::query()->create($data);

        return ProductResource::make($product->load('jobType'))->response()->setStatusCode(201);
    }

    public function show(Product $product)
    {
        $this->authorize('view', $product);

        return ProductResource::make($product->load('jobType'));
    }

    public function update(Request $request, Product $product)
    {
        $this->authorize('update', $product);

        $data = $request->validate([
            'job_type_id' => ['sometimes', 'exists:job_types,id'],
            'code' => ['sometimes', 'string', 'max:50', Rule::unique('products', 'code')->whereNull('deleted_at')->ignore($product->id)],
            'name' => ['sometimes', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'unit' => ['sometimes', 'string', 'max:50'],
            'base_price' => ['sometimes', 'numeric', 'min:0'],
            'requires_design' => ['sometimes', 'boolean'],
            'default_stage_route' => ['nullable', 'array'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $product->update($data);

        return ProductResource::make($product->load('jobType'));
    }

    public function destroy(Product $product)
    {
        $this->authorize('delete', $product);

        // Keep history for jobs that already used this product (FK), but hide it from the catalog.
        $product->forceFill([
            'is_active' => false,
            'code' => $product->code.'__deleted_'.$product->id,
        ])->save();

        $product->delete();

        return response()->json(['message' => 'Product deleted.']);
    }
}
