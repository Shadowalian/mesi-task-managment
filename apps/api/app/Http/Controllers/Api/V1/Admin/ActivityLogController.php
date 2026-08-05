<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\ActivityLogResource;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', ActivityLog::class);

        $logs = ActivityLog::query()
            ->with('causer')
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->integer('branch_id')))
            ->when($request->filled('subject_type'), fn ($q) => $q->where('subject_type', $request->string('subject_type')->toString()))
            ->when($request->filled('subject_id'), fn ($q) => $q->where('subject_id', $request->integer('subject_id')))
            ->when($request->filled('event'), fn ($q) => $q->where('event', 'like', '%'.$request->string('event')->toString().'%'))
            ->when($request->filled('causer_id'), fn ($q) => $q->where('causer_id', $request->integer('causer_id')))
            ->orderByDesc('created_at')
            ->paginate($request->integer('per_page', 30));

        return ActivityLogResource::collection($logs);
    }

    public function show(ActivityLog $activityLog)
    {
        $this->authorize('view', $activityLog);

        return ActivityLogResource::make($activityLog->load('causer'));
    }
}
