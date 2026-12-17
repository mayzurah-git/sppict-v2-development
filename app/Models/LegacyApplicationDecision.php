<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * BP2 (Bank Projek): satu keputusan SPPICT v1 seperti direkodkan dalam v1 (termasuk "Batal"), untuk paparan
 * sejarah. Keputusan berkesan (Lulus / Kaji Semula / Tidak Lulus) turut diwakili dalam application_decisions
 * supaya logik v2 berfungsi. Rekod sejarah: tidak boleh diubah atau dipadam.
 */
class LegacyApplicationDecision extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'application_id',
        'sequence',
        'stage',
        'status',
        'cancelled_flag',
        'remarks',
        'decision_date',
        'legacy_id',
    ];

    protected $casts = [
        'sequence' => 'integer',
        'cancelled_flag' => 'boolean',
        'decision_date' => 'date',
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Rekod sejarah keputusan SPPICT v1 tidak boleh diubah.'));
        static::deleting(fn () => throw new LogicException('Rekod sejarah keputusan SPPICT v1 tidak boleh dipadam.'));
    }

    public function application()
    {
        return $this->belongsTo(Application::class);
    }
}
