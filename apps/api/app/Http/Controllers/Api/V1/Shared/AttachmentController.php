<?php

namespace App\Http\Controllers\Api\V1\Shared;

use App\Enums\AttachmentVisibility;
use App\Http\Controllers\Controller;
use App\Http\Resources\AttachmentResource;
use App\Models\Attachment;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Quotation;
use App\Services\Files\AttachmentService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AttachmentController extends Controller
{
    /** @var array<string, class-string<Model>> */
    private array $attachableMap = [
        'order' => Order::class,
        'customer' => Customer::class,
        'quotation' => Quotation::class,
    ];

    public function store(Request $request, AttachmentService $attachmentService)
    {
        $this->authorize('create', Attachment::class);

        $data = $request->validate([
            'attachable_type' => ['required', 'string', Rule::in(array_keys($this->attachableMap))],
            'attachable_id' => ['required', 'integer'],
            'file' => ['required', 'file', 'max:51200'],
            'visibility' => ['sometimes', 'string', Rule::in(array_column(AttachmentVisibility::cases(), 'value'))],
            'branch_id' => ['nullable', 'exists:branches,id'],
        ]);

        $modelClass = $this->attachableMap[$data['attachable_type']];
        /** @var Model $attachable */
        $attachable = $modelClass::query()->findOrFail($data['attachable_id']);

        $attachment = $attachmentService->store(
            attachable: $attachable,
            file: $data['file'],
            uploader: $request->user(),
            branchId: $data['branch_id'] ?? null,
            visibility: isset($data['visibility'])
                ? AttachmentVisibility::from($data['visibility'])
                : AttachmentVisibility::Internal,
        );

        return AttachmentResource::make($attachment->load('uploader'))
            ->response()
            ->setStatusCode(201);
    }

    public function download(Attachment $attachment)
    {
        $this->authorize('view', $attachment);

        $disk = Storage::disk($attachment->disk);

        if (! $disk->exists($attachment->path)) {
            abort(404, 'File not found.');
        }

        return $disk->download($attachment->path, $attachment->original_name);
    }

    public function destroy(Attachment $attachment, AttachmentService $attachmentService)
    {
        $this->authorize('delete', $attachment);

        $attachmentService->delete($attachment);

        return response()->json(['message' => 'Attachment deleted.']);
    }
}
