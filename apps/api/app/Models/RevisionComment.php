<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RevisionComment extends Model
{
    protected $fillable = [
        'design_version_id',
        'parent_id',
        'author_id',
        'body',
        'annotation',
        'resolved_at',
        'resolved_by',
    ];

    protected function casts(): array
    {
        return [
            'annotation' => 'array',
            'resolved_at' => 'datetime',
        ];
    }

    public function designVersion(): BelongsTo
    {
        return $this->belongsTo(DesignVersion::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
