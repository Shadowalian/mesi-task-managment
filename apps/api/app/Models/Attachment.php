<?php

namespace App\Models;

use App\Enums\AttachmentVisibility;
use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Attachment extends Model
{
    use BelongsToBranch;
    use SoftDeletes;

    protected $fillable = [
        'uuid',
        'attachable_type',
        'attachable_id',
        'branch_id',
        'disk',
        'path',
        'original_name',
        'mime',
        'size',
        'checksum',
        'visibility',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'visibility' => AttachmentVisibility::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Attachment $attachment): void {
            if (empty($attachment->uuid)) {
                $attachment->uuid = (string) Str::uuid();
            }
        });
    }

    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
