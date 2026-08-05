<?php

namespace App\Models;

use App\Enums\DesignVersionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DesignVersion extends Model
{
    protected $fillable = [
        'design_request_id',
        'version_number',
        'created_by',
        'file_disk',
        'file_path',
        'preview_path',
        'original_name',
        'mime',
        'size',
        'checksum',
        'status',
        'change_note',
        'submitted_at',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'size' => 'integer',
            'status' => DesignVersionStatus::class,
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function designRequest(): BelongsTo
    {
        return $this->belongsTo(DesignRequest::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function revisionComments(): HasMany
    {
        return $this->hasMany(RevisionComment::class);
    }
}
