<?php

namespace App\Services;

use App\Livewire\Forms\ApplicationForm;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\User;
use App\Rules\DocumentSignature;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * BP4 (BP-3, BP0 §G): dokumen dimuat naik secara manual oleh Urus Setia pada rekod SPPICT v1, apabila
 * Jabatan/Agensi memerlukannya (dokumen v1 tidak dipindahkan).
 *
 * - Urus Setia sahaja (ApplicationPolicy@manageLegacyDocuments, disemak semula dalam transaksi);
 * - PDF sahaja, 25 MB, tandatangan kandungan fail disemak (peraturan dokumen sedia ada);
 * - satu jenis boleh mempunyai beberapa dokumen (contoh beberapa minit mesyuarat); tiada penggantian automatik;
 * - padam = soft delete; muat naik dan padam direkodkan dalam audit trail (ApplicationDocument Auditable).
 */
class LegacyDocumentService
{
    public const TYPES = ['PROPOSAL_PAPER', 'PRESENTATION_SLIDE_JTICT', 'PRESENTATION_SLIDE_JPICT', 'SUPPORTING_DOC'];

    /**
     * @throws AuthorizationException
     * @throws \Illuminate\Validation\ValidationException
     */
    public function upload(Application $application, User $user, ?string $type, mixed $file): ApplicationDocument
    {
        $message = 'Dokumen hendaklah dalam format PDF sahaja.';

        Validator::make(['legacyDocumentType' => $type, 'legacyDocument' => $file], [
            'legacyDocumentType' => ['required', 'in:' . implode(',', self::TYPES)],
            'legacyDocument' => ['required', 'file', 'extensions:pdf', 'mimes:pdf', 'bail', new DocumentSignature(['pdf'], $message), 'max:' . ApplicationForm::MAX_DOCUMENT_KB],
        ], [
            'legacyDocumentType.required' => 'Sila pilih jenis dokumen.',
            'legacyDocumentType.in' => 'Jenis dokumen tidak sah.',
            'legacyDocument.required' => 'Sila pilih fail PDF untuk dimuat naik.',
            'legacyDocument.extensions' => $message,
            'legacyDocument.mimes' => $message,
            'legacyDocument.max' => 'Saiz dokumen tidak boleh melebihi 25MB.',
        ])->validate();

        /** @var UploadedFile $file */
        $path = null;

        try {
            $document = DB::transaction(function () use ($application, $user, $type, $file, &$path) {
                $locked = Application::lockForUpdate()->findOrFail($application->id);
                $actor = User::findOrFail($user->id);

                if ($actor->cannot('manageLegacyDocuments', $locked)) {
                    throw new AuthorizationException('Anda tidak dibenarkan memuat naik dokumen bagi rekod ini.');
                }

                $path = $file->store("applications/{$locked->uuid}/documents", ApplicationSubmissionService::DOCUMENT_DISK);

                return ApplicationDocument::create([
                    'uuid' => (string) Str::uuid(),
                    'application_id' => $locked->id,
                    'document_type' => $type,
                    'file_name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'mime_type' => 'application/pdf',
                    'file_size_kb' => max(1, (int) round($file->getSize() / 1024)),
                ]);
            });
        } catch (\Throwable $e) {
            // Fail yang telah disimpan tetapi rekodnya gagal dicipta dibuang semula.
            if ($path) {
                Storage::disk(ApplicationSubmissionService::DOCUMENT_DISK)->delete($path);
            }

            throw $e;
        }

        Log::info("Dokumen v1 dimuat naik: {$application->reference_number} ({$type}) oleh ID Pengguna {$user->id}");

        return $document;
    }

    /**
     * @throws AuthorizationException
     */
    public function delete(Application $application, User $user, string $documentUuid): void
    {
        DB::transaction(function () use ($application, $user, $documentUuid): void {
            $locked = Application::lockForUpdate()->findOrFail($application->id);
            $actor = User::findOrFail($user->id);

            if ($actor->cannot('manageLegacyDocuments', $locked)) {
                throw new AuthorizationException('Anda tidak dibenarkan memadam dokumen bagi rekod ini.');
            }

            $locked->documents()->where('uuid', $documentUuid)->firstOrFail()->delete();
        });

        Log::info("Dokumen v1 dipadam (soft delete): {$application->reference_number} oleh ID Pengguna {$user->id}");
    }
}
