<?php

namespace App\Services\LegacyImport;

use App\Enums\ActivityKind;
use App\Enums\ApplicationDecision as Decision;
use App\Enums\ApplicationStatus;
use App\Enums\DecisionStage;
use App\Enums\OfficerRole;
use App\Enums\ProjectSource;
use App\Enums\ProjectStatus;
use App\Models\Agency;
use App\Models\Application;
use App\Models\ApplicationDecision;
use App\Models\ApplicationDetail;
use App\Models\ApplicationOfficer;
use App\Models\LegacyApplicationDecision;
use App\Models\ProcurementType;
use App\Models\ProgressTemplate;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\ProjectPhase;
use App\Models\ProjectProgressActivity;
use App\Services\ProgressCalculator;
use App\Support\LegacyText;
use App\Support\RichText;
use Carbon\Carbon;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * BP2 (Bank Projek): import data SPPICT v1 daripada pangkalan data perantaraan (sambungan `sppict_v1`) ke jadual
 * v2 dengan source = V1 (keputusan BP-1). Peraturan: laporan BP0 / BP1 dan keputusan BP-1 hingga BP-17.
 *
 * - Hanya permohonan yang dihantar (Draf diabaikan, BP-5). Rujukan v2: SPPICTv1/{tahun}/{id 4 digit}.
 * - Tahun = Tahun Mesyuarat JTICT (BP-10). Agensi melalui jadual padanan yang disahkan Urus Setia (BP-12).
 * - Keputusan terkini Setuju -> Lulus; Kaji Semula -> Kaji Semula; Tidak Setuju -> Tidak Lulus;
 *   Batal -> "Dibatalkan (v1)" tanpa keputusan v2 (BP-11); tiada / "-" -> Tiada Keputusan. Sejarah v1 penuh
 *   disimpan dalam legacy_application_decisions.
 * - Pegawai: pegawai dalam permohonan, atau pendaftar jika tiada (BP-13): nama, telefon, e-mel (BP-4). No. KP
 *   hanya untuk padanan e-mel dan tidak disimpan.
 * - Projek: Lulus 2019–2022 = Rekod Sejarah; Lulus 2023+ dengan kemajuan = Selesai (status pengesahan v1, BP-16)
 *   atau Dalam Pelaksanaan; Lulus 2023+ tanpa kemajuan = tiada projek (Belum Dimulakan Pemantauan, BP-17);
 *   Dibatalkan dengan rekod kemajuan = Ditutup tanpa siap (BP-11).
 * - Boleh diulang: permohonan dengan legacy_id sedia ada dilangkau. Setiap permohonan dalam transaksi sendiri.
 *   Mod dry-run menjalankan semua langkah dalam satu transaksi, kemudian membatalkannya.
 */
class SppictV1Importer
{
    /** Tahun terakhir yang dikira Rekod Sejarah (keputusan pemilik). */
    public const HISTORICAL_UNTIL = 2022;

    /**
     * Pembetulan Jenis Perolehan v1 bagi permohonan tertentu (id_permohonan_projek => id_jenis_perolehan v1).
     * V1-294: Jenis Perolehan direkod "Bermasa" (2) tetapi semua aktiviti siap ialah aktiviti "Tak Bermasa" (1);
     * diimport sebagai Tak Bermasa (keputusan pemilik 24/11/2026, laporan BP4 §6).
     */
    public const TYPE_OVERRIDES = [294 => 1];

    private const STATUS_SETUJU = 1;
    private const STATUS_TIDAK_SETUJU = 2;
    private const STATUS_KAJI_SEMULA = 3;
    private const STATUS_BATAL = 4;

    /** Indikator v1 Pembangunan Aplikasi (lama): UAT = 29, PAT = 30; gabungan UAT/PAT = 42 (BP-15). */
    private const D_UAT = 29;
    private const D_PAT = 30;
    private const D_UAT_PAT = 42;

    /** Jadual tarikh aktiviti v1 => kolum tarikh (null = tiada tarikh; guna tarikh rekod dicipta sebagai anggaran, BP-7). */
    private const DATE_TABLES = [
        'indikator_penyediaan_dokumen' => null,
        'indikator_perolehan' => 'tarikh_tutup_iklan',
        'indikator_sst' => 'tarikh_sst',
        'indikator_kickoff' => 'tarikh_kickoff',
        'indikator_dokumen_kontrak' => 'tarikh_tandatangan',
        'indikator_penghantaran' => 'tarikh_penghantaran_selesai',
        'indikator_uat' => 'tarikh_uat',
        'indikator_pat' => 'tarikh_pat',
        'indikator_fat' => 'tarikh_fat',
        'indikator_latihan' => 'tarikh_latihan',
        'indikator_akuan' => 'tarikh_akuan',
    ];

    private ConnectionInterface $v1;

    private ImportReport $report;

    /** @var array<int, string> id_jabatan => kod agensi v2 (disahkan) */
    private array $agencyCodes = [];

    /** @var array<int, string> id_kategori_projek => kod kategori projek v2 */
    private array $categoryCodes = [];

