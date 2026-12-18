<?php

namespace App\Services;

use App\Enums\ProgressUpdateType;
use App\Models\Project;
use App\Models\ProjectProgressActivity;
use App\Models\ProjectProgressAttachment;
use App\Models\ProjectProgressReport;
use App\Models\ProjectProgressUpdate;
use App\Models\User;
use App\Rules\DocumentSignature;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * SP3: tanda siap aktiviti + tarikh sebenar siap, batal tanda, dan dokumen sokongan kemajuan
 * (audit SP0 F.6, F.7; keputusan L.1, L.3, I.8).
 *
 * - Binari: aktiviti siap (100%) atau belum siap (0%); tiada peratus separa (L.1).
 * - Dokumen wajib (matriks §5.5) mesti dimuat naik sebelum aktiviti ditanda siap (I.8).
 * - Tanda siap pertama mengunci struktur fasa / aktiviti (L.3).
 * - Setiap tanda / batal tanda direkodkan dalam project_progress_updates (append-only).
 */
class ProjectProgressService
{
    public const PDF_MESSAGE = 'Dokumen sokongan hendaklah dalam format PDF sahaja.';

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    /**
     * @param  array<string, mixed>  $details   KP1 (K11): medan tambahan pilihan ikut jenis aktiviti
     * @param  array<string, mixed>  $contract  KP1 (K4, K5): maklumat kontrak, wajib semasa Tanda Siap SST pertama
     *                                          [contract_start_date, contract_end_date, contractor_name, contract_value, contract_reference]
     */
    public function completeActivity(ProjectProgressActivity $activity, User $user, ?string $completionDate, ?string $remarks, array $details = [], array $contract = []): void
    {
        DB::transaction(function () use ($activity, $user, $completionDate, $remarks, $details, $contract): void {
            [$project, $locked, $actor] = $this->lockForManage($activity, $user);

            if ($locked->is_completed) {
                throw ValidationException::withMessages(['activity' => 'Aktiviti ini telah ditanda siap.']);
            }

            // KP2 (K15): Tanda Siap hanya dalam tempoh kemas kini kemajuan (atau pembukaan khas, K18).
            app(ProgressUpdateWindow::class)->ensureOpen($project);

            $date = $this->date($completionDate);
            if ($date === null) {
                throw ValidationException::withMessages(['completionDate' => 'Tarikh dilaksanakan wajib diisi.']);
            }
            if ($date->gt(today())) {
                throw ValidationException::withMessages(['completionDate' => 'Tarikh dilaksanakan tidak boleh melebihi tarikh hari ini.']);
            }

            $remarks = $this->remarks($remarks, required: false);

            // KP2 (K19, K20): pengecualian dokumen — lihat ProjectProgressActivity::documentRequired().
            if ($locked->documentRequired() && ! $locked->attachments()->exists()) {
                $label = $locked->document_label ?: 'Dokumen sokongan';
                throw ValidationException::withMessages(['document' => "{$label} wajib dimuat naik sebelum aktiviti ini ditanda siap."]);
            }

            $cleanDetails = $this->validatedDetails($locked, $details);

            // KP1 (K4, K5, K8): SST pertama projek merekod maklumat kontrak (satu SST bagi seluruh projek).
            $contractData = $locked->isSst() && ! $project->hasSst() ? $this->validatedContract($contract, $date) : null;

            $locked->update([
                'is_completed' => true,
                'actual_completion_date' => $date,
                'completion_date_estimated' => false,   // tarikh dimasukkan pegawai, bukan anggaran v1
                'details' => $cleanDetails ?: null,
                'completed_by' => $actor->id,
                'completed_at' => now(),
            ]);

            if ($contractData !== null) {
                $this->recordContract($project, $actor, $date, $contractData);
            }

            ProjectProgressUpdate::create([
                'project_id' => $project->id,
                'project_progress_activity_id' => $locked->id,
                'change_type' => ProgressUpdateType::Completed,
                'completion_date' => $date,
                'remarks' => $remarks,
                'updated_by' => $actor->id,
            ]);

            // L.3: struktur dikunci selepas aktiviti pertama ditanda siap.
            if ($project->structure_locked_at === null) {
                $project->update(['structure_locked_at' => now()]);
            }
        });

        Log::info("Aktiviti projek {$activity->uuid} ditanda siap oleh ID Pengguna {$user->id}");

        app(ProgressCalculator::class)->refresh(Project::findOrFail($activity->project_id));
    }

