<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * Kategori Agensi (tetapan Superadmin). Agensi merujuk kategori melalui KOD (agencies.category),
 * jadi kod dikunci selepas digunakan oleh mana-mana agensi.
 */
class AgencyCategory extends Model implements Auditable
{
    use HasUuids, SoftDeletes, \OwenIt\Auditing\Auditable;

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected $fillable = [
        'uuid',
        'code',
        'name',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function agencies()
    {
        return $this->hasMany(Agency::class, 'category', 'code');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /** Digunakan oleh mana-mana agensi (termasuk agensi soft-deleted). */
    public function isInUse(): bool
    {
        return Agency::withTrashed()->where('category', $this->code)->exists();
    }
}
