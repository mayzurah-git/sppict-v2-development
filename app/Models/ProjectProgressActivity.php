<?php

namespace App\Models;

use App\Enums\ActivityKind;
use App\Enums\ProgressUpdateType;
use App\Enums\ProjectActivityStatus;
use App\Enums\ProjectSource;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * SP2: aktiviti projek dalam satu fasa (audit SP0 F.3). Nama, pemberat dan keperluan dokumen ialah
 * snapshot templat. Satu tarikh sasaran (I.7). Tanda siap + tarikh sebenar siap (L.1) dikemas kini dalam SP3.
 */
class ProjectProgressActivity extends Model implements Auditable
{
    use HasUuids, SoftDeletes, \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'project_id',
        'project_phase_id',
        'progress_template_activity_id',
        'sequence',
        'name',
        'kind',      // KP1: snapshot jenis aktiviti templat (App\Enums\ActivityKind)
        'weight',
        'requires_document',
        'document_label',
        'target_date',
        'is_completed',
        'actual_completion_date',
        'details',   // KP1 (K11): maklumat tambahan pilihan, contoh tarikh iklan / duti setem / tempat latihan
        'completion_date_estimated',   // BP2 (BP-7): tarikh siap v1 ialah anggaran (tarikh rekod dicipta)
        'completed_by',
        'completed_at',
    ];

    protected $casts = [
        'kind' => ActivityKind::class,
        'details' => 'array',
        'sequence' => 'integer',
        'weight' => 'decimal:2',
        'requires_document' => 'boolean',
        'target_date' => 'date',
        'is_completed' => 'boolean',
        'completion_date_estimated' => 'boolean',
        'actual_completion_date' => 'date',
        'completed_at' => 'datetime',
    ];

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function phase()
    {
        return $this->belongsTo(ProjectPhase::class, 'project_phase_id');
    }

    public function templateActivity()
    {
        return $this->belongsTo(ProgressTemplateActivity::class, 'progress_template_activity_id');
    }

    /** SP3: dokumen sokongan aktiviti (aktif sahaja). */
    public function attachments()
    {
        return $this->hasMany(ProjectProgressAttachment::class)->latest('id');
    }

    /** SP3: sejarah tanda siap / batal tanda, terkini dahulu. */
    public function updates()
    {
        return $this->hasMany(ProjectProgressUpdate::class)->latest('id');
    }

    /** KP1 (K2): aktiviti pra-SST (Penyediaan Dokumen, Proses Perolehan, SST) tidak tertakluk kepada had Tempoh Projek. */
    public function isPreSst(): bool
    {
        return $this->kind?->isPreSst() ?? false;
    }

    public function isSst(): bool
    {
        return $this->kind === ActivityKind::Sst;
    }

    /**
     * Dokumen sokongan wajib sebelum Tanda Siap?
     * - Snapshot templat (requires_document), kecuali
     * - KP2 (K19): Penyediaan Dokumen Tender / Sebut Harga dan Proses Perolehan — tarikh dilaksanakan sahaja; dan
     * - KP2 (K20): pembetulan tarikh aktiviti yang ditanda siap dalam SPPICT v1 (dokumen pilihan).
     */
    public function documentRequired(): bool
    {
        if (! $this->requires_document || ($this->kind?->isDocumentExempt() ?? false)) {
            return false;
        }

        return ! $this->isLegacyCorrection();
    }

    /**
     * KP2 (K20): aktiviti projek SPPICT v1 yang ditanda siap semasa import (v1), kemudian dibatalkan tanda siap
     * untuk membetulkan tarikh — rekod sejarah pertamanya ialah Batal Tanda Siap (tiada Tanda Siap v2 sebelumnya).
     */
    public function isLegacyCorrection(): bool
    {
        if ($this->project?->source !== ProjectSource::V1) {
            return false;
        }

        $first = ProjectProgressUpdate::where('project_progress_activity_id', $this->id)->orderBy('id')->value('change_type');

        return ($first instanceof ProgressUpdateType ? $first : ProgressUpdateType::tryFrom((string) $first)) === ProgressUpdateType::Uncompleted;
    }

    /**
     * KP1 (K11): maklumat tambahan untuk paparan, [label => nilai diformat].
     *
     * @return array<string, string>
     */
    public function detailLines(): array
    {
        $lines = [];
        foreach ($this->kind?->detailFields() ?? [] as $key => [$label, $type]) {
            $value = $this->details[$key] ?? null;
            if (filled($value)) {
                $lines[$label] = $type === 'date' ? \Carbon\Carbon::parse($value)->format('d/m/Y') : (string) $value;
            }
        }

        return $lines;
    }

    /**
     * Status diterbitkan pada tarikh penilaian: Selesai / Lewat (belum siap dan tarikh sasaran telah berlalu) / Belum Siap.
     */
    public function statusOn(?CarbonInterface $date = null): ProjectActivityStatus
    {
        $date ??= today();

        // KP2 (K12): tiada tarikh sasaran aktiviti, jadi tiada status "Lewat" bagi aktiviti (kelewatan diukur pada
        // peringkat projek melalui varians, K13).
        return $this->is_completed ? ProjectActivityStatus::Completed : ProjectActivityStatus::Pending;
    }
}