    /**
     * Batal tanda siap: catatan wajib. Struktur kekal dikunci (hanya Urus Setia membuka semula).
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function uncompleteActivity(ProjectProgressActivity $activity, User $user, ?string $remarks): void
    {
        DB::transaction(function () use ($activity, $user, $remarks): void {
            [$project, $locked, $actor] = $this->lockForManage($activity, $user);

            if (! $locked->is_completed) {
                throw ValidationException::withMessages(['activity' => 'Aktiviti ini belum ditanda siap.']);
            }

            // KP2 (K15): Batal Tanda Siap juga hanya dalam tempoh kemas kini kemajuan.
            app(ProgressUpdateWindow::class)->ensureOpen($project);

            $remarks = $this->remarks($remarks, required: true);
            $previousDate = $locked->actual_completion_date;

            $locked->update([
                'is_completed' => false,
                'actual_completion_date' => null,
                'details' => null,
                'completed_by' => null,
                'completed_at' => null,
            ]);

            // KP1: batal tanda siap SST — Tempoh Projek kembali kepada anggaran sehingga SST ditanda siap semula.
            // Maklumat kontrak dikekalkan sebagai nilai awal borang.
            if ($locked->isSst() && $project->hasSst()
                && ! ProjectProgressActivity::where('project_id', $project->id)->where('kind', $locked->kind->value)->where('is_completed', true)->exists()) {
                $project->update(['sst_date' => null]);
            }

            ProjectProgressUpdate::create([
                'project_id' => $project->id,
                'project_progress_activity_id' => $locked->id,
                'change_type' => ProgressUpdateType::Uncompleted,
                'completion_date' => $previousDate,
                'remarks' => $remarks,
                'updated_by' => $actor->id,
            ]);
        });

        Log::info("Tanda siap aktiviti projek {$activity->uuid} dibatalkan oleh ID Pengguna {$user->id}");

        app(ProgressCalculator::class)->refresh(Project::findOrFail($activity->project_id));
    }

    /**
     * Muat naik dokumen sokongan (PDF sahaja, maksimum 25 MB) bagi aktiviti atau laporan bulanan (Draf).
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function uploadAttachment(Project $project, User $user, mixed $file, ?ProjectProgressActivity $activity = null, ?ProjectProgressReport $report = null): ProjectProgressAttachment
    {
        if (($activity === null) === ($report === null)) {
            throw new \InvalidArgumentException('Dokumen mesti dipautkan kepada satu aktiviti atau satu laporan.');
        }

        $actor = User::findOrFail($user->id);
        $project = Project::findOrFail($project->id);

        // Dokumen laporan: dibenarkan semasa Menunggu Pengesahan Penutupan (laporan tertunggak).
        if ($actor->cannot($report ? 'manageReports' : 'manage', $project)) {
            throw new AuthorizationException('Anda tidak dibenarkan memuat naik dokumen bagi projek ini.');
        }

        if ($activity && (int) $activity->project_id !== $project->id) {
            throw new AuthorizationException('Aktiviti tidak berkaitan dengan projek ini.');
        }

        if ($report) {
            $report = ProjectProgressReport::findOrFail($report->id);
            if ((int) $report->project_id !== $project->id) {
                throw new AuthorizationException('Laporan tidak berkaitan dengan projek ini.');
            }
            if ($report->isSubmitted()) {
                throw ValidationException::withMessages(['upload' => 'Laporan yang telah dihantar tidak boleh diubah.']);
            }
        }

        Validator::make(['upload' => $file], [
            'upload' => [
                'required',
                'file',
                'extensions:pdf',
                'mimes:pdf',
                'bail',
                new DocumentSignature(['pdf'], self::PDF_MESSAGE),
                'max:' . ProjectProgressAttachment::MAX_FILE_KB,
            ],
        ], [
            'upload.required' => 'Sila pilih dokumen untuk dimuat naik.',
            'upload.extensions' => self::PDF_MESSAGE,
            'upload.mimes' => self::PDF_MESSAGE,
            'upload.max' => 'Saiz dokumen tidak boleh melebihi 25 MB.',
        ])->validate();

        /** @var UploadedFile $file */
        $path = $file->store("projects/{$project->uuid}/progress", ProjectProgressAttachment::DISK);

        try {
            $attachment = ProjectProgressAttachment::create([
                'project_id' => $project->id,
                'project_progress_activity_id' => $activity?->id,
                'project_progress_report_id' => $report?->id,
                'document_label' => $activity
                    ? ($activity->document_label ?: 'Dokumen Sokongan Aktiviti')
                    : 'Dokumen Sokongan Laporan',
                'file_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                'file_path' => $path,
                'mime_type' => 'application/pdf',
                'file_size_kb' => (int) max(1, ceil($file->getSize() / 1024)),
                'uploaded_by' => $actor->id,
            ]);
        } catch (\Throwable $e) {
            Storage::disk(ProjectProgressAttachment::DISK)->delete($path);

            throw $e;
        }

