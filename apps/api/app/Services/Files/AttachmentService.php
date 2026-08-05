<?php

namespace App\Services\Files;

use App\Enums\AttachmentVisibility;
use App\Models\Attachment;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AttachmentService
{
    /** @var array<int, string> */
    private array $allowedMimes = [
        'application/pdf',
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/svg+xml',
        'application/zip',
        'application/vnd.adobe.illustrator',
        'application/postscript',
    ];

    public function store(
        Model $attachable,
        UploadedFile $file,
        User $uploader,
        ?int $branchId = null,
        AttachmentVisibility $visibility = AttachmentVisibility::Internal,
        ?string $disk = null,
    ): Attachment {
        $disk ??= config('filesystems.default', 'local');

        $this->validateFile($file);

        $directory = sprintf(
            'attachments/%s/%s',
            $attachable->getMorphClass(),
            $attachable->getKey() ?? 'pending'
        );

        $storedName = Str::uuid()->toString().'.'.$file->getClientOriginalExtension();
        $path = $file->storeAs($directory, $storedName, $disk);
        $checksum = hash_file('sha256', $file->getRealPath());

        return Attachment::query()->create([
            'attachable_type' => $attachable->getMorphClass(),
            'attachable_id' => $attachable->getKey(),
            'branch_id' => $branchId ?? ($attachable->branch_id ?? $uploader->branch_id),
            'disk' => $disk,
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime' => $file->getMimeType(),
            'size' => $file->getSize(),
            'checksum' => $checksum,
            'visibility' => $visibility,
            'uploaded_by' => $uploader->getKey(),
        ]);
    }

    public function delete(Attachment $attachment): void
    {
        Storage::disk($attachment->disk)->delete($attachment->path);
        $attachment->delete();
    }

    private function validateFile(UploadedFile $file): void
    {
        if ($file->getSize() <= 0) {
            throw new \InvalidArgumentException('Uploaded file is empty.');
        }

        $mime = $file->getMimeType();

        if ($mime !== null && ! in_array($mime, $this->allowedMimes, true)) {
            throw new \InvalidArgumentException("File type [{$mime}] is not allowed.");
        }
    }
}