    /** @var array<int, array{template: string, procurement: string, name: string}> id_jenis_perolehan => templat, kod jenis perolehan v2 & nama v1 */
    private array $types = [];

    /** @var array<int, array{template: string, sequence: ?int}> id_indikator => aktiviti templat v2 */
    private array $indicators = [];

    /** @var array<string, array<int, array{date: ?string, estimated: bool}>> "kemajuan:indikator" => tarikh */
    private array $activityDates = [];

    /** @var array<int, array<string, mixed>> cache master v2 */
    private array $agencies = [];

    private array $projectCategories = [];

    private array $procurementTypes = [];

    private array $templates = [];

    public function __construct(private string $mappingDirectory, string $connection = 'sppict_v1')
    {
        $this->v1 = DB::connection($connection);
    }

    /**
     * Semakan sebelum import: jadual padanan lengkap dan merujuk master v2 yang wujud.
     *
     * @return list<string> ralat (kosong = boleh diimport)
     */
    public function preflight(): array
    {
        $errors = [];
        $this->loadMappings($errors);
        $this->loadMasters();

        $usedJabatan = $this->v1->table('permohonan_projek')->where('id_status_hantar', 2)->distinct()->pluck('id_jabatan')->map(fn ($id) => (int) $id);
        $names = $this->v1->table('jabatan')->pluck('jabatan', 'id_jabatan');

        foreach ($usedJabatan as $id) {
            $code = $this->agencyCodes[$id] ?? null;
            if ($code === null) {
                $errors[] = "Jabatan v1 #{$id} ({$names[$id]}) belum dipadankan atau belum disahkan dalam 01-jabatan-agensi.csv.";
            } elseif (! isset($this->agencies[$code])) {
                $errors[] = "Kod agensi v2 '{$code}' bagi jabatan v1 #{$id} ({$names[$id]}) tidak wujud dalam v2.";
            }
        }

        foreach (array_unique($this->categoryCodes) as $code) {
            if (! isset($this->projectCategories[$code])) {
                $errors[] = "Kod kategori projek v2 '{$code}' (02-kategori-projek.csv) tidak wujud.";
            }
        }

        foreach ($this->types as $id => $type) {
            if (! isset($this->templates[$type['template']])) {
                $errors[] = "Templat v2 '{$type['template']}' bagi jenis perolehan v1 #{$id} tiada atau tidak aktif.";
            }
            if (! isset($this->procurementTypes[$type['procurement']])) {
                $errors[] = "Kod Jenis Perolehan v2 '{$type['procurement']}' bagi jenis perolehan v1 #{$id} tidak wujud.";
            }
        }

        return $errors;
    }

    public function run(bool $dryRun): ImportReport
    {
        $this->report = new ImportReport($dryRun);
        $errors = $this->preflight();

        if ($errors !== [] && ! $dryRun) {
            throw new RuntimeException("Import dihentikan: jadual padanan belum lengkap.\n- " . implode("\n- ", $errors));
        }
        foreach ($errors as $error) {
            $this->report->warn('padanan', $error);
        }

        $this->loadActivityDates();

        $applications = $this->v1->table('permohonan_projek')->where('id_status_hantar', 2)->orderBy('id_permohonan_projek')->get();
        $this->report->count('draf_diabaikan', $this->v1->table('permohonan_projek')->where('id_status_hantar', '<>', 2)->count());

        $auditables = [Application::class, ApplicationDetail::class, ApplicationOfficer::class, Project::class, ProjectPhase::class, ProjectProgressActivity::class];
        foreach ($auditables as $model) {
            $model::disableAuditing();
        }

        if ($dryRun) {
            DB::beginTransaction();
        }

        try {
            foreach ($applications as $row) {
                $this->importApplication($row, $dryRun);
            }
        } finally {
            if ($dryRun) {
                DB::rollBack();
            }
            foreach ($auditables as $model) {
                $model::enableAuditing();
            }
        }

        $orphans = $this->v1->table('kemajuan_projek as k')
            ->leftJoin('permohonan_projek as p', 'p.id_permohonan_projek', '=', 'k.id_permohonan_projek')
            ->whereNull('p.id_permohonan_projek')->count();
        if ($orphans > 0) {
            $this->report->warn('kemajuan', "{$orphans} rekod kemajuan v1 tanpa permohonan diabaikan.");
        }

        return $this->report;
    }

    // --- SATU PERMOHONAN ---

