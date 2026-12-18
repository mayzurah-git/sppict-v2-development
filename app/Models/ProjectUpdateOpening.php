<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * KP2 (K18): pembukaan khas kemas kini kemajuan bagi satu projek oleh Urus Setia, dengan catatan. Append-only.
 */
class ProjectUpdateOpening extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $fillable = ['project_id', 'open_until', 'remarks', 'opened_by'];

    protected $casts = [
        'open_until' => 'date',
        'created_at' => 'datetime',
    ];

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Rekod pembukaan khas kemas kini tidak boleh diubah.'));
        static::deleting(fn () => throw new LogicException('Rekod pembukaan khas kemas kini tidak boleh dipadam.'));
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function opener()
    {
        return $this->belongsTo(User::class, 'opened_by');
    }
}
