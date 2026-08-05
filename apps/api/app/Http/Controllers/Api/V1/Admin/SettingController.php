<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\SettingResource;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SettingController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Setting::class);

        if ($request->boolean('flat')) {
            return response()->json(['data' => $this->flatMap($request->user())]);
        }

        $settings = Setting::query()
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->integer('branch_id')))
            ->when($request->filled('group'), fn ($q) => $q->where('group', $request->string('group')->toString()))
            ->orderBy('group')
            ->orderBy('key')
            ->paginate($request->integer('per_page', 50));

        return SettingResource::collection($settings);
    }

    public function store(Request $request)
    {
        $this->authorize('create', Setting::class);

        $data = $request->validate([
            'branch_id' => ['nullable', 'exists:branches,id'],
            'group' => ['sometimes', 'string', 'max:100'],
            'key' => ['required', 'string', 'max:150'],
            'value' => ['required'],
            'is_public' => ['sometimes', 'boolean'],
        ]);

        $setting = Setting::query()->updateOrCreate(
            ['branch_id' => $data['branch_id'] ?? null, 'key' => $data['key']],
            [
                'group' => $data['group'] ?? 'general',
                'value' => $data['value'],
                'is_public' => $data['is_public'] ?? false,
            ],
        );

        return SettingResource::make($setting)->response()->setStatusCode(201);
    }

    public function show(Setting $setting)
    {
        $this->authorize('view', $setting);

        return SettingResource::make($setting);
    }

    public function update(Request $request, Setting $setting)
    {
        $this->authorize('update', $setting);

        $data = $request->validate([
            'group' => ['sometimes', 'string', 'max:100'],
            'value' => ['sometimes'],
            'is_public' => ['sometimes', 'boolean'],
        ]);

        $setting->update($data);

        return SettingResource::make($setting);
    }

    /**
     * Upsert global settings from a flat key => scalar/map payload.
     */
    public function bulkUpdate(Request $request)
    {
        $this->authorize('create', Setting::class);

        $data = $request->validate([
            'company_name' => ['sometimes', 'string', 'max:255'],
            'due_yellow_days' => ['sometimes', 'integer', 'min:0', 'max:365'],
            'due_red_days' => ['sometimes', 'integer', 'min:0', 'max:365'],
        ]);

        if (array_key_exists('due_yellow_days', $data) && array_key_exists('due_red_days', $data)) {
            if ($data['due_yellow_days'] < $data['due_red_days']) {
                throw ValidationException::withMessages([
                    'due_yellow_days' => ['Yellow days must be greater than or equal to red days.'],
                ]);
            }
        }

        DB::transaction(function () use ($data): void {
            if (array_key_exists('company_name', $data)) {
                Setting::query()->updateOrCreate(
                    ['branch_id' => null, 'key' => 'company_name'],
                    [
                        'group' => 'general',
                        'value' => ['text' => $data['company_name']],
                        'is_public' => true,
                    ],
                );
            }

            if (array_key_exists('due_yellow_days', $data)) {
                Setting::query()->updateOrCreate(
                    ['branch_id' => null, 'key' => 'due_yellow_days'],
                    [
                        'group' => 'orders',
                        'value' => ['days' => $data['due_yellow_days']],
                        'is_public' => true,
                    ],
                );
            }

            if (array_key_exists('due_red_days', $data)) {
                Setting::query()->updateOrCreate(
                    ['branch_id' => null, 'key' => 'due_red_days'],
                    [
                        'group' => 'orders',
                        'value' => ['days' => $data['due_red_days']],
                        'is_public' => true,
                    ],
                );
            }
        });

        return response()->json(['data' => $this->flatMap($request->user())]);
    }

    public function destroy(Setting $setting)
    {
        $this->authorize('delete', $setting);

        $setting->delete();

        return response()->json(['message' => 'Setting deleted.']);
    }

    /**
     * @return array<string, mixed>
     */
    private function flatMap(?\App\Models\User $user): array
    {
        $canManage = $user?->can('settings.manage') ?? false;

        $settings = Setting::query()
            ->whereNull('branch_id')
            ->when(! $canManage, fn ($q) => $q->where('is_public', true))
            ->get();

        $map = [];

        foreach ($settings as $setting) {
            $value = $setting->value;
            $map[$setting->key] = match ($setting->key) {
                'company_name' => is_array($value) ? ($value['text'] ?? '') : $value,
                'due_yellow_days', 'due_red_days', 'quotation_valid_days' => is_array($value)
                    ? (int) ($value['days'] ?? 0)
                    : (int) $value,
                'default_priority' => is_array($value) ? ($value['priority'] ?? 'normal') : $value,
                'currency' => is_array($value) ? ($value['code'] ?? 'USD') : $value,
                'tax_rate' => is_array($value) ? ($value['rate'] ?? 0) : $value,
                default => $value,
            };
        }

        return $map;
    }
}