    private function importApplication(object $row, bool $dryRun): void
    {
        $id = (int) $row->id_permohonan_projek;

        if (Application::withTrashed()->where('legacy_id', $id)->exists()) {
            $this->report->count('sudah_diimport');

            return;
        }

        $agencyCode = $this->agencyCodes[(int) $row->id_jabatan] ?? null;
        $agency = $agencyCode ? ($this->agencies[$agencyCode] ?? null) : null;
        if ($agency === null) {
            $this->report->count('gagal');
            $this->report->warn('agensi', "v1#{$id}: jabatan v1 #{$row->id_jabatan} tiada padanan agensi; tidak diimport.");

            return;
        }

        $work = function () use ($row, $id, $agency): void {
            $meeting = $this->meeting($id);
            $year = $meeting?->tahun_mesyuarat ? (int) $meeting->tahun_mesyuarat : (int) Carbon::parse($row->date_hantar ?: $row->date_create)->year;
            $decisions = $this->v1->table('kelulusan_projek')->where('id_permohonan_projek', $id)->orderBy('id_kelulusan_projek')->get();
            $final = $decisions->last();
            $finalStatus = $final ? (int) $final->id_status_kelulusan : null;
            $progress = $this->v1->table('kemajuan_projek')->where('id_permohonan_projek', $id)->first();
            if ($progress && isset(self::TYPE_OVERRIDES[$id]) && (int) $progress->id_jenis_perolehan !== self::TYPE_OVERRIDES[$id]) {
                $progress->original_type_id = (int) $progress->id_jenis_perolehan;
                $progress->id_jenis_perolehan = self::TYPE_OVERRIDES[$id];
                $this->report->count('jenis_perolehan_dibetulkan');
            }
            $type = $progress ? ($this->types[(int) $progress->id_jenis_perolehan] ?? null) : null;

            $application = $this->createApplication($row, $id, $year, $meeting, $agency, $finalStatus, $type);
            $this->createDetails($application, $id, (float) $row->kos);
            $this->createLegacyDecisions($application, $decisions);
            $this->createDecision($application, $decisions, $finalStatus);
            $this->createOfficer($application, $row, $agency);

            $project = $this->createProject($application, $row, $year, $finalStatus, $progress, $type, $decisions);

            $this->report->count('permohonan');
            $this->report->count('tahun_' . $year);
            $this->report->count('keputusan_' . match ($finalStatus) {
                self::STATUS_SETUJU => 'lulus',
                self::STATUS_TIDAK_SETUJU => 'tidak_lulus',
                self::STATUS_KAJI_SEMULA => 'kaji_semula',
                self::STATUS_BATAL => 'dibatalkan',
                default => 'tiada',
            });
            $this->report->count($project ? 'projek_' . strtolower($project->status->value) : ($finalStatus === self::STATUS_SETUJU && $year > self::HISTORICAL_UNTIL ? 'belum_dimulakan_pemantauan' : 'tiada_projek'));
        };

        try {
            $dryRun ? $work() : DB::transaction($work);
        } catch (Throwable $e) {
            $this->report->count('gagal');
            $this->report->warn('ralat', "v1#{$id}: " . $e->getMessage());
        }
    }

    private function createApplication(object $row, int $id, int $year, ?object $meeting, Agency $agency, ?int $finalStatus, ?array $type): Application
    {
        foreach (['nama_projek', 'objektif', 'skop'] as $field) {
            if (LegacyText::hasMojibake($row->{$field})) {
                $this->report->count('teks_dibaiki');
            }
        }

        $months = LegacyText::months($row->bil_bulan);
        if ($months === null && trim((string) $row->bil_bulan) !== '') {
            $this->report->warn('tempoh', "v1#{$id}: tempoh '{$row->bil_bulan}' tidak dapat ditafsir.");
        }

        $procurement = $type ? $this->procurementTypes[$type['procurement']] ?? null : null;
        $submittedAt = $this->dateTime($row->date_hantar) ?? $this->dateTime($row->date_create) ?? now();

        $application = new Application();
        $application->forceFill([
            'reference_number' => sprintf('SPPICTv1/%d/%04d', $year, $id),
            'agency_id' => $agency->id,
            'applicant_id' => null,
            'title' => mb_substr(LegacyText::line($row->nama_projek), 0, 255),
            'objectives' => RichText::clean(LegacyText::fix($row->objektif)),
            'project_scope' => filled($row->skop) ? RichText::clean(LegacyText::fix($row->skop)) : null,
            'procurement_type_id' => $procurement?->id,
            'procurement_type' => $procurement?->name,
            'estimated_cost' => $row->kos,
            'total_cost' => $row->kos,
            'expected_duration_months' => $months,
            'outcome_code' => filled($row->kelulusan) ? mb_substr(LegacyText::line($row->kelulusan), 0, 255) : null,
            'status' => ApplicationStatus::Closed->value,
            'source' => ProjectSource::V1->value,
            'legacy_id' => $id,
            'legacy_year' => $year,
            'legacy_outcome' => match ($finalStatus) {
                self::STATUS_BATAL => Application::LEGACY_OUTCOME_CANCELLED,
                self::STATUS_SETUJU, self::STATUS_TIDAK_SETUJU, self::STATUS_KAJI_SEMULA => null,
                default => Application::LEGACY_OUTCOME_NO_DECISION,
            },
            'legacy_meeting' => $meeting ? trim("{$meeting->singkatan} Bil {$meeting->bil_mesyuarat}/{$meeting->tahun_mesyuarat}") : null,
            'legacy_meeting_date' => $meeting ? $this->date($meeting->tarikh_mesyuarat) : null,
            'legacy_funding_source' => filled(trim((string) $row->sumber_peruntukan)) ? mb_substr(LegacyText::line($row->sumber_peruntukan), 0, 255) : null,
            'created_at' => $submittedAt,
            'updated_at' => $this->dateTime($row->date_update) ?? $submittedAt,
        ]);
        $application->timestamps = false;   // kekalkan tarikh v1 (created_at = tarikh dihantar)
        $application->save();
        $application->timestamps = true;    // tanpa ini created_at tidak di-cast sebagai tarikh

        return $application;
    }

