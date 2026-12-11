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
        'image/gif',
        'application/zip',
        'application/x-zip-compressed',
        'application/vnd.adobe.illustrator',
        'application/postscript',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.ms-powerpoint',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'text/plain',
        'application/octet-stream',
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

        $storedName = Str::uuid()->toString().'.'.$this->safeExtension($file);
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

        // application/octet-stream is allowed (design files), so the MIME check alone
        // would let through scripts. Block executable / browser-rendered extensions.
        $clientExt = strtolower($file->getClientOriginalExtension());
        if (in_array($clientExt, self::BLOCKED_EXTENSIONS, true)) {
            throw new \InvalidArgumentException("File extension [.{$clientExt}] is not allowed.");
        }
    }

    /** @var array<int, string> */
    private const BLOCKED_EXTENSIONS = [
        'php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php7', 'php8', 'pht',
        'html', 'htm', 'xhtml', 'shtml', 'js', 'mjs', 'exe', 'bat', 'cmd', 'sh',
        'cgi', 'pl', 'py', 'jsp', 'asp', 'aspx', 'htaccess',
    ];

    /** Extension for the stored file: alphanumeric only, never one we block. */
    private function safeExtension(UploadedFile $file): string
    {
        $ext = strtolower((string) $file->getClientOriginalExtension());

        if ($ext === '' || ! preg_match('/^[a-z0-9]{1,10}$/', $ext) || in_array($ext, self::BLOCKED_EXTENSIONS, true)) {
            $ext = $file->guessExtension() ?? 'bin';
        }

        return $ext;
    }
}