        Log::info("Dokumen kemajuan dimuat naik bagi projek {$project->uuid} ({$attachment->uuid}) oleh ID Pengguna {$user->id}");

        return $attachment;
    }

    /**
     * Padam dokumen (soft delete; fail kekal dalam storan untuk audit).
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function deleteAttachment(ProjectProgressAttachment $attachment, User $user): void
    {
        DB::transaction(function () use ($attachment, $user): void {
            $project = Project::lockForUpdate()->findOrFail($attachment->project_id);
            $actor = User::findOrFail($user->id);

            $attachment = ProjectProgressAttachment::withTrashed()->findOrFail($attachment->id);

            if ($actor->cannot($attachment->project_progress_report_id ? 'manageReports' : 'manage', $project)) {
                throw new AuthorizationException('Anda tidak dibenarkan memadam dokumen projek ini.');
            }

            if ($attachment->trashed()) {
                throw ValidationException::withMessages(['attachment' => 'Dokumen ini telah dipadam.']);
            }

            if ($attachment->report?->isSubmitted()) {
                throw ValidationException::withMessages(['attachment' => 'Dokumen laporan yang telah dihantar tidak boleh dipadam.']);
            }

            $activity = $attachment->activity;
            if ($activity && $activity->is_completed && $activity->documentRequired()
                && $activity->attachments()->whereKeyNot($attachment->id)->doesntExist()) {
                throw ValidationException::withMessages(['attachment' => 'Dokumen wajib bagi aktiviti yang telah ditanda siap tidak boleh dipadam. Batalkan tanda siap dahulu atau muat naik dokumen pengganti.']);
            }

            $attachment->delete();
        });

        Log::info("Dokumen kemajuan {$attachment->uuid} dipadam oleh ID Pengguna {$user->id}");
    }

    /**
     * @return array{0: Project, 1: ProjectProgressActivity, 2: User}
     */
    private function lockForManage(ProjectProgressActivity $activity, User $user): array
    {
        $project = Project::lockForUpdate()->findOrFail($activity->project_id);
        $actor = User::findOrFail($user->id);

        if ($actor->cannot('manage', $project)) {
            throw new AuthorizationException('Anda tidak dibenarkan mengemas kini kemajuan projek ini.');
        }

        $locked = ProjectProgressActivity::where('project_id', $project->id)->lockForUpdate()->findOrFail($activity->id);

        return [$project, $locked, $actor];
    }

    /**
     * KP1 (K11): medan tambahan pilihan, hanya kunci yang dibenarkan bagi jenis aktiviti ini.
     *
     * @return array<string, string>
     */
    private function validatedDetails(ProjectProgressActivity $activity, array $details): array
    {
        $fields = $activity->kind?->detailFields() ?? [];
        $clean = [];
        $errors = [];

        foreach ($fields as $key => [$label, $type]) {
            $value = trim((string) ($details[$key] ?? ''));
            if ($value === '') {
                continue;
            }

            if ($type === 'date') {
                $date = $this->date($value);
                if ($date === null) {
                    $errors["details.{$key}"] = "{$label} tidak sah.";
                } elseif ($date->gt(today())) {
                    $errors["details.{$key}"] = "{$label} tidak boleh melebihi tarikh hari ini.";
                } else {
                    $clean[$key] = $date->toDateString();
                }
            } elseif (mb_strlen($value) > 255) {
                $errors["details.{$key}"] = "{$label} tidak boleh melebihi 255 aksara.";
            } else {
                $clean[$key] = strip_tags($value);
            }
        }

        if (isset($clean['advert_start_date'], $clean['advert_end_date']) && $clean['advert_end_date'] < $clean['advert_start_date']) {
            $errors['details.advert_end_date'] = 'Tarikh Tutup Iklan tidak boleh lebih awal daripada Tarikh Mula Iklan.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $clean;
    }

    /**
     * KP1 (K4): maklumat kontrak semasa Tanda Siap SST.
     *
     * @return array{start: Carbon, end: Carbon, contractor: string, value: string, reference: ?string}
     */
    private function validatedContract(array $contract, Carbon $sstDate): array
    {
        $start = $this->date((string) ($contract['contract_start_date'] ?? ''));
        $end = $this->date((string) ($contract['contract_end_date'] ?? ''));
        $contractor = trim(strip_tags((string) ($contract['contractor_name'] ?? '')));
        $value = str_replace([',', ' ', 'RM'], '', (string) ($contract['contract_value'] ?? ''));
        $reference = trim(strip_tags((string) ($contract['contract_reference'] ?? '')));
        $errors = [];

        if ($start === null) {
            $errors['contract.contract_start_date'] = 'Tarikh Mula Kontrak wajib diisi.';
        }
        if ($end === null) {
            $errors['contract.contract_end_date'] = 'Tarikh Tamat Kontrak wajib diisi.';
        } elseif ($start && $end->lt($start)) {
            $errors['contract.contract_end_date'] = 'Tarikh Tamat Kontrak tidak boleh lebih awal daripada Tarikh Mula Kontrak.';
        } elseif ($end->lt($sstDate)) {
            $errors['contract.contract_end_date'] = 'Tarikh Tamat Kontrak tidak boleh lebih awal daripada Tarikh SST.';
        }
        if ($contractor === '') {
            $errors['contract.contractor_name'] = 'Nama Syarikat wajib diisi.';
        } elseif (mb_strlen($contractor) > 255) {
            $errors['contract.contractor_name'] = 'Nama Syarikat tidak boleh melebihi 255 aksara.';
        }
        if (! is_numeric($value) || (float) $value <= 0 || (float) $value >= 10_000_000_000_000) {
            $errors['contract.contract_value'] = 'Nilai Kontrak wajib diisi dengan nilai yang sah (RM).';
        }
        if (mb_strlen($reference) > 100) {
            $errors['contract.contract_reference'] = 'No. Rujukan tidak boleh melebihi 100 aksara.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return ['start' => $start, 'end' => $end, 'contractor' => $contractor, 'value' => number_format((float) $value, 2, '.', ''), 'reference' => $reference !== '' ? $reference : null];
    }

    /**
     * KP1 (K1, K6): simpan maklumat kontrak dan tetapkan Tempoh Projek = Tarikh SST hingga Tarikh Tamat Kontrak.
     * Perubahan Tarikh Mula / Tamat Projek direkodkan dalam sejarah pindaan jadual.
     */
    private function recordContract(Project $project, User $actor, Carbon $sstDate, array $contract): void
    {
        $justification = sprintf('Tempoh Projek ditetapkan mengikut SST: Tarikh SST %s hingga Tarikh Tamat Kontrak %s.',
            $sstDate->format('d/m/Y'), $contract['end']->format('d/m/Y'));
        $batch = (string) \Illuminate\Support\Str::uuid();

        foreach ([
            [\App\Enums\ScheduleField::PlannedStartDate, 'planned_start_date', $sstDate],
            [\App\Enums\ScheduleField::PlannedEndDate, 'planned_end_date', $contract['end']],
        ] as [$field, $column, $new]) {
            if ($project->{$column} === null || ! $project->{$column}->isSameDay($new)) {
                \App\Models\ProjectScheduleChange::create([
                    'batch_uuid' => $batch,
                    'project_id' => $project->id,
                    'project_progress_activity_id' => null,
                    'field' => $field,
                    'old_value' => $project->{$column},
                    'new_value' => $new,
                    'justification' => $justification,
                    'changed_by' => $actor->id,
                ]);
            }
        }

        $project->update([
            'sst_date' => $sstDate,
            'start_date' => $contract['start'],
            'end_date' => $contract['end'],
            'contractor_name' => $contract['contractor'],
            'actual_cost' => $contract['value'],
            'contract_reference' => $contract['reference'],
            'contract_recorded_at' => now(),
            'contract_recorded_by' => $actor->id,
            'planned_start_date' => $sstDate,
            'planned_end_date' => $contract['end'],
        ]);
    }

    private function remarks(?string $remarks, bool $required): ?string
    {
        $remarks = trim((string) $remarks);

        if ($required && $remarks === '') {
            throw ValidationException::withMessages(['remarks' => 'Catatan wajib diisi apabila tanda siap dibatalkan.']);
        }
        if (mb_strlen($remarks) > 2000) {
            throw ValidationException::withMessages(['remarks' => 'Catatan tidak boleh melebihi 2000 aksara.']);
        }

        return $remarks !== '' ? $remarks : null;
    }

    private function date(?string $value): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        $date = Carbon::createFromFormat('!Y-m-d', $value);

        return $date && $date->format('Y-m-d') === $value ? $date : null;
    }
}