    private function createDetails(Application $application, int $id, float $cost): void
    {
        $rows = $this->v1->table('perincian_projek')->where('id_permohonan_projek', $id)->orderBy('id_perincian_projek')->get();
        $sum = 0.0;

        foreach ($rows as $row) {
            $code = $this->categoryCodes[(int) $row->id_kategori_projek] ?? null;
            $category = $code ? ($this->projectCategories[$code] ?? null) : null;
            if ($category === null) {
                $this->report->warn('perincian', "v1#{$id}: baris perincian #{$row->id_perincian_projek} tanpa kategori sah; disimpan sebagai 'Tidak dinyatakan'.");
            }
            if (LegacyText::hasMojibake($row->spesifikasi_teknikal)) {
                $this->report->count('teks_dibaiki');
            }

            $application->details()->create([
                'project_category_id' => $category?->id,
                'item_category' => $category?->name ?? 'Tidak dinyatakan',
                'technical_specifications' => LegacyText::toPlain($row->spesifikasi_teknikal),
                'unit_quantity' => (int) $row->jumlah_diperlukan,
                'unit_cost' => $row->kos_seunit,
                'total_cost' => $row->jumlah_kos,
            ]);
            $sum += (float) $row->jumlah_kos;
        }

        if ($rows->isNotEmpty() && abs($sum - $cost) > 1) {
            $this->report->warn('kos', sprintf('v1#%d: jumlah perincian RM%s berbeza daripada kos permohonan RM%s; kos permohonan dikekalkan.', $id, number_format($sum, 2), number_format($cost, 2)));
        }
        $this->report->count('perincian', $rows->count());
    }

    private function createLegacyDecisions(Application $application, Collection $decisions): void
    {
        $statuses = $this->v1->table('status_kelulusan')->pluck('status_kelulusan', 'id_status_kelulusan');
        $previous = null;

        foreach ($decisions->values() as $index => $row) {
            $date = $this->date($row->tarikh_kelulusan);
            if ($previous && $date && $previous > $date) {
                $this->report->warn('keputusan', "v1#{$application->legacy_id}: tarikh keputusan ke-" . ($index + 1) . " lebih awal daripada keputusan sebelumnya.");
            }
            $previous = $date ?? $previous;

            if (LegacyText::hasMojibake($row->ulasan_kelulusan)) {
                $this->report->count('teks_dibaiki');
            }

            LegacyApplicationDecision::create([
                'application_id' => $application->id,
                'sequence' => $index + 1,
                'stage' => (int) $row->id_peringkat_kelulusan === 2 ? 'JPICTNS' : 'JTICTNS',
                'status' => (string) ($statuses[$row->id_status_kelulusan] ?? '-'),
                'cancelled_flag' => (int) $row->id_batal === self::STATUS_BATAL,
                'remarks' => LegacyText::toPlain($row->ulasan_kelulusan) ?: null,
                'decision_date' => $date,
                'legacy_id' => $row->id_kelulusan_projek,
            ]);
        }
    }

    /**
     * Keputusan berkesan dalam application_decisions (supaya kelayakan Lulus JTICT dan statistik v2 berfungsi).
     * Dibatalkan / tiada keputusan: tiada rekod (BP-11).
     */
    private function createDecision(Application $application, Collection $decisions, ?int $finalStatus): void
    {
        $decision = match ($finalStatus) {
            self::STATUS_SETUJU => Decision::Approved,
            self::STATUS_KAJI_SEMULA => Decision::Review,
            self::STATUS_TIDAK_SETUJU => Decision::NotApproved,
            default => null,
        };
        if ($decision === null) {
            return;
        }

        // Keputusan JTICTNS terkini dengan status akhir (JPICTNS direkod pada projek).
        $source = $decisions->filter(fn ($row) => (int) $row->id_peringkat_kelulusan !== 2 && (int) $row->id_status_kelulusan === $finalStatus)->last()
            ?? $decisions->last();

        $record = new ApplicationDecision([
            'application_id' => $application->id,
            'stage' => DecisionStage::Jtict,
            'decision' => $decision,
            'from_status' => ApplicationStatus::InJtict->value,
            'to_status' => ApplicationStatus::Closed->value,
            'remarks' => LegacyText::toPlain($source->ulasan_kelulusan) ?: null,
            'decision_date' => $this->date($source->tarikh_kelulusan) ?? $application->created_at,
            'decided_by' => null,
        ]);
        $record->created_at = $this->dateTime($source->date_create) ?? now();
        $record->save();
    }

