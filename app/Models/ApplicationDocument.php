<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use OwenIt\Auditing\Contracts\Auditable;

class ApplicationDocument extends Model implements Auditable
{
    use HasFactory, SoftDeletes, HasUuids, \OwenIt\Auditing\Auditable;

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected $fillable = [
        'uuid',
        'application_id',
        'document_type',
        'file_name',
        'file_path',
        'mime_type',
        'file_size_kb',
    ];

    /** Label jenis dokumen (nilai enum application_documents.document_type). */
    public const TYPE_LABELS = [
        'PROPOSAL_PAPER' => 'Kertas Cadangan',
        'PRESENTATION_SLIDE_JTICT' => 'Slaid Pembentangan',
        'PRESENTATION_SLIDE_JPICT' => 'Slaid Pembentangan JPICT',
        'SUPPORTING_DOC' => 'Dokumen Sokongan',
    ];

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->document_type] ?? 'Dokumen';
    }

    // --- RELATIONSHIPS ---

    public function application()
    {
        return $this->belongsTo(Application::class);
    }
}
