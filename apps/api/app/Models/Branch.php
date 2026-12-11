<?php

namespace App\Models;

use App\Enums\BranchType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Branch extends Model
{
    /** @use HasFactory<\Database\Factories\BranchFactory> */
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'type',
        'phone',
        'address',
        'city',
        'timezone',
        'is_active',
        'is_central',
        'manager_user_id',
    ];

    protected function casts(): array
    {
        return [
            'type' => BranchType::class,
            'is_active' => 'boolean',
            'is_central' => 'boolean',
        ];
    }

    public function isCentral(): bool
    {
        if ($this->is_central) {
            return true;
        }

        return strtoupper((string) $this->code) === 'HO'
            || strcasecmp((string) $this->name, 'Head Office') === 0;
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_user_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function assignedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function machines(): HasMany
    {
        return $this->hasMany(Machine::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function settings(): HasMany
    {
        return $this->hasMany(Setting::class);
    }

    public static function central(): ?self
    {
        return static::query()
            ->where(function ($q) {
                $q->where('is_central', true)
                    ->orWhereRaw('UPPER(code) = ?', ['HO'])
                    ->orWhereRaw('LOWER(name) = ?', ['head office']);
            })
            ->orderByDesc('is_central')
            ->first();
    }

    /**
     * Resolve a usable branch for job/customer creation.
     * Falls back to the central branch when the preferred id is missing.
     */
    public static function resolveForCreate(?int $preferredId = null): self
    {
        if ($preferredId) {
            $branch = static::query()->find($preferredId);
            if ($branch) {
                return $branch;
            }
        }

        $central = static::central();
        if ($central) {
            return $central;
        }

        $any = static::query()->where('is_active', true)->orderBy('id')->first();
        if ($any) {
            return $any;
        }

        throw new \RuntimeException('No active location exists. Create the central Head Office first.');
    }
}