    private function createOfficer(Application $application, object $row, Agency $agency): void
    {
        $hasOfficer = filled(trim((string) $row->nama_pegawai));
        $profile = $this->profile($hasOfficer ? $row->nokp_pegawai : $row->id_create);

        $name = $hasOfficer ? $row->nama_pegawai : $profile?->nama;
        if (! filled(trim((string) $name))) {
            $this->report->warn('pegawai', "v1#{$application->legacy_id}: tiada nama pegawai atau pendaftar.");

            return;
        }

        $email = $profile?->emel;
        if (! filled($email)) {
            $this->report->count('pegawai_tanpa_emel');
        }

        $application->officers()->create([
            'user_id' => null,
            'role' => OfficerRole::Primary,
            'agency_id' => $agency->id,
            'name' => mb_substr(LegacyText::line($name), 0, 255),
            'position' => $profile?->jawatan ? mb_substr(LegacyText::line($profile->jawatan), 0, 255) : null,
            'grade' => $profile?->gred,
            'email' => filled($email) ? trim($email) : null,
            'phone' => trim((string) ($hasOfficer ? $row->notel_pegawai : ($profile?->notelhp ?: $profile?->notelp))) ?: null,
            'started_at' => $application->created_at?->toDateString(),
            // Label paparan: sumber maklumat pegawai v1 (BP-13). No. KP tidak disimpan.
            'handover_remarks' => $hasOfficer ? 'Pegawai SPPICT v1' : 'Pendaftar SPPICT v1',
        ]);
        $this->report->count($hasOfficer ? 'pegawai_v1' : 'pegawai_pendaftar_v1');
    }

    private function createProject(Application $application, object $row, int $year, ?int $finalStatus, ?object $progress, ?array $type, Collection $decisions): ?Project
    {
        $approved = $finalStatus === self::STATUS_SETUJU;
        $cancelled = $finalStatus === self::STATUS_BATAL;

        $status = match (true) {
            $approved && $year <= self::HISTORICAL_UNTIL => ProjectStatus::Historical,
            $approved && $progress === null => null,                                   // BP-17: Belum Dimulakan Pemantauan
            $approved && (int) $row->id_status_kemajuan_projek === 1 => ProjectStatus::Completed,   // BP-16
            $approved => ProjectStatus::InProgress,
            $cancelled && $progress !== null => ProjectStatus::Closed,                 // BP-11 kumpulan A
            default => null,
        };
        if ($status === null) {
            return null;
        }

        $template = $type ? ($this->templates[$type['template']] ?? null) : null;
        $kemajuanId = $progress ? (int) $progress->id_kemajuan_projek : null;
        $sst = $kemajuanId ? $this->v1->table('indikator_sst')->where('id_kemajuan_projek', $kemajuanId)->orderByDesc('id_indikator_sst')->first() : null;
        $jpict = $decisions->filter(fn ($d) => (int) $d->id_peringkat_kelulusan === 2 && (int) $d->id_status_kelulusan === self::STATUS_SETUJU)->last();

        $project = new Project();
        $project->forceFill([
            'application_id' => $application->id,
            'agency_id' => $application->agency_id,
            'progress_template_id' => $template?->id,
            'is_phased' => false,
            'source' => ProjectSource::V1,
            'legacy_reference' => 'V1-' . $application->legacy_id,
            'status' => $status,
            'contractor_name' => $sst ? mb_substr(LegacyText::line($sst->nama_syarikat), 0, 255) : null,
            'actual_cost' => $sst && (float) $sst->kos_projek > 0 ? $sst->kos_projek : null,
            'start_date' => $sst ? $this->date($sst->tarikh_mula_projek) : null,
            'end_date' => $sst ? $this->date($sst->tarikh_tamat_projek) : null,
            // KP1 (K10): Tarikh SST v1; Tempoh Projek bagi projek masih berjalan = Tarikh SST hingga Tarikh Tamat
            // Kontrak (K1, K6). Tanpa Tarikh SST, tarikh mula kontrak menjadi cadangan awal (pegawai v2 meminda).
            'sst_date' => $sst ? $this->date($sst->tarikh_sst) : null,
            'planned_start_date' => $status === ProjectStatus::InProgress && $sst ? ($this->date($sst->tarikh_sst) ?? $this->date($sst->tarikh_mula_projek)) : null,
            'planned_end_date' => $status === ProjectStatus::InProgress && $sst ? $this->date($sst->tarikh_tamat_projek) : null,
            'started_at' => $progress ? ($this->dateTime($progress->date_create) ?? $application->created_at) : null,
            'jpict_approved_at' => $jpict ? $this->date($jpict->tarikh_kelulusan) : null,
            'jpict_reference' => $jpict && (int) $jpict->bil_jpictns > 0 ? "JPICTNS Bil {$jpict->bil_jpictns}/{$jpict->tahun_jpictns}" : null,
        ]);
        $project->save();

        $notes = [];
        $latestDate = null;

        if ($template && $kemajuanId) {
            [$notes, $latestDate] = $this->createActivities($project, $template, $kemajuanId, (int) $progress->id_jenis_perolehan, $type['template']);
        } elseif ($kemajuanId && ! $template) {
            $this->report->warn('templat', "v1#{$application->legacy_id}: jenis perolehan v1 #{$progress->id_jenis_perolehan} tiada templat; aktiviti tidak diimport.");
        }

        if (isset($progress->original_type_id)) {
            $from = $this->types[$progress->original_type_id]['name'] ?? "#{$progress->original_type_id}";
            $to = $this->types[(int) $progress->id_jenis_perolehan]['name'] ?? "#{$progress->id_jenis_perolehan}";
            $notes[] = "Jenis Perolehan dibetulkan semasa import: {$from} kepada {$to}, kerana aktiviti v1 direkod di bawah {$to}.";
        }

        if ($sst && filled($sst->tempoh_kontrak)) {
            $notes[] = 'Tempoh kontrak (SST v1): ' . LegacyText::line($sst->tempoh_kontrak);
        }

        $updates = ['legacy_notes' => $notes !== [] ? implode("\n", $notes) : null];
        if ($status === ProjectStatus::Completed) {
            $updates += [
                'is_completed' => true,
                'actual_completion_date' => $latestDate,
                'closed_at' => $this->dateTime($row->date_sah_status_kemajuan_projek) ?? ($latestDate ? Carbon::parse($latestDate) : null),
            ];
        }
        if ($status === ProjectStatus::Closed) {
            $cancel = $decisions->last();
            $updates += [
                'closed_at' => $this->dateTime($cancel?->date_create) ?? ($this->date($cancel?->tarikh_kelulusan) ? Carbon::parse($this->date($cancel->tarikh_kelulusan)) : null),
                'closure_remarks' => trim('Dibatalkan dalam SPPICT v1. ' . LegacyText::toPlain($cancel?->ulasan_kelulusan)),
            ];
        }
        $project->forceFill($updates)->save();

        app(ProgressCalculator::class)->refresh($project->fresh());

        return $project;
    }

