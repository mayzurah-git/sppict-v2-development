<?php

namespace Tests\Feature;

use App\Enums\ApplicationDecision as Decision;
use App\Enums\ProjectSource;
use App\Enums\ProjectStatus;
use App\Models\Agency;
use App\Models\Application;
use App\Models\LegacyApplicationDecision;
use App\Models\Project;
use App\Models\User;
use App\Services\LegacyImport\SppictV1Importer;
use App\Support\LegacyText;
use Database\Seeders\ProgressTemplateSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use LogicException;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Tests\Concerns\UsesApplicationMasterData;
use Tests\TestCase;

/**
 * BP2 (Bank Projek): import SPPICT v1 ke v2 (keputusan BP-1 hingga BP-17, laporan BP0 / BP1).
 * Pangkalan data v1 disimulasikan dengan SQLite dalam memori (sambungan `sppict_v1`).
 */
class SppictV1ImportTest extends TestCase
{
    use RefreshDatabase, UsesApplicationMasterData;

    private string $mappings;

    private Agency $agency;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ProgressTemplateSeeder::class);
        foreach (['pengguna_biasa', 'pentadbir_urus_setia', 'pengurusan', 'superadmin'] as $role) {
            Role::findOrCreate($role);
        }
        $this->agency = Agency::create(['code' => 'JKRNS', 'name' => 'Jabatan Kerja Raya Negeri Sembilan', 'category' => 'Jabatan Negeri', 'is_active' => true]);

        config(['database.connections.sppict_v1' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => false]]);
        DB::purge('sppict_v1');
        $this->createV1Schema();
        $this->seedV1();

        // Fail padanan: 02–04 daripada repositori; 01 untuk ujian (jabatan 7 -> JKRNS, disahkan).
        $this->mappings = storage_path('framework/testing/sppict-v1-' . uniqid());
        File::ensureDirectoryExists($this->mappings);
        foreach (['02-kategori-projek.csv', '03-jenis-perolehan-templat.csv', '04-indikator-aktiviti.csv'] as $file) {
            File::copy(database_path("data/sppict-v1/{$file}"), "{$this->mappings}/{$file}");
        }
        $this->writeAgencyMapping([[7, 'JKRNS', 'YA']]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->mappings);
        parent::tearDown();
    }

    // --- PRAPEMERIKSAAN ---

    public function test_import_is_refused_until_agency_mapping_is_confirmed(): void
    {
        $this->writeAgencyMapping([[7, 'JKRNS', '']]);   // belum disahkan

        $errors = $this->importer()->preflight();
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('#7', $errors[0]);

        $this->expectException(RuntimeException::class);
        $this->importer()->run(dryRun: false);
    }

    public function test_mapping_header_and_confirmation_are_case_insensitive(): void
    {
        // Format fail yang disunting dalam Excel oleh Urus Setia (24/11/2026): tajuk "Disahkan", nilai "Ya".
        File::put("{$this->mappings}/01-jabatan-agensi.csv", implode("\n", [
            'id_jabatan_v1,jabatan_v1,kategori_v1,permohonan_dihantar,kod_agensi_v2_cadangan,nama_agensi_v2,skor_padanan,status (PADAN / SEMAK / TIADA),Disahkan',
            '7,Jabatan Kerja Raya Negeri Sembilan,Jabatan Negeri,1,JKRNS,,100,PADAN,Ya',
        ]) . "\n");

        $this->assertSame([], $this->importer()->preflight());
    }

    public function test_unknown_agency_code_is_reported(): void
    {
        $this->writeAgencyMapping([[7, 'TIADA', 'YA']]);

        $this->assertStringContainsString("'TIADA'", implode(' ', $this->importer()->preflight()));
    }

    public function test_dry_run_saves_nothing(): void
    {
        $report = $this->importer()->run(dryRun: true);

        $this->assertSame(8, $report->get('permohonan'));
        $this->assertSame(0, Application::count());
        $this->assertSame(0, Project::count());
        $this->assertSame(0, LegacyApplicationDecision::count());
    }

    // --- IMPORT ---

    public function test_applications_are_imported_with_v1_markers_and_cleaned_text(): void
    {
        $report = $this->importer()->run(dryRun: false);

        $this->assertSame(8, $report->get('permohonan'));
        $this->assertSame(1, $report->get('draf_diabaikan'));           // BP-5
        $this->assertSame(0, $report->get('gagal'));

        $app = Application::where('legacy_id', 101)->sole();
        $this->assertTrue($app->isLegacy());
        $this->assertSame('SPPICTv1/2021/0101', $app->reference_number);
        $this->assertSame(2021, $app->legacy_year);                    // BP-10: Tahun Mesyuarat JTICT
        $this->assertSame('JTICTNS Bil 2/2021', $app->legacy_meeting);
        $this->assertSame('CLOSED', $app->status);
        $this->assertNull($app->applicant_id);
        $this->assertSame($this->agency->id, $app->agency_id);
        $this->assertSame('Sistem Pengurusan Aset – Fasa 1', $app->title);   // aksara rosak dibaiki
        $this->assertSame(24, $app->expected_duration_months);         // "2 tahun"
        $this->assertSame('Bajet Mengurus 2021', $app->legacy_funding_source);   // BP-8
        $this->assertSame('Mesyuarat Jabatan Bil 1/2021', $app->outcome_code);   // Rujukan Kelulusan
        $this->assertSame('pembangunan_aplikasi', $app->procurementType->code);
        $this->assertStringNotContainsString('<script', (string) $app->objectives);

        // Perincian: baris SST kekal sebagai perincian; kategori dipetakan
        $this->assertSame(2, $app->details()->count());
        $this->assertSame('Projek Baharu', $app->details()->orderBy('id')->first()->item_category);
        $this->assertSame("Pembangunan modul:\n- Modul pentadbir\n- Modul laporan", $app->details()->orderBy('id')->first()->technical_specifications);

        // Tidak masuk aliran kerja v2 / tidak boleh disalin walaupun pegawai aktif (Kaji Semula v1)
        $officer = User::factory()->create(['agency_id' => $this->agency->id]);
        $officer->assignRole('pengguna_biasa');
        $review = Application::where('legacy_id', 106)->sole();
        $review->officers()->create(\App\Models\ApplicationOfficer::snapshotFrom($officer) + ['role' => 'PRIMARY', 'started_at' => today()]);
        $this->assertFalse($officer->can('update', $app));
        $this->assertTrue($review->fresh()->isActiveOfficer($officer));
        $this->assertFalse($officer->can('copy', $review->fresh()));
    }

    public function test_decisions_follow_bp11_and_keep_full_v1_history(): void
    {
        $this->importer()->run(dryRun: false);

        // Setuju -> Lulus JTICT (berkesan)
        $approved = Application::where('legacy_id', 101)->sole();
        $this->assertTrue($approved->isApprovedByJtict());
        $this->assertNull($approved->latestJtictDecision->decided_by);
        $this->assertSame(['JTICTNS:Setuju'], $approved->legacyDecisions->map(fn ($d) => "{$d->stage}:{$d->status}")->all());

        // Setuju -> Batal: Dibatalkan (v1), tiada keputusan v2, sejarah penuh dikekalkan
        $cancelled = Application::where('legacy_id', 104)->sole();
        $this->assertSame(Application::LEGACY_OUTCOME_CANCELLED, $cancelled->legacy_outcome);
        $this->assertFalse($cancelled->isApprovedByJtict());
        $this->assertSame(0, $cancelled->decisions()->count());
        $this->assertSame(['JTICTNS:Setuju', 'JTICTNS:Batal'], $cancelled->legacyDecisions->map(fn ($d) => "{$d->stage}:{$d->status}")->all());
        $this->assertSame('Perolehan dibatalkan kerana tiada peruntukan.', $cancelled->legacyDecisions->last()->remarks);

        // Kaji Semula (terkini) -> Kaji Semula v2
        $this->assertSame(Decision::Review, Application::where('legacy_id', 106)->sole()->latestJtictDecision->decision);

        // Sejarah v1 append-only
        $row = LegacyApplicationDecision::first();
        $this->assertThrows(fn () => $row->update(['status' => 'Ubah']), LogicException::class);
        $this->assertThrows(fn () => $row->delete(), LogicException::class);
    }

    public function test_officer_is_taken_from_application_or_registrar_without_ic_number(): void
    {
        $this->importer()->run(dryRun: false);

        $officer = Application::where('legacy_id', 101)->sole()->officers()->sole();
        $this->assertNull($officer->user_id);
        $this->assertSame(['Pegawai Projek A', '0123456789', 'pegawai.a@ns.gov.my', 'Pegawai Teknologi Maklumat', 'Pegawai SPPICT v1'],
            [$officer->name, $officer->phone, $officer->email, $officer->position, $officer->handover_remarks]);

        // BP-13: tiada pegawai dalam permohonan -> pendaftar
        $registrar = Application::where('legacy_id', 102)->sole()->officers()->sole();
        $this->assertSame(['Pendaftar B', 'pendaftar.b@ns.gov.my', 'Pendaftar SPPICT v1'], [$registrar->name, $registrar->email, $registrar->handover_remarks]);

        // No. KP tidak disimpan di mana-mana kolum
        foreach (['applications', 'application_officers', 'legacy_application_decisions', 'projects'] as $table) {
            foreach (DB::table($table)->get() as $record) {
                $this->assertStringNotContainsString('800101055555', json_encode($record), $table);
                $this->assertStringNotContainsString('810202066666', json_encode($record), $table);
            }
        }
    }

    public function test_projects_are_classified_by_year_status_and_progress(): void
    {
        $report = $this->importer()->run(dryRun: false);

        // 2021, Lulus -> Rekod Sejarah (aktiviti v1 dipindahkan, tiada nilai dirancang)
        $historical = Application::where('legacy_id', 101)->sole()->project;
        $this->assertSame(ProjectStatus::Historical, $historical->status);
        $this->assertSame(ProjectSource::V1, $historical->source);
        $this->assertSame('V1-101', $historical->legacy_reference);
        $this->assertNull($historical->planned_progress_percent);
        $this->assertFalse($this->colleague()->can('manage', $historical));

        // 2024, Lulus, kemajuan, belum selesai -> Dalam Pelaksanaan. KP1 (K10, K1, K6): Tarikh SST v1 direkod dan
        // Tempoh Projek = Tarikh SST hingga Tarikh Tamat Kontrak.
        $ongoing = Application::where('legacy_id', 102)->sole()->project;
        $this->assertSame(ProjectStatus::InProgress, $ongoing->status);
        $this->assertSame(['Syarikat Contoh Sdn Bhd', '95000.00', '2024-02-15', '2024-03-01', '2025-02-28', '2024-02-15', '2025-02-28'],
            [$ongoing->contractor_name, $ongoing->actual_cost, $ongoing->sst_date->toDateString(), $ongoing->start_date->toDateString(), $ongoing->end_date->toDateString(),
                $ongoing->planned_start_date->toDateString(), $ongoing->planned_end_date->toDateString()]);
        $this->assertTrue($ongoing->hasSst());
        $this->assertSame('SST', $ongoing->activities()->where('sequence', 3)->sole()->kind->value);
        $this->assertStringContainsString('Akuan Siap Kerja (SPPICT v1): 20/09/2024', $ongoing->legacy_notes);   // BP-14

        // 2024, Lulus, tiada kemajuan -> tiada projek; Belum Dimulakan Pemantauan (BP-17)
        $notStarted = Application::where('legacy_id', 103)->sole();
        $this->assertNull($notStarted->project);
        $this->assertTrue($notStarted->isApprovedByJtict());
        $this->assertSame(1, $report->get('belum_dimulakan_pemantauan'));

        // Setuju -> Batal dengan kemajuan -> Ditutup tanpa siap (BP-11 kumpulan A)
        $closed = Application::where('legacy_id', 104)->sole()->project;
        $this->assertSame(ProjectStatus::Closed, $closed->status);
        $this->assertStringContainsString('Dibatalkan dalam SPPICT v1. Perolehan dibatalkan kerana tiada peruntukan.', $closed->closure_remarks);

        // Kaji Semula -> Batal tanpa kemajuan -> permohonan sahaja (kumpulan B)
        $this->assertNull(Application::where('legacy_id', 105)->sole()->project);

        // 2024, Lulus, disahkan Selesai dalam v1 -> Selesai (BP-16)
        $completed = Application::where('legacy_id', 107)->sole()->project;
        $this->assertSame(ProjectStatus::Completed, $completed->status);
        $this->assertTrue($completed->is_completed);
        $this->assertSame('2024-08-30', $completed->actual_completion_date->toDateString());
    }

    public function test_activities_map_dates_estimates_and_uat_pat_rule(): void
    {
        $this->importer()->run(dryRun: false);

        $activities = Application::where('legacy_id', 101)->sole()->project->activities()->orderBy('sequence')->get()->keyBy('sequence');

        $this->assertCount(10, $activities);                            // Templat D
        // BP-7: Penyediaan Dokumen tiada tarikh dalam v1 -> tarikh rekod dicipta, anggaran
        $this->assertTrue($activities[1]->is_completed);
        $this->assertTrue($activities[1]->completion_date_estimated);
        $this->assertSame('2021-03-05', $activities[1]->actual_completion_date->toDateString());
        // Proses Perolehan: tarikh tutup iklan
        $this->assertSame('2021-04-10', $activities[2]->actual_completion_date->toDateString());
        $this->assertFalse($activities[2]->completion_date_estimated);
        // BP-15: UAT (lama) dan PAT direkod -> UAT/PAT v2 siap, tarikh terkemudian
        $this->assertTrue($activities[7]->is_completed);
        $this->assertSame('2021-09-15', $activities[7]->actual_completion_date->toDateString());
        $this->assertFalse($activities[8]->is_completed);
        $this->assertNull($activities[1]->target_date);

        // BP-15: UAT sahaja (tanpa PAT) -> UAT/PAT v2 belum siap, dicatat
        $uatOnly = Application::where('legacy_id', 107)->sole()->project;
        $this->assertFalse($uatOnly->activities()->where('sequence', 7)->sole()->is_completed);
        $this->assertStringContainsString('UAT (SPPICT v1, tanpa PAT): 01/08/2024', $uatOnly->legacy_notes);

        // Cache kemajuan dikira (5 + 10 + 20 = 35 bagi projek 101)
        $this->assertSame('35.00', Application::where('legacy_id', 101)->sole()->project->actual_progress_percent);
    }

    public function test_import_can_be_rerun_without_duplicates(): void
    {
        $this->importer()->run(dryRun: false);
        $second = $this->importer()->run(dryRun: false);

        $this->assertSame(8, $second->get('sudah_diimport'));
        $this->assertSame(0, $second->get('permohonan'));
        $this->assertSame(8, Application::legacy()->count());
        $this->assertSame(5, Project::count());
    }

    public function test_dashboard_statistics_use_meeting_year_and_v1_outcomes(): void
    {
        $this->importer()->run(dryRun: false);

        $stats = new \App\Services\DashboardStatisticsService();
        $byYear = $stats->applicationsByYear();

        // 2021: 101 Lulus, 104 Batal; 2024: 102, 103, 107 Lulus, 105 Batal, 106 Kaji Semula
        $this->assertSame(['approved' => 1, 'cancelled' => 1], array_filter($byYear[2021]['counts']));
        $this->assertSame(['approved' => 4, 'review' => 1, 'cancelled' => 1], array_filter($byYear[2024]['counts']));
        $this->assertSame([2024, 2021], $stats->years());
    }

    public function test_awaiting_monitoring_list_includes_bp17_project_only(): void
    {
        $this->importer()->run(dryRun: false);

        $awaiting = Application::approvedByJtict()
            ->whereNotIn('id', Project::withTrashed()->whereNotNull('application_id')->select('application_id'))
            ->pluck('legacy_id')->all();

        $this->assertSame([103], $awaiting);
    }

    public function test_v1_extra_activity_details_are_stored_on_the_activity(): void
    {
        $this->importer()->run(dryRun: false);

        // KP1 (K11): Tarikh Mula / Tutup Iklan v1 disimpan pada aktiviti Proses Perolehan, bukan catatan.
        $project = Application::where('legacy_id', 101)->sole()->project;
        $procurement = $project->activities()->where('kind', 'PROCUREMENT')->sole();

        $this->assertSame(['advert_start_date' => '2021-04-01', 'advert_end_date' => '2021-04-10'], $procurement->details);
        $this->assertSame(['Tarikh Mula Iklan' => '01/04/2021', 'Tarikh Tutup Iklan' => '10/04/2021'], $procurement->detailLines());
        $this->assertStringNotContainsString('iklan', strtolower((string) $project->legacy_notes));
    }

    public function test_procurement_type_override_for_v1_294(): void
    {
        $report = $this->importer()->run(false);

        $application = Application::where('legacy_id', 294)->sole();
        $project = $application->project;

        $this->assertSame(1, $report->get('jenis_perolehan_dibetulkan'));
        $this->assertSame('pembekalan_perkhidmatan_one_off', $application->procurementType->code);
        $this->assertSame('A', $project->progressTemplate->code);
        $this->assertSame(ProjectStatus::Completed, $project->status);
        $this->assertSame([1, 2], $project->activities()->where('is_completed', true)->orderBy('sequence')->pluck('sequence')->all());
        $this->assertStringContainsString('Jenis Perolehan dibetulkan semasa import: Pembekalan / Perkhidmatan Bermasa kepada Pembekalan / Perkhidmatan Tak Bermasa', $project->legacy_notes);
        $this->assertSame(0, $report->get('aktiviti_tidak_sepadan'));
    }

    public function test_legacy_text_helpers(): void
    {
        $this->assertSame('Telah digabungkan dengan', LegacyText::fix("Telah\u{00C3}\u{201A}\u{00C2}\u{00A0}digabungkan dengan"));   // NBSP berganda tiga lapis
        $this->assertSame('Telah digabungkan dengan', LegacyText::fix('TelahÃ‚Â digabungkan dengan'));                         // NBSP telah hilang (sandaran)
        $this->assertSame('Projek – Fasa 1', LegacyText::fix('Projek â€“ Fasa 1'));
        $this->assertSame('Teks biasa – tanpa masalah', LegacyText::fix('Teks biasa – tanpa masalah'));
        $this->assertSame("Perenggan satu\n- Item A\n- Item B", LegacyText::toPlain('<p>Perenggan satu</p><ul><li>Item A</li><li>Item B</li></ul>'));
        $this->assertSame([3, 24, 6, null], [LegacyText::months('3 bulan'), LegacyText::months('2 tahun'), LegacyText::months(' 6 Bulan '), LegacyText::months('tidak pasti')]);
        $this->assertSame([12, 24, 6], [LegacyText::months('Setahun'), LegacyText::months('dua tahun'), LegacyText::months('enam bulan')]);
    }

    // --- PEMBANTU ---

    private function importer(): SppictV1Importer
    {
        return new SppictV1Importer($this->mappings);
    }

    private function colleague(): User
    {
        $user = User::factory()->create(['agency_id' => $this->agency->id]);
        $user->assignRole('pengguna_biasa');

        return $user;
    }

    /** @param  list<array{0: int, 1: string, 2: string}>  $rows */
    private function writeAgencyMapping(array $rows): void
    {
        $lines = ["\xEF\xBB\xBFid_jabatan_v1,jabatan_v1,kategori_v1,permohonan_dihantar,\"kod_agensi_v2 (cadangan awal; Urus Setia isi / betulkan)\",nama_agensi_v2,skor_padanan,status,\"disahkan (isi YA selepas disemak)\""];
        foreach ($rows as [$id, $code, $confirmed]) {
            $lines[] = "{$id},Jabatan Ujian,Jabatan Negeri,1,{$code},,100,PADAN,{$confirmed}";
        }
        File::put("{$this->mappings}/01-jabatan-agensi.csv", implode("\n", $lines) . "\n");
    }

    private function createV1Schema(): void
    {
        $schema = Schema::connection('sppict_v1');
        $tables = [
            'jabatan' => ['id_jabatan' => 'int', 'jabatan' => 'string'],
            'kategori_mesyuarat' => ['id_kategori_mesyuarat' => 'int', 'singkatan' => 'string'],
            'mesyuarat' => ['id_mesyuarat' => 'int', 'id_kategori_mesyuarat' => 'int', 'bil_mesyuarat' => 'int', 'tahun_mesyuarat' => 'int', 'tarikh_mesyuarat' => 'string'],
            'mesyuarat_permohonan' => ['id_mesyuarat' => 'int', 'id_permohonan_projek' => 'int'],
            'status_kelulusan' => ['id_status_kelulusan' => 'int', 'status_kelulusan' => 'string'],
            'kelulusan_projek' => ['id_kelulusan_projek' => 'int', 'id_permohonan_projek' => 'int', 'id_peringkat_kelulusan' => 'int', 'id_status_kelulusan' => 'int', 'id_batal' => 'int', 'ulasan_kelulusan' => 'text', 'bil_jpictns' => 'int', 'tahun_jpictns' => 'int', 'tarikh_kelulusan' => 'string', 'date_create' => 'string'],
            'perincian_projek' => ['id_perincian_projek' => 'int', 'id_permohonan_projek' => 'int', 'id_kategori_projek' => 'int', 'spesifikasi_teknikal' => 'text', 'jumlah_diperlukan' => 'int', 'kos_seunit' => 'string', 'jumlah_kos' => 'string'],
            'kemajuan_projek' => ['id_kemajuan_projek' => 'int', 'id_permohonan_projek' => 'int', 'id_jenis_perolehan' => 'int', 'date_create' => 'string'],
            'indikator_detail' => ['id_kemajuan_projek' => 'int', 'id_indikator' => 'int', 'date_create' => 'string'],
            'profil' => ['id_profil' => 'int', 'nokp' => 'string', 'nama' => 'string', 'notelhp' => 'string'],
            'profil_perkhidmatan' => ['id_profil_perkhidmatan' => 'int', 'id_profil' => 'int', 'id_jawatan' => 'int', 'id_gred' => 'int', 'notelp' => 'string', 'emel' => 'string'],
            'jawatan' => ['id_jawatan' => 'int', 'jawatan' => 'string'],
            'gred' => ['id_gred' => 'int', 'gred' => 'string'],
            'permohonan_projek' => ['id_permohonan_projek' => 'int', 'id_jabatan' => 'int', 'nama_projek' => 'text', 'objektif' => 'text', 'kos' => 'string', 'skop' => 'text', 'bil_bulan' => 'string', 'sumber_peruntukan' => 'string', 'kelulusan' => 'string', 'nama_pegawai' => 'string', 'nokp_pegawai' => 'string', 'notel_pegawai' => 'string', 'id_create' => 'string', 'date_create' => 'string', 'date_update' => 'string', 'id_status_hantar' => 'int', 'date_hantar' => 'string', 'id_status_kemajuan_projek' => 'int', 'date_sah_status_kemajuan_projek' => 'string'],
        ];
        $dateTables = ['indikator_penyediaan_dokumen' => null, 'indikator_perolehan' => 'tarikh_tutup_iklan', 'indikator_sst' => 'tarikh_sst', 'indikator_kickoff' => 'tarikh_kickoff',
            'indikator_dokumen_kontrak' => 'tarikh_tandatangan', 'indikator_penghantaran' => 'tarikh_penghantaran_selesai', 'indikator_uat' => 'tarikh_uat', 'indikator_pat' => 'tarikh_pat',
            'indikator_fat' => 'tarikh_fat', 'indikator_latihan' => 'tarikh_latihan', 'indikator_akuan' => 'tarikh_akuan'];
        foreach ($dateTables as $table => $column) {
            $tables[$table] = ['id_kemajuan_projek' => 'int', 'id_indikator' => 'int', 'date_create' => 'string'] + ($column ? [$column => 'string'] : []);
        }
        $tables['indikator_sst'] += ['id_indikator_sst' => 'int', 'nama_syarikat' => 'string', 'kos_projek' => 'string', 'tarikh_mula_projek' => 'string', 'tarikh_tamat_projek' => 'string', 'tempoh_kontrak' => 'string'];
        $tables['indikator_latihan'] += ['tempat_latihan' => 'string'];
        $tables['indikator_dokumen_kontrak'] += ['tarikh_duti_setem' => 'string'];
        $tables['indikator_perolehan'] += ['tarikh_mula_iklan' => 'string'];

        foreach ($tables as $name => $columns) {
            $schema->create($name, function (Blueprint $table) use ($columns): void {
                foreach ($columns as $column => $type) {
                    match ($type) {
                        'int' => $table->integer($column)->nullable(),
                        'text' => $table->text($column)->nullable(),
                        default => $table->string($column)->nullable(),
                    };
                }
            });
        }
    }

    private function seedV1(): void
    {
        $db = DB::connection('sppict_v1');
        $db->table('jabatan')->insert(['id_jabatan' => 7, 'jabatan' => 'Jabatan Kerja Raya Negeri Sembilan']);
        $db->table('kategori_mesyuarat')->insert([['id_kategori_mesyuarat' => 1, 'singkatan' => 'JTICTNS'], ['id_kategori_mesyuarat' => 2, 'singkatan' => 'JPICTNS']]);
        $db->table('status_kelulusan')->insert(collect([0 => '-', 1 => 'Setuju', 2 => 'Tidak Setuju', 3 => 'Kaji Semula', 4 => 'Batal'])->map(fn ($s, $id) => ['id_status_kelulusan' => $id, 'status_kelulusan' => $s])->values()->all());
        $db->table('mesyuarat')->insert([
            ['id_mesyuarat' => 1, 'id_kategori_mesyuarat' => 1, 'bil_mesyuarat' => 2, 'tahun_mesyuarat' => 2021, 'tarikh_mesyuarat' => '2021-02-15'],
            ['id_mesyuarat' => 2, 'id_kategori_mesyuarat' => 1, 'bil_mesyuarat' => 1, 'tahun_mesyuarat' => 2024, 'tarikh_mesyuarat' => '2024-01-20'],
        ]);
        $db->table('jawatan')->insert(['id_jawatan' => 1, 'jawatan' => 'Pegawai Teknologi Maklumat']);
        $db->table('gred')->insert(['id_gred' => 1, 'gred' => 'F41']);
        $db->table('profil')->insert([
            ['id_profil' => 1, 'nokp' => '800101055555', 'nama' => 'Pegawai Projek A (profil)', 'notelhp' => '0190000000'],
            ['id_profil' => 2, 'nokp' => '810202066666', 'nama' => 'Pendaftar B', 'notelhp' => '0180000000'],
        ]);
        $db->table('profil_perkhidmatan')->insert([
            ['id_profil_perkhidmatan' => 1, 'id_profil' => 1, 'id_jawatan' => 1, 'id_gred' => 1, 'notelp' => '066000000', 'emel' => 'pegawai.a@ns.gov.my'],
            ['id_profil_perkhidmatan' => 2, 'id_profil' => 2, 'id_jawatan' => 1, 'id_gred' => 1, 'notelp' => '066000001', 'emel' => 'pendaftar.b@ns.gov.my'],
        ]);

        $app = fn (int $id, int $meeting, array $extra = []) => $db->table('permohonan_projek')->insert($extra + [
            'id_permohonan_projek' => $id, 'id_jabatan' => 7, 'nama_projek' => "Projek v1 {$id}", 'objektif' => '<p>Objektif</p>', 'kos' => '100000.00',
            'skop' => null, 'bil_bulan' => '12 bulan', 'sumber_peruntukan' => '', 'kelulusan' => '', 'nama_pegawai' => '', 'nokp_pegawai' => '', 'notel_pegawai' => '',
            'id_create' => '810202066666', 'date_create' => '2020-12-01 10:00:00', 'date_update' => null, 'id_status_hantar' => 2, 'date_hantar' => '2020-12-05 09:00:00',
            'id_status_kemajuan_projek' => 0, 'date_sah_status_kemajuan_projek' => null,
        ]) && ($meeting ? $db->table('mesyuarat_permohonan')->insert(['id_mesyuarat' => $meeting, 'id_permohonan_projek' => $id]) : true);
        $decision = fn (int $id, int $app, int $status, string $date, string $remarks = 'Ulasan', int $batal = 0) => $db->table('kelulusan_projek')->insert([
            'id_kelulusan_projek' => $id, 'id_permohonan_projek' => $app, 'id_peringkat_kelulusan' => 1, 'id_status_kelulusan' => $status, 'id_batal' => $batal,
            'ulasan_kelulusan' => $remarks, 'bil_jpictns' => 0, 'tahun_jpictns' => 0, 'tarikh_kelulusan' => $date, 'date_create' => "{$date} 12:00:00",
        ]);
        $progress = fn (int $id, int $app, int $type, array $done) => $db->table('kemajuan_projek')->insert(['id_kemajuan_projek' => $id, 'id_permohonan_projek' => $app, 'id_jenis_perolehan' => $type, 'date_create' => '2021-03-01 08:00:00'])
            && $db->table('indikator_detail')->insert(array_map(fn ($ind) => ['id_kemajuan_projek' => $id, 'id_indikator' => $ind, 'date_create' => '2021-03-05 08:00:00'], $done));

        // 101: 2021, Lulus, Pembangunan Aplikasi (lama: UAT + PAT), teks rosak -> Rekod Sejarah
        $app(101, 1, [
            'nama_projek' => 'Sistem Pengurusan Aset â€“ Fasa 1', 'objektif' => '<p>Objektif <script>alert(1)</script>projek</p>', 'bil_bulan' => '2 tahun',
            'sumber_peruntukan' => 'Bajet Mengurus 2021', 'kelulusan' => 'Mesyuarat Jabatan Bil 1/2021',
            'nama_pegawai' => 'Pegawai Projek A', 'nokp_pegawai' => '800101055555', 'notel_pegawai' => '0123456789',
        ]);
        $db->table('perincian_projek')->insert([
            ['id_perincian_projek' => 1, 'id_permohonan_projek' => 101, 'id_kategori_projek' => 1, 'spesifikasi_teknikal' => '<p>Pembangunan modul:</p><ul><li>Modul pentadbir</li><li>Modul laporan</li></ul>', 'jumlah_diperlukan' => 1, 'kos_seunit' => '92592.59', 'jumlah_kos' => '92592.59'],
            ['id_perincian_projek' => 2, 'id_permohonan_projek' => 101, 'id_kategori_projek' => 1, 'spesifikasi_teknikal' => 'SST 8%', 'jumlah_diperlukan' => 1, 'kos_seunit' => '7407.41', 'jumlah_kos' => '7407.41'],
        ]);
        $decision(1, 101, 1, '2021-02-15');
        $progress(1, 101, 4, [23, 24, 29, 30]);
        $db->table('indikator_penyediaan_dokumen')->insert(['id_kemajuan_projek' => 1, 'id_indikator' => 23, 'date_create' => '2021-03-05 08:00:00']);
        $db->table('indikator_perolehan')->insert(['id_kemajuan_projek' => 1, 'id_indikator' => 24, 'date_create' => '2021-04-11 08:00:00', 'tarikh_tutup_iklan' => '2021-04-10', 'tarikh_mula_iklan' => '2021-04-01']);
        $db->table('indikator_uat')->insert(['id_kemajuan_projek' => 1, 'id_indikator' => 29, 'date_create' => '2021-09-02 08:00:00', 'tarikh_uat' => '2021-09-01']);
        $db->table('indikator_pat')->insert(['id_kemajuan_projek' => 1, 'id_indikator' => 30, 'date_create' => '2021-09-16 08:00:00', 'tarikh_pat' => '2021-09-15']);

        // 102: 2024, Lulus, Bermasa (B) dengan Akuan Siap Kerja (tiada dalam templat B v2), belum selesai, tiada pegawai -> pendaftar
        $app(102, 2);
        $decision(2, 102, 1, '2024-01-20');
        $progress(2, 102, 2, [9, 11, 17]);
        $db->table('indikator_sst')->insert(['id_kemajuan_projek' => 2, 'id_indikator' => 11, 'date_create' => '2024-02-20 08:00:00', 'tarikh_sst' => '2024-02-15', 'id_indikator_sst' => 1, 'nama_syarikat' => 'Syarikat Contoh Sdn Bhd', 'kos_projek' => '95000.00', 'tarikh_mula_projek' => '2024-03-01', 'tarikh_tamat_projek' => '2025-02-28', 'tempoh_kontrak' => '12 bulan']);
        $db->table('indikator_akuan')->insert(['id_kemajuan_projek' => 2, 'id_indikator' => 17, 'date_create' => '2024-09-21 08:00:00', 'tarikh_akuan' => '2024-09-20']);

        // 103: 2024, Lulus, tiada kemajuan -> Belum Dimulakan Pemantauan (BP-17)
        $app(103, 2);
        $decision(3, 103, 1, '2024-01-20');

        // 104: 2021, Setuju -> Batal, dengan kemajuan -> Ditutup tanpa siap (BP-11 kumpulan A)
        $app(104, 1);
        $decision(4, 104, 1, '2021-02-15', 'Ulasan', 4);
        $decision(5, 104, 4, '2021-11-01', '<p>Perolehan dibatalkan kerana <strong>tiada peruntukan</strong>.</p>', 4);
        $progress(3, 104, 1, [1]);

        // 105: 2024, Kaji Semula -> Batal, tiada kemajuan -> permohonan sahaja (kumpulan B)
        $app(105, 2);
        $decision(6, 105, 3, '2024-01-20', 'Kaji semula', 4);
        $decision(7, 105, 4, '2024-02-01', 'Digabung dengan permohonan lain.', 4);

        // 106: 2024, Kaji Semula (terkini)
        $app(106, 2);
        $decision(8, 106, 3, '2024-01-20', 'Kaji semula skop.');

        // 107: 2024, Lulus, disahkan Selesai dalam v1; D dengan UAT sahaja (tanpa PAT)
        $app(107, 2, ['id_status_kemajuan_projek' => 1, 'date_sah_status_kemajuan_projek' => '2024-09-01 10:00:00']);
        $decision(9, 107, 1, '2024-01-20');
        $progress(4, 107, 4, [24, 29]);
        $db->table('indikator_perolehan')->insert(['id_kemajuan_projek' => 4, 'id_indikator' => 24, 'date_create' => '2024-08-31 08:00:00', 'tarikh_tutup_iklan' => '2024-08-30']);
        $db->table('indikator_uat')->insert(['id_kemajuan_projek' => 4, 'id_indikator' => 29, 'date_create' => '2024-08-02 08:00:00', 'tarikh_uat' => '2024-08-01']);

        // 108: Draf -> diabaikan (BP-5)
        $app(108, 0, ['id_status_hantar' => 1]);

        // 294: pembetulan Jenis Perolehan (laporan BP4 §6): direkod Bermasa (2), aktiviti Tak Bermasa (1, 2)
        $app(294, 2, ['id_status_kemajuan_projek' => 1, 'date_sah_status_kemajuan_projek' => '2024-12-01 10:00:00']);
        $decision(10, 294, 1, '2024-01-20');
        $progress(5, 294, 2, [1, 2]);
    }
}
