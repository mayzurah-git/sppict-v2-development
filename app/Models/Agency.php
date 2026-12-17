<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Agency extends Model
{
    use HasFactory, SoftDeletes, HasUuids;

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected $fillable = [
        'uuid',
        'code',
        'name',
        'category',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Agensi yang boleh dipilih untuk pendaftaran baharu (aktif; soft-deleted dikecualikan oleh SoftDeletes).
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Kategori agensi melalui kod (termasuk kategori tidak aktif / dipadam, supaya nama masih dipaparkan). */
    public function agencyCategory()
    {
        return $this->belongsTo(AgencyCategory::class, 'category', 'code')->withTrashed();
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function applications()
    {
        return $this->hasMany(Application::class);
    }

    public function projects()
    {
        return $this->hasMany(Project::class);
    }
}