    /**
     * Satu fasa dengan semua aktiviti templat; tanda siap mengikut rekod v1 (indikator_detail) dan tarikh v1.
     *
     * @return array{0: list<string>, 1: ?string} catatan projek, tarikh siap terkemudian
     */
    private function createActivities(Project $project, ProgressTemplate $template, int $kemajuanId, int $typeId, string $templateCode): array
    {
        $done = $this->v1->table('indikator_detail')->where('id_kemajuan_projek', $kemajuanId)->get()->keyBy(fn ($d) => (int) $d->id_indikator);
        $notes = [];
        $latest = null;

        // Rekod aktiviti v1 yang tidak dapat dipetakan
        foreach ($done as $indicatorId => $detail) {
            $mapping = $this->indicators[$indicatorId] ?? null;
            if ($mapping === null || $mapping['template'] !== $templateCode) {
                $this->report->count('aktiviti_tidak_sepadan');
                $this->report->warn('aktiviti', "Projek {$project->legacy_reference}: rekod aktiviti v1 indikator #{$indicatorId} bukan daripada jenis perolehan projek; diabaikan.");
            } elseif ($mapping['sequence'] === null) {
                // BP-14: contoh Akuan Siap Kerja templat B (tiada dalam templat v2)
                $date = $this->activityDates["{$kemajuanId}:{$indicatorId}"]['date'] ?? null;
                $notes[] = sprintf('%s (SPPICT v1): %s', $mapping['name'], $date ? Carbon::parse($date)->format('d/m/Y') : 'ditanda siap');
            }
        }

        $phase = ProjectPhase::create(['project_id' => $project->id, 'phase_number' => 1]);
        $anyCompleted = false;
        $extraDetails = $this->legacyActivityDetails($kemajuanId); // KP1 (K11)

        foreach ($template->activities as $activity) {
            $mapped = collect($this->indicators)->filter(fn ($m) => $m['template'] === $templateCode && $m['sequence'] === $activity->sequence)->keys()->all();

            // BP-15: UAT/PAT templat D: siap jika PAT (lama) atau UAT/PAT gabungan direkod.
            $isUatPat = $templateCode === 'D' && array_intersect([self::D_UAT, self::D_PAT, self::D_UAT_PAT], $mapped) !== [];
            $sources = $isUatPat ? [self::D_PAT, self::D_UAT_PAT] : $mapped;
            $completed = collect($sources)->contains(fn ($id) => $done->has($id));

            $date = null;
            $estimated = false;
            if ($completed) {
                $candidates = $isUatPat ? [self::D_UAT, self::D_PAT, self::D_UAT_PAT] : $sources;
                foreach ($candidates as $id) {
                    $found = $this->activityDates["{$kemajuanId}:{$id}"] ?? null;
                    if ($found && $found['date'] && ($date === null || $found['date'] > $date)) {
                        [$date, $estimated] = [$found['date'], $found['estimated']];
                    }
                }
                if ($date === null) {
                    // Tiada rekod tarikh: tarikh rekod "aktiviti ditanda" dicipta sebagai anggaran (BP-7).
                    $detail = collect($sources)->map(fn ($id) => $done->get($id))->filter()->first();
                    [$date, $estimated] = [$this->date($detail?->date_create), true];
                    $this->report->count('tarikh_anggaran');
                } elseif ($estimated) {
                    $this->report->count('tarikh_anggaran');
                }
                $latest = $date && ($latest === null || $date > $latest) ? $date : $latest;
                $anyCompleted = true;
            }

            if ($isUatPat && $done->has(self::D_UAT) && ! $done->has(self::D_PAT) && ! $done->has(self::D_UAT_PAT)) {
                $uatDate = $this->activityDates["{$kemajuanId}:" . self::D_UAT]['date'] ?? null;
                $notes[] = 'UAT (SPPICT v1, tanpa PAT): ' . ($uatDate ? Carbon::parse($uatDate)->format('d/m/Y') : 'ditanda siap');
            }

            $kind = $activity->kind ?? ActivityKind::fromName($activity->name);
            $activityDetails = $kind ? ($extraDetails[$kind->value] ?? []) : [];
            if ($kind) {
                unset($extraDetails[$kind->value]);
            }

            ProjectProgressActivity::create([
                'project_id' => $project->id,
                'project_phase_id' => $phase->id,
                'progress_template_activity_id' => $activity->id,
                'sequence' => $activity->sequence,
                'name' => $activity->name,
                'kind' => $kind,                                   // KP1
                'details' => $activityDetails !== [] ? $activityDetails : null, // KP1 (K11)
                'weight' => $activity->weight,
                'requires_document' => $activity->requires_document,
                'document_label' => $activity->document_label,
                'target_date' => null,
                'is_completed' => $completed,
                'actual_completion_date' => $completed ? $date : null,
                'completion_date_estimated' => $completed && $estimated,
                'completed_at' => $completed && $date ? Carbon::parse($date) : null,
            ]);
            $this->report->count('aktiviti', 1);
        }

        // KP1 (K11): butiran tambahan v1 tanpa aktiviti sepadan dalam templat kekal sebagai catatan.
        foreach ($extraDetails as $kindValue => $values) {
            foreach ($values as $key => $value) {
                [$label, $type] = ActivityKind::from($kindValue)->detailFields()[$key];
                $notes[] = $label . ' (SPPICT v1): ' . ($type === 'date' ? Carbon::parse($value)->format('d/m/Y') : $value);
            }
        }

        if ($anyCompleted) {
            $project->forceFill(['structure_locked_at' => $project->started_at ?? now()])->save();
        }

        return [$notes, $latest];
    }

