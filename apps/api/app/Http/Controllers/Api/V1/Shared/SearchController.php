<?php

namespace App\Http\Controllers\Api\V1\Shared;

use App\Http\Controllers\Controller;
use App\Http\Resources\CustomerResource;
use App\Http\Resources\InvoiceResource;
use App\Http\Resources\OrderResource;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Order;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function index(Request $request)
    {
        $query = trim($request->string('q')->toString());

        if (strlen($query) < 2) {
            return response()->json([
                'data' => [
                    'customers' => [],
                    'orders' => [],
                    'invoices' => [],
                ],
            ]);
        }

        $like = '%'.$query.'%';

        $customers = Customer::query()
            ->when(
                ! $request->user()->can('branches.view_all'),
                fn ($q) => $q->where('branch_id', $request->user()->branch_id),
            )
            ->where(function ($q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhere('code', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('email', 'like', $like);
            })
            ->limit(10)
            ->get();

        $orders = Order::query()
            ->with(['customer', 'branch'])
            ->when(
                ! $request->user()->can('branches.view_all'),
                fn ($q) => $q->where('branch_id', $request->user()->branch_id),
            )
            ->where(function ($q) use ($like) {
                $q->where('number', 'like', $like)
                    ->orWhere('notes', 'like', $like);
            })
            ->limit(10)
            ->get();

        $invoices = Invoice::query()
            ->with(['customer', 'branch'])
            ->when(
                ! $request->user()->can('branches.view_all'),
                fn ($q) => $q->where('branch_id', $request->user()->branch_id),
            )
            ->where('number', 'like', $like)
            ->limit(10)
            ->get();

        return response()->json([
            'data' => [
                'customers' => CustomerResource::collection($customers),
                'orders' => OrderResource::collection($orders),
                'invoices' => InvoiceResource::collection($invoices),
            ],
        ]);
    }
}