    /**
     * KP1 (K11): maklumat tambahan aktiviti daripada jadual indikator v1, dikumpul ikut jenis aktiviti v2.
     *
     * @return array<string, array<string, string>>  [ActivityKind value => [kunci => nilai]]
     */
    public function legacyActivityDetails(int $kemajuanId): array
    {
        $sources = [
            [ActivityKind::Procurement, 'indikator_perolehan', 'tarikh_mula_iklan', 'advert_start_date'],
            [ActivityKind::Procurement, 'indikator_perolehan', 'tarikh_tutup_iklan', 'advert_end_date'],
            [ActivityKind::ContractDocument, 'indikator_dokumen_kontrak', 'tarikh_duti_setem', 'stamp_duty_date'],
            [ActivityKind::Training, 'indikator_latihan', 'tempat_latihan', 'training_venue'],
        ];

        $details = [];
        foreach ($sources as [$kind, $table, $column, $key]) {
            $value = $this->v1->table($table)->where('id_kemajuan_projek', $kemajuanId)->value($column);
            if (! filled($value) || $value === '0000-00-00') {
                continue;
            }

            $type = $kind->detailFields()[$key][1];
            $details[$kind->value][$key] = $type === 'date' ? ($this->date($value) ?? null) : mb_substr(LegacyText::line($value), 0, 255);
        }

        return array_filter(array_map(fn ($values) => array_filter($values), $details));
    }

    /** KP1 (K10): Tarikh SST v1 (indikator_sst terkini). */
    public function legacySstDate(int $kemajuanId): ?string
    {
        $sst = $this->v1->table('indikator_sst')->where('id_kemajuan_projek', $kemajuanId)->orderByDesc('id_indikator_sst')->first();

        return $sst ? $this->date($sst->tarikh_sst) : null;
    }

    // --- DATA RUJUKAN ---

    private function meeting(int $id): ?object
    {
        return $this->v1->table('mesyuarat_permohonan as mp')
            ->join('mesyuarat as m', 'm.id_mesyuarat', '=', 'mp.id_mesyuarat')
            ->leftJoin('kategori_mesyuarat as k', 'k.id_kategori_mesyuarat', '=', 'm.id_kategori_mesyuarat')
            ->where('mp.id_permohonan_projek', $id)
            ->select('m.tahun_mesyuarat', 'm.bil_mesyuarat', 'm.tarikh_mesyuarat', 'k.singkatan')
            ->first();
    }

    /**
     * Profil v1 (nama, telefon, e-mel, jawatan, gred) melalui No. KP. No. KP tidak dikembalikan atau disimpan.
     */
    private function profile(?string $nokp): ?object
    {
        if (! filled($nokp)) {
            return null;
        }

        return $this->v1->table('profil as f')
            ->leftJoin('profil_perkhidmatan as s', 's.id_profil', '=', 'f.id_profil')
            ->leftJoin('jawatan as j', 'j.id_jawatan', '=', 's.id_jawatan')
            ->leftJoin('gred as g', 'g.id_gred', '=', 's.id_gred')
            ->where('f.nokp', $nokp)
            ->orderByDesc('s.id_profil_perkhidmatan')
            ->select('f.nama', 'f.notelhp', 's.notelp', 's.emel', 'j.jawatan', 'g.gred')
            ->first();
    }

    private function loadActivityDates(): void
    {
        $this->activityDates = [];

        foreach (self::DATE_TABLES as $table => $column) {
            $columns = ['id_kemajuan_projek', 'id_indikator', 'date_create'];
            if ($column) {
                $columns[] = $column;
            }

            foreach ($this->v1->table($table)->get($columns) as $row) {
                $date = $column ? $this->date($row->{$column}) : null;
                $this->activityDates["{$row->id_kemajuan_projek}:{$row->id_indikator}"] = $date
                    ? ['date' => $date, 'estimated' => false]
                    : ['date' => $this->date($row->date_create), 'estimated' => true];
            }
        }
    }

    private function loadMasters(): void
    {
        $this->agencies = Agency::query()->get()->keyBy('code')->all();
        $this->projectCategories = ProjectCategory::query()->get()->keyBy('code')->all();
        $this->procurementTypes = ProcurementType::query()->get()->keyBy('code')->all();
        $this->templates = [];
        foreach (array_unique(array_column($this->types, 'template')) as $code) {
            $template = ProgressTemplate::active()->where('code', $code)->orderByDesc('version')->with('activities')->first();
            if ($template) {
                $this->templates[$code] = $template;
            }
        }
    }

    /**
     * @param  list<string>  $errors
     */
    private function loadMappings(array &$errors): void
    {
        $this->agencyCodes = [];
        foreach ($this->csv('01-jabatan-agensi.csv', $errors) as $row) {
            // Lajur kod: "kod_agensi_v2" (format semasa) atau "kod_agensi_v2_cadangan" (format BP1 awal).
            // Hanya baris dengan lajur "disahkan" = YA digunakan (padanan disahkan Urus Setia, BP-12).
            $code = trim((string) ($row['kod_agensi_v2'] ?? $row['kod_agensi_v2_cadangan'] ?? ''));
            $confirmed = strtoupper(trim((string) ($row['disahkan'] ?? ''))) === 'YA';
            if ($code !== '' && $confirmed) {
                $this->agencyCodes[(int) $row['id_jabatan_v1']] = $code;
            }
        }

        $this->categoryCodes = [];
        foreach ($this->csv('02-kategori-projek.csv', $errors) as $row) {
            $this->categoryCodes[(int) $row['id_kategori_v1']] = trim((string) $row['kod_kategori_v2']);
        }

        $this->types = [];
        foreach ($this->csv('03-jenis-perolehan-templat.csv', $errors) as $row) {
            $this->types[(int) $row['id_jenis_v1']] = ['template' => trim((string) $row['templat_v2']), 'procurement' => trim((string) $row['kod_jenis_perolehan_v2']), 'name' => trim((string) ($row['jenis_v1'] ?? ''))];
        }

        $this->indicators = [];
        foreach ($this->csv('04-indikator-aktiviti.csv', $errors) as $row) {
            $sequence = trim((string) ($row['urutan_aktiviti_v2'] ?? ''));
            $this->indicators[(int) $row['id_indikator_v1']] = [
                'template' => trim((string) $row['templat_v2']),
                'sequence' => $sequence === '' ? null : (int) $sequence,
                'name' => trim((string) $row['indikator_v1']),
            ];
        }
    }

    /**
     * @param  list<string>  $errors
     * @return list<array<string, string>>
     */
    private function csv(string $file, array &$errors): array
    {
        $path = rtrim($this->mappingDirectory, '/\\') . DIRECTORY_SEPARATOR . $file;
        if (! is_file($path)) {
            $errors[] = "Fail padanan {$file} tiada.";

            return [];
        }

        $handle = fopen($path, 'r');
        $header = fgetcsv($handle, null, ',', '"', '');
        // Nama lajur = perkataan pertama tajuk (contoh "status (PADAN / SEMAK / TIADA)" -> "status"); BOM dibuang;
        // huruf kecil supaya tajuk yang disunting dalam Excel (contoh "Disahkan") masih dikenali.
        $header = array_map(fn ($h) => strtolower(trim(explode(' ', preg_replace('/^\xEF\xBB\xBF/', '', trim((string) $h)))[0])), $header ?: []);
        $rows = [];
        while (($line = fgetcsv($handle, null, ',', '"', '')) !== false) {
            if ($line === [null] || $line === []) {
                continue;
            }
            $rows[] = array_combine($header, array_pad(array_slice($line, 0, count($header)), count($header), ''));
        }
        fclose($handle);

        return $rows;
    }

    private function date(mixed $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '' || str_starts_with($value, '0000-00-00')) {
            return null;
        }

        return Carbon::parse($value)->toDateString();
    }

    private function dateTime(mixed $value): ?Carbon
    {
        $value = trim((string) $value);

        return $value === '' || str_starts_with($value, '0000-00-00') ? null : Carbon::parse($value);
    }
}
