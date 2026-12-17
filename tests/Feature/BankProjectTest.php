<?php

namespace Tests\Feature;

use App\Enums\ApplicationDecision as Decision;
use App\Enums\ApplicationStatus;
use App\Enums\DecisionStage;
use App\Enums\OfficerRole;
use App\Enums\ProjectSource;
use App\Enums\ProjectStatus;
use App\Exports\BankProjectExport;
use App\Livewire\ApplicationList;
use App\Livewire\BankProjects\BankProjectList;
use App\Livewire\Dashboard\ProjectStatistics;
use App\Livewire\Projects\ProjectList;
use App\Livewire\Projects\ProjectSetup;
use App\Livewire\Projects\ShowProject;
use App\Livewire\ViewApplication;
use App\Models\Agency;
use App\Models\Application;
use App\Models\ApplicationDecision;
use App\Models\ApplicationOfficer;
use App\Models\LegacyApplicationDecision;
use App\Models\ProcurementType;
use App\Models\ProgressTemplate;
use App\Models\Project;
use App\Models\ProjectPhase;
use App\Models\ProjectProgressActivity;
use App\Models\User;
use App\Services\DashboardStatisticsService;
use App\Services\ProgressCalculator;
use App\Services\ProjectMonitoringService;
use Database\Seeders\ProgressTemplateSeeder;
use App\Models\ApplicationDocument;
use App\Services\LegacyDocumentService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Role;
use Tests\Concerns\UsesApplicationMasterData;
use Tests\TestCase;

/**
 * BP3: Bank Projek (rekod SPPICT v1) — skrin, penapis, eksport, akses, paparan v1, Mulakan Pemantauan bagi v1
 * tanpa Jenis Perolehan (BP-17), aliran "Menunggu Pegawai v2" / Lengkapkan Jadual (BP0 §F), pengecualian senarai
 * dan penapis sumber papan pemuka (BP0 §H, §I).
 */
class BankProjectTest extends TestCase
{
    use RefreshDatabase, UsesApplicationMasterData;

    private Agency $agency;

    private Agency $otherAgency;

    private User $officer;

    private User $colleague;

    private User $outsider;

    private User $urusSetia;

    private User $pengurusan;

    private User $superadmin;

    private int $legacyId = 100;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ProgressTemplateSeeder::class);

        foreach (['pengguna_biasa', 'pentadbir_urus_setia', 'pengurusan', 'superadmin'] as $role) {
            Role::findOrCreate($role);
        }

        $this->agency = Agency::create(['code' => 'JKR', 'name' => 'Jabatan Kerja Raya', 'category' => 'STATE_DEPT', 'is_active' => true]);
        $this->otherAgency = Agency::create(['code' => 'JPN', 'name' => 'Jabatan Pendaftaran Negara', 'category' => 'STATE_DEPT', 'is_active' => true]);
        $btm = Agency::create(['code' => 'BTM', 'name' => 'Bahagian Teknologi Maklumat', 'category' => 'SUK', 'is_active' => true]);

        $this->officer = $this->user('pengguna_biasa', ['name' => 'Aminah Pegawai v2']);
        $this->colleague = $this->user('pengguna_biasa', ['name' => 'Chong Rakan Agensi']);
        $this->outsider = $this->user('pengguna_biasa', ['name' => 'Dina Agensi Lain', 'agency_id' => $this->otherAgency->id]);
        $this->urusSetia = $this->user('pentadbir_urus_setia', ['name' => 'Siti Urus Setia', 'agency_id' => $btm->id]);
        $this->pengurusan = $this->user('pengurusan', ['name' => 'Encik Pengurusan', 'agency_id' => $btm->id]);
        $this->superadmin = $this->user('superadmin', ['name' => 'Super Admin', 'agency_id' => $btm->id]);
    }

    // --- SKRIN BANK PROJEK, PENAPIS & AKSES ---

    public function test_bank_projek_lists_v1_records_only_with_agency_scope(): void
    {
        $own = $this->legacyApplication(['title' => 'Sistem Aduan Awam v1']);
        $other = $this->legacyApplication(['title' => 'Sistem Pendaftaran Lain', 'agency_id' => $this->otherAgency->id]);
        $this->v2Application('Projek Baharu v2');

        $this->actingAs($this->colleague)->get(route('bank-projects.index'))
            ->assertOk()
            ->assertSee('Bank Projek')
            ->assertSee($own->title)
            ->assertDontSee($other->title)
            ->assertDontSee('Projek Baharu v2');

        foreach ([$this->urusSetia, $this->pengurusan] as $user) {
            $this->actingAs($user)->get(route('bank-projects.index'))
                ->assertOk()->assertSee($own->title)->assertSee($other->title)->assertDontSee('Projek Baharu v2');
        }

        $this->actingAs($this->superadmin)->get(route('bank-projects.index'))->assertForbidden();
        $this->actingAs($this->superadmin)->get(route('bank-projects.export'))->assertForbidden();
    }

    public function test_bank_projek_design_tabs_tiles_and_filter_chips(): void
    {
        $approved = $this->legacyApplication(['title' => 'Projek Lulus Belum Dipantau', 'legacy_year' => 2024, 'total_cost' => 1200000], Decision::Approved);
        $running = $this->legacyApplication(['title' => 'Projek Lulus Berjalan', 'legacy_year' => 2024, 'total_cost' => 300000,
            'procurement_type_id' => $this->masterId(ProcurementType::class, 'pembangunan_aplikasi')], Decision::Approved);
        $this->legacyProject($running, ProjectStatus::InProgress);
        $notApproved = $this->legacyApplication(['title' => 'Projek Tidak Lulus', 'legacy_year' => 2023, 'total_cost' => 100000], Decision::NotApproved);

        Livewire::actingAs($this->urusSetia)->test(BankProjectList::class)
            ->assertViewHas('decisionCounts', fn ($counts) => $counts[''] === 3 && $counts['approved'] === 2 && $counts['not_approved'] === 1 && $counts['cancelled'] === 0)
            ->assertViewHas('summary', ['total' => 3, 'cost' => 1600000.0, 'in_progress' => 1, 'not_monitored' => 1])
            ->assertSee('RM 1.6 j')
            ->assertSee('Permohonan dipindahkan, semua tahun')
            ->call('setDecision', 'not_approved')
            ->assertSet('decision', 'not_approved')
            ->assertSee($notApproved->title)->assertDontSee($approved->title)
            ->call('setDecision', 'bukan')
            ->assertSet('decision', '')
            ->call('toggleProject', 'NOT_MONITORED')
            ->assertSet('project', 'NOT_MONITORED')
            ->assertSee($approved->title)->assertDontSee($running->title)
            ->assertSee('Status projek: Belum Dimulakan Pemantauan')
            ->assertSee('Mengikut penapis semasa')
            ->call('toggleProject', 'NOT_MONITORED')
            ->assertSet('project', '')
            ->call('toggleProject', 'HISTORICAL')
            ->assertSet('project', '')
            ->set('year', '2023')
            ->assertSee('Tahun: 2023')
            ->assertViewHas('decisionCounts', fn ($counts) => $counts[''] === 1 && $counts['approved'] === 0);

        // Warna ikut peranan; Pengguna Biasa tanpa penapis agensi.
        $this->actingAs($this->urusSetia)->get(route('bank-projects.index'))->assertOk()->assertSee('border-green-800', false);
        $this->actingAs($this->pengurusan)->get(route('bank-projects.index'))->assertOk()->assertSee('border-slate-800', false);
        $this->actingAs($this->colleague)->get(route('bank-projects.index'))->assertOk()->assertSee('border-sky-700', false)
            ->assertSee('Jabatan/Agensi anda sahaja')->assertDontSee('Semua Jabatan/Agensi');
    }

    public function test_bank_projek_filters(): void
    {
        $approved = $this->legacyApplication(['title' => 'Projek Lulus 2024', 'legacy_year' => 2024, 'total_cost' => 120000], Decision::Approved);
        $notApproved = $this->legacyApplication(['title' => 'Projek Tidak Lulus 2023', 'legacy_year' => 2023, 'total_cost' => 80000], Decision::NotApproved);
        $cancelled = $this->legacyApplication(['title' => 'Projek Dibatalkan', 'legacy_year' => 2024, 'legacy_outcome' => Application::LEGACY_OUTCOME_CANCELLED, 'total_cost' => 60000]);
        $historical = $this->legacyApplication(['title' => 'Projek Sejarah 2020', 'legacy_year' => 2020, 'total_cost' => 300000,
            'procurement_type_id' => $this->masterId(ProcurementType::class, 'pembangunan_aplikasi')], Decision::Approved);
        $this->legacyProject($historical, ProjectStatus::Historical);

        $component = Livewire::actingAs($this->urusSetia)->test(BankProjectList::class);

        $component->set('year', '2024')->assertSee($approved->title)->assertSee($cancelled->title)->assertDontSee($notApproved->title)->assertDontSee($historical->title)
            ->call('resetFilters')
            ->set('decision', 'cancelled')->assertSee($cancelled->title)->assertDontSee($approved->title)
            ->call('resetFilters')
            ->set('decision', 'not_approved')->assertSee($notApproved->title)->assertDontSee($approved->title)
            ->call('resetFilters')
            ->set('project', 'NOT_MONITORED')->assertSee($approved->title)->assertDontSee($historical->title)->assertDontSee($cancelled->title)
            ->call('resetFilters')
            ->set('project', 'NO_PROJECT')->assertSee($notApproved->title)->assertSee($cancelled->title)->assertDontSee($approved->title)->assertDontSee($historical->title)
            ->call('resetFilters')
            ->set('project', ProjectStatus::Historical->value)->assertSee($historical->title)->assertDontSee($approved->title)
            ->call('resetFilters')
            ->set('procurement', 'none')->assertSee($approved->title)->assertDontSee($historical->title)
            ->call('resetFilters')
            ->set('cost_min', '100000')->set('cost_max', '200000')->assertSee($approved->title)->assertDontSee($historical->title)->assertDontSee($notApproved->title)
            ->call('resetFilters')
            ->set('search', 'Sejarah')->assertSee($historical->title)->assertDontSee($approved->title)
            ->set('search', $approved->reference_number)->assertSee($approved->title)->assertDontSee($historical->title);
    }

    public function test_export_follows_filters_and_scope(): void
    {
        Excel::fake();

        $this->legacyApplication(['title' => 'A', 'legacy_year' => 2024], Decision::Approved);
        $this->legacyApplication(['title' => 'B', 'legacy_year' => 2023], Decision::Approved);
        $this->legacyApplication(['title' => 'C', 'legacy_year' => 2024, 'agency_id' => $this->otherAgency->id], Decision::Approved);

        $file = 'bank-projek-' . today()->format('Ymd') . '.xlsx';

        $this->actingAs($this->urusSetia)->get(route('bank-projects.export', ['year' => 2024]))->assertOk();
        Excel::assertDownloaded($file, fn (BankProjectExport $export) => count($export->array()) === 2
            && $export->array()[0][10] === 'Lulus' && $export->array()[0][11] === 'Belum Dimulakan Pemantauan');

        $this->actingAs($this->colleague)->get(route('bank-projects.export'))->assertOk();
        Excel::assertDownloaded($file, fn (BankProjectExport $export) => count($export->array()) === 2
            && collect($export->array())->pluck(3)->unique()->all() === ['Jabatan Kerja Raya']);
    }

    // --- PAPARAN PERMOHONAN v1 ---

    public function test_pengurusan_reads_v1_application_but_not_v2_application(): void
    {
        $legacy = $this->legacyApplication();
        $v2 = $this->v2Application('Projek v2');

        $this->assertTrue($this->pengurusan->can('view', $legacy));
        $this->assertFalse($this->pengurusan->can('view', $v2));
        $this->assertFalse($this->outsider->can('view', $legacy));
        $this->assertFalse($this->pengurusan->can('update', $legacy));
        $this->assertFalse($this->urusSetia->can('update', $legacy));

        $this->actingAs($this->pengurusan)->get(route('application.view', $legacy->uuid))->assertOk();
        $this->actingAs($this->superadmin)->get(route('application.view', $legacy->uuid))->assertForbidden();
    }

    public function test_v1_application_page_shows_v1_information_and_decision_history(): void
    {
        $application = $this->legacyApplication([
            'legacy_meeting' => 'JTICTNS Bil 2/2024',
            'legacy_meeting_date' => '2024-05-20',
            'legacy_funding_source' => 'Peruntukan Negeri',
        ], Decision::Approved);
        LegacyApplicationDecision::create(['application_id' => $application->id, 'sequence' => 1, 'stage' => 'JTICTNS', 'status' => 'Setuju',
            'cancelled_flag' => false, 'remarks' => 'Diluluskan dengan syarat.', 'decision_date' => '2024-05-20', 'legacy_id' => 9001]);

        Livewire::actingAs($this->urusSetia)->test(ViewApplication::class, ['uuid' => $application->uuid])
            ->assertSee('SPPICT v1')
            ->assertSee('Rekod SPPICT v1.')
            ->assertSee('JTICTNS Bil 2/2024 (20/05/2024)')
            ->assertSee('Peruntukan Negeri')
            ->assertSee('Sejarah Keputusan SPPICT v1')
            ->assertSee('Diluluskan dengan syarat.')
            ->assertSee('Pegawai SPPICT v1')
            ->assertSee('Dokumen SPPICT v1 tidak dipindahkan')
            ->assertSee('Menunggu Pegawai v2')
            ->assertSee('Kembali ke Bank Projek')
            ->assertDontSee('Salin Permohonan');
    }

    public function test_v1_cost_table_shows_items_subtotal_and_no_sst_data(): void
    {
        $application = $this->legacyApplication(['estimated_cost' => 176500, 'total_cost' => 176500]);
        foreach ([[15, 5000], [5, 5500], [1, 73500]] as [$quantity, $unit]) {
            $application->details()->create(['item_category' => 'Perkakasan', 'technical_specifications' => 'Item', 'unit_quantity' => $quantity, 'unit_cost' => $unit, 'total_cost' => $quantity * $unit]);
        }

        Livewire::actingAs($this->urusSetia)->test(ViewApplication::class, ['uuid' => $application->uuid])
            ->assertSee('Jumlah Keseluruhan (kos permohonan SPPICT v1)')
            ->assertSeeInOrder(['Jumlah Kecil', '176,000.00', 'SST', 'Tiada data (v1)', 'Jumlah Keseluruhan', '176,500.00'])
            ->assertSee('berbeza RM 500.00 daripada jumlah item')
            ->assertDontSee('Tidak dikenakan');
    }

    // --- PENGECUALIAN SENARAI ---

    public function test_urus_setia_application_list_excludes_v1_records(): void
    {
        $this->legacyApplication(['title' => 'Rekod Lama v1']);
        $this->v2Application('Projek Ditutup v2');

        Livewire::actingAs($this->urusSetia)->test(ApplicationList::class)
            ->set('statusFilter', ApplicationStatus::Closed->value)
            ->assertSee('Projek Ditutup v2')
            ->assertDontSee('Rekod Lama v1');
    }

    public function test_needs_officer_reassignment_lists_only_active_v1_records(): void
    {
        $awaitingStart = $this->legacyApplication([], Decision::Approved);                                   // BP-17
        $running = $this->legacyApplication(['procurement_type_id' => $this->masterId(ProcurementType::class, 'pembangunan_aplikasi')], Decision::Approved);
        $this->legacyProject($running, ProjectStatus::InProgress);
        $historical = $this->legacyApplication(['procurement_type_id' => $this->masterId(ProcurementType::class, 'pembangunan_aplikasi')], Decision::Approved);
        $this->legacyProject($historical, ProjectStatus::Historical);
        $notApproved = $this->legacyApplication([], Decision::NotApproved);

        $ids = Application::needsOfficerReassignment()->pluck('id')->all();

        $this->assertContains($awaitingStart->id, $ids);
        $this->assertContains($running->id, $ids);
        $this->assertNotContains($historical->id, $ids);
        $this->assertNotContains($notApproved->id, $ids);

        // Selepas Urus Setia melantik Pegawai Utama v2, rekod tidak lagi disenaraikan.
        $this->appointOfficer($awaitingStart);
        $this->assertNotContains($awaitingStart->id, Application::needsOfficerReassignment()->pluck('id')->all());
    }

    // --- BP-17: MULAKAN PEMANTAUAN v1 TANPA JENIS PEROLEHAN ---

    public function test_v1_application_without_procurement_type_waits_for_v2_officer(): void
    {
        $application = $this->legacyApplication([], Decision::Approved);

        $this->assertFalse($this->officer->can('start', [Project::class, $application]));

        Livewire::actingAs($this->urusSetia)->test(ProjectList::class)
            ->assertSee($application->reference_number)
            ->assertSee('Menunggu Pegawai v2');
    }

    public function test_awaiting_monitoring_lists_v2_before_separate_v1_section(): void
    {
        $legacy = $this->legacyApplication(['title' => 'Rekod Lama Lulus'], Decision::Approved);
        $v2 = $this->v2Application('Projek Baharu Lulus', Decision::Approved);

        // Reka bentuk 14/12/2026: satu kotak dengan suis SPPICT v2 / Rekod SPPICT v1 (v2 dahulu).
        Livewire::actingAs($this->urusSetia)->test(ProjectList::class)
            ->assertSeeInOrder([
                'Lulus JTICT – belum dimulakan pemantauan', 'SPPICT v2 · 1', 'Rekod SPPICT v1 · 1',
                $v2->reference_number, $legacy->reference_number, 'Menunggu Pegawai v2',
                'Senarai projek',
            ]);

        // Pengguna agensi lain: tiada rekod menunggu, kotak tidak dipaparkan.
        Livewire::actingAs($this->outsider)->test(ProjectList::class)
            ->assertDontSee('belum dimulakan pemantauan');
    }

    public function test_v2_officer_chooses_procurement_type_when_starting_v1_monitoring(): void
    {
        $application = $this->legacyApplication([], Decision::Approved);
        $this->appointOfficer($application);
        $this->assertTrue($this->officer->can('start', [Project::class, $application->fresh()]));

        $component = Livewire::actingAs($this->officer)->test(ProjectSetup::class, ['application' => $application->uuid])
            ->assertSee('Jenis Perolehan')
            ->assertSee('Pilih Jenis Perolehan untuk memaparkan aktiviti templat.');

        // Tanpa pilihan: ditolak oleh servis
        try {
            app(ProjectMonitoringService::class)->start($application->fresh(), $this->officer, [
                'planned_start_date' => '2027-01-01', 'planned_end_date' => '2027-12-31', 'phases' => [],
            ]);
            $this->fail('Jangkaan ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('procurement_type_id', $e->errors());
        }

        $typeId = $this->masterId(ProcurementType::class, 'pembangunan_aplikasi');
        $component->set('procurementTypeId', (string) $typeId)->assertSee('Templat D');

        $activities = collect($component->get('phases')[0]['activities'])
            ->map(fn ($row) => ['selected' => true, 'target_date' => '2027-06-30'])->all();

        $component->set('plannedStartDate', '2027-01-01')
            ->set('plannedEndDate', '2027-12-31')
            ->set('phases.0.activities', $activities)
            ->call('save')
            ->assertHasNoErrors();

        $application->refresh();
        $this->assertSame($typeId, $application->procurement_type_id);
        $this->assertSame(ProcurementType::find($typeId)->name, $application->procurement_type);
        $project = $application->project;
        $this->assertNotNull($project);
        $this->assertSame('D', $project->progressTemplate->code);
        $this->assertSame(ProjectStatus::InProgress, $project->status);
    }

    // --- BP0 §F: PROJEK v1 MASIH BERJALAN ---

    public function test_running_v1_project_is_marked_awaiting_v2_officer(): void
    {
        $application = $this->legacyApplication(['procurement_type_id' => $this->masterId(ProcurementType::class, 'pembangunan_aplikasi')], Decision::Approved);
        $project = $this->legacyProject($application, ProjectStatus::InProgress, completedSequences: [1, 2]);

        $this->assertFalse($this->officer->can('manage', $project));

        Livewire::actingAs($this->urusSetia)->test(ShowProject::class, ['uuid' => $project->uuid])
            ->assertSee('Menunggu Pegawai v2')
            ->assertSee('Lantik pegawai')
            ->assertSee('Catatan SPPICT v1')
            ->assertSee('Tempoh kontrak (SST v1): 12 bulan')
            ->assertSee('Anggaran (v1)')
            ->assertSee('Syarikat Contoh Sdn Bhd');

        Livewire::actingAs($this->urusSetia)->test(ProjectList::class)->assertSee('Menunggu Pegawai v2');
    }

    public function test_v2_officer_completes_v1_schedule_using_v1_completion_dates(): void
    {
        $application = $this->legacyApplication(['procurement_type_id' => $this->masterId(ProcurementType::class, 'pembangunan_aplikasi')], Decision::Approved);
        $project = $this->legacyProject($application, ProjectStatus::InProgress, completedSequences: [1, 2]);
        $this->appointOfficer($application);
        $project->refresh();

        $this->assertTrue($this->officer->can('manage', $project));
        $this->assertNull(app(ProgressCalculator::class)->forProject($project, today())->planned, 'Jadual belum lengkap: tiada data rancangan');

        $component = Livewire::actingAs($this->officer)->test(ShowProject::class, ['uuid' => $project->uuid])
            ->assertSee('Jadual belum lengkap')
            ->assertDontSee('Menunggu Pegawai v2')
            ->call('openScheduleModal')
            ->assertSee('Lengkapkan Jadual Projek (SPPICT v1)')
            ->assertSet('justification', 'Melengkapkan jadual projek SPPICT v1 dalam SPPICT v2.');

        // Aktiviti siap dalam v1 dibiarkan kosong (tarikh siap 2024 sebelum tempoh projek); yang belum siap diisi.
        $targets = [];
        foreach ($project->activities()->get() as $activity) {
            $targets[$activity->uuid] = $activity->is_completed ? '' : '2027-06-30';
        }

        $component->set('plannedStartDate', '2026-01-01')
            ->set('plannedEndDate', '2027-12-31')
            ->set('targetDates', $targets)
            ->call('saveSchedule')
            ->assertHasNoErrors();

        foreach ($project->activities()->get() as $activity) {
            $expected = $activity->is_completed ? $activity->actual_completion_date->toDateString() : '2027-06-30';
            $this->assertSame($expected, $activity->target_date->toDateString());
        }

        $project->refresh();
        $this->assertSame('2026-01-01', $project->planned_start_date->toDateString());
        $this->assertNotNull(app(ProgressCalculator::class)->forProject($project, today())->planned, 'Jadual lengkap: kemajuan dirancang dikira');
        $this->assertNotNull($project->planned_progress_percent);
    }

    public function test_incomplete_v1_activities_may_stay_without_target_until_schedule_is_completed(): void
    {
        $application = $this->legacyApplication(['procurement_type_id' => $this->masterId(ProcurementType::class, 'pembangunan_aplikasi')], Decision::Approved);
        $project = $this->legacyProject($application, ProjectStatus::InProgress, completedSequences: [1]);
        $this->appointOfficer($application);

        // Tarikh sasaran pilihan (17/12/2026): tempoh projek disimpan, aktiviti belum siap boleh kekal kosong.
        app(ProjectMonitoringService::class)->amendSchedule($project->fresh(), $this->officer, [
            'planned_start_date' => '2026-01-01',
            'planned_end_date' => '2027-12-31',
            'activities' => [],
        ], null);

        $project->refresh();
        $this->assertSame('2026-01-01', $project->planned_start_date->toDateString());
        $this->assertNull($project->planned_progress_percent, 'Tiada data rancangan sehingga semua tarikh sasaran ditetapkan');

        // Tarikh yang diisi tetap mesti dalam tempoh projek (aktiviti bukan pra-SST).
        $this->expectException(ValidationException::class);
        $kickoff = $project->activities()->where('sequence', 4)->sole();
        app(ProjectMonitoringService::class)->amendSchedule($project, $this->officer, [
            'planned_start_date' => '2026-01-01', 'planned_end_date' => '2027-12-31', 'activities' => [$kickoff->uuid => '2028-03-01'],
        ], null);
    }

    // --- PAPAN PEMUKA: PENAPIS SUMBER ---

    public function test_management_dashboard_source_filter(): void
    {
        $this->legacyApplication(['legacy_year' => 2021], Decision::Approved);
        $this->legacyApplication(['legacy_year' => 2022, 'legacy_outcome' => Application::LEGACY_OUTCOME_CANCELLED]);
        $this->v2Application('Projek v2', Decision::Approved);

        $service = app(DashboardStatisticsService::class);
        $this->assertSame(3, $service->forSource('')->applications()->count());
        $this->assertSame(2, $service->forSource('V1')->applications()->count());
        $this->assertSame(1, $service->forSource('V2')->applications()->count());

        Livewire::actingAs($this->pengurusan)->test(ProjectStatistics::class, ['full' => true])
            ->assertSee('SPPICT v1')
            ->call('setSource', 'V1')
            ->assertSet('source', 'V1')
            ->assertViewHas('kpi', fn ($kpi) => $kpi['applications'] === 2 && $kpi['approved'] === 1)
            ->call('setSource', 'V2')
            ->assertViewHas('kpi', fn ($kpi) => $kpi['applications'] === 1)
            ->call('setSource', 'X')
            ->assertSet('source', '')
            ->assertViewHas('kpi', fn ($kpi) => $kpi['applications'] === 3);
    }

    public function test_project_menu_links_to_bank_projek(): void
    {
        foreach ([$this->colleague, $this->urusSetia, $this->pengurusan] as $user) {
            $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee(route('bank-projects.index'));
        }
    }

    // --- BP4: DOKUMEN MANUAL PADA REKOD v1 (BP-3) ---

    public function test_urus_setia_uploads_pdf_to_v1_record_with_audit_trail(): void
    {
        config(['audit.console' => true]); // audit trail dimatikan bagi konsol secara lalai
        Storage::fake('local');
        $application = $this->legacyApplication();

        Livewire::actingAs($this->urusSetia)->test(ViewApplication::class, ['uuid' => $application->uuid])
            ->assertSee('Muat Naik Dokumen (Urus Setia)')
            ->set('legacyDocumentType', 'SUPPORTING_DOC')
            ->set('legacyDocument', $this->pdf('minit-jtict.pdf'))
            ->call('uploadLegacyDocument')
            ->assertHasNoErrors()
            ->assertSee('Dokumen Sokongan berjaya dimuat naik.')
            ->assertSee('minit-jtict.pdf');

        $document = ApplicationDocument::sole();
        $this->assertSame('SUPPORTING_DOC', $document->document_type);
        $this->assertSame('application/pdf', $document->mime_type);
        Storage::disk('local')->assertExists($document->file_path);
        $this->assertStringStartsWith("applications/{$application->uuid}/documents/", $document->file_path);

        $audit = $document->audits()->sole();
        $this->assertSame('created', $audit->event);
        $this->assertSame($this->urusSetia->id, $audit->user_id);

        // Rakan agensi boleh membuka dokumen (ikut ApplicationPolicy@view); agensi lain tidak.
        $this->actingAs($this->colleague)->get(route('application.document', [$application->uuid, $document->uuid]))->assertOk();
        $this->actingAs($this->outsider)->get(route('application.document', [$application->uuid, $document->uuid]))->assertForbidden();

        // Keputusan pemilik 24/11/2026: Pengurusan membaca permohonan v1 tetapi tidak membuka dokumennya.
        $this->assertTrue($this->pengurusan->can('view', $application));
        $this->assertFalse($this->pengurusan->can('viewDocuments', $application));
        $this->actingAs($this->pengurusan)->get(route('application.document', [$application->uuid, $document->uuid]))->assertForbidden();
        Livewire::actingAs($this->pengurusan)->test(ViewApplication::class, ['uuid' => $application->uuid])
            ->assertSee('minit-jtict.pdf')
            ->assertSee('Dokumen hanya boleh dibuka oleh Jabatan/Agensi dan Urus Setia.')
            ->assertDontSee('Buka PDF');
    }

    public function test_legacy_document_upload_accepts_pdf_only(): void
    {
        Storage::fake('local');
        $application = $this->legacyApplication();

        $component = Livewire::actingAs($this->urusSetia)->test(ViewApplication::class, ['uuid' => $application->uuid]);

        $component->set('legacyDocument', UploadedFile::fake()->createWithContent('kertas.docx', "PK\x03\x04palsu"))
            ->call('uploadLegacyDocument')->assertHasErrors(['legacyDocument']);
        $component->set('legacyDocument', UploadedFile::fake()->createWithContent('palsu.pdf', 'Ini bukan dokumen PDF.'))
            ->call('uploadLegacyDocument')->assertHasErrors(['legacyDocument']);
        $component->set('legacyDocument', UploadedFile::fake()->create('besar.pdf', 25601, 'application/pdf'))
            ->call('uploadLegacyDocument')->assertHasErrors(['legacyDocument']);
        $component->set('legacyDocument', null)
            ->call('uploadLegacyDocument')->assertHasErrors(['legacyDocument' => 'required']);
        $component->set('legacyDocumentType', 'LAIN')->set('legacyDocument', $this->pdf())
            ->call('uploadLegacyDocument')->assertHasErrors(['legacyDocumentType']);

        $this->assertSame(0, ApplicationDocument::count());
    }

    public function test_only_urus_setia_can_manage_documents_on_v1_records_only(): void
    {
        Storage::fake('local');
        $legacy = $this->legacyApplication();
        $v2 = $this->v2Application('Projek v2');

        $this->assertTrue($this->urusSetia->can('manageLegacyDocuments', $legacy));
        $this->assertFalse($this->urusSetia->can('manageLegacyDocuments', $v2));
        foreach ([$this->colleague, $this->pengurusan, $this->superadmin] as $user) {
            $this->assertFalse($user->can('manageLegacyDocuments', $legacy));
        }

        Livewire::actingAs($this->colleague)->test(ViewApplication::class, ['uuid' => $legacy->uuid])
            ->assertDontSee('Muat Naik Dokumen (Urus Setia)')
            ->set('legacyDocument', $this->pdf())
            ->call('uploadLegacyDocument')
            ->assertForbidden();

        $this->expectException(AuthorizationException::class);
        app(LegacyDocumentService::class)->upload($v2, $this->urusSetia, 'PROPOSAL_PAPER', $this->pdf());
    }

    public function test_urus_setia_soft_deletes_legacy_document(): void
    {
        config(['audit.console' => true]);
        Storage::fake('local');
        $application = $this->legacyApplication();
        $document = app(LegacyDocumentService::class)->upload($application, $this->urusSetia, 'PROPOSAL_PAPER', $this->pdf('kertas.pdf'));

        Livewire::actingAs($this->colleague)->test(ViewApplication::class, ['uuid' => $application->uuid])
            ->call('deleteLegacyDocument', $document->uuid)
            ->assertForbidden();
        $this->assertNotSoftDeleted($document);

        Livewire::actingAs($this->urusSetia)->test(ViewApplication::class, ['uuid' => $application->uuid])
            ->assertSee('kertas.pdf')
            ->call('deleteLegacyDocument', $document->uuid)
            ->assertSee('Dokumen berjaya dipadam.')
            ->assertDontSee('kertas.pdf');

        $this->assertSoftDeleted($document);
        $this->assertSame(['created', 'deleted'], $document->audits()->oldest('id')->pluck('event')->all());
    }

    // --- PEMBANTU ---

    private function pdf(string $name = 'dokumen.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
    }

    private function user(string $role, array $attributes = []): User
    {
        $user = User::factory()->create($attributes + ['agency_id' => $this->agency->id]);
        $user->assignRole($role);

        return $user;
    }

    /**
     * Permohonan v1 seperti yang dihasilkan oleh pengimport (BP2): status Ditutup, sumber V1, pegawai tanpa akaun v2.
     */
    private function legacyApplication(array $attributes = [], ?Decision $decision = null): Application
    {
        $id = ++$this->legacyId;
        $year = $attributes['legacy_year'] ?? 2024;

        $application = new Application();
        $application->forceFill($attributes + [
            'reference_number' => sprintf('SPPICTv1/%d/%04d', $year, $id),
            'agency_id' => $this->agency->id,
            'applicant_id' => null,
            'title' => "Projek v1 {$id}",
            'objectives' => '<p>Objektif.</p>',
            'estimated_cost' => 100000,
            'total_cost' => 100000,
            'status' => ApplicationStatus::Closed->value,
            'source' => ProjectSource::V1->value,
            'legacy_id' => $id,
            'legacy_year' => $year,
        ])->save();

        $application->officers()->create([
            'user_id' => null,
            'role' => OfficerRole::Primary,
            'agency_id' => $application->agency_id,
            'name' => 'Pegawai Lama v1',
            'email' => 'pegawai.lama@example.test',
            'started_at' => '2024-01-15',
            'handover_remarks' => 'Pegawai SPPICT v1',
        ]);

        if ($decision) {
            ApplicationDecision::create([
                'application_id' => $application->id,
                'stage' => DecisionStage::Jtict,
                'decision' => $decision,
                'from_status' => ApplicationStatus::InJtict->value,
                'to_status' => ApplicationStatus::Closed->value,
                'remarks' => 'Keputusan v1.',
                'decision_date' => '2024-05-20',
                'decided_by' => null,
            ]);
        }

        return $application->fresh();
    }

    /** @param  list<int>  $completedSequences  aktiviti siap dalam v1 (tarikh 2024, anggaran bagi yang pertama) */
    private function legacyProject(Application $application, ProjectStatus $status, array $completedSequences = []): Project
    {
        $template = ProgressTemplate::activeFor($application->procurement_type_id)->load('activities');

        $project = new Project();
        $project->forceFill([
            'application_id' => $application->id,
            'agency_id' => $application->agency_id,
            'progress_template_id' => $template->id,
            'is_phased' => false,
            'source' => ProjectSource::V1,
            'legacy_reference' => 'V1-' . $application->legacy_id,
            'status' => $status,
            'contractor_name' => 'Syarikat Contoh Sdn Bhd',
            'actual_cost' => 95000,
            'start_date' => '2026-03-01',
            'end_date' => '2027-02-28',
            'legacy_notes' => 'Tempoh kontrak (SST v1): 12 bulan',
            'started_at' => '2024-06-01 09:00:00',
        ])->save();

        $phase = ProjectPhase::create(['project_id' => $project->id, 'phase_number' => 1]);
        foreach ($template->activities as $activity) {
            $completed = in_array($activity->sequence, $completedSequences, true);
            ProjectProgressActivity::create([
                'project_id' => $project->id,
                'project_phase_id' => $phase->id,
                'progress_template_activity_id' => $activity->id,
                'sequence' => $activity->sequence,
                'name' => $activity->name,
                'weight' => $activity->weight,
                'requires_document' => $activity->requires_document,
                'document_label' => $activity->document_label,
                'target_date' => null,
                'is_completed' => $completed,
                'actual_completion_date' => $completed ? '2024-07-0' . $activity->sequence : null,
                'completion_date_estimated' => $completed && $activity->sequence === min($completedSequences),
                'completed_at' => $completed ? '2024-07-0' . $activity->sequence . ' 00:00:00' : null,
            ]);
        }

        app(ProgressCalculator::class)->refresh($project->fresh());

        return $project->fresh();
    }

    /** Urus Setia melantik Pegawai Utama v2 (snapshot pengguna; pegawai v1 ditamatkan). */
    private function appointOfficer(Application $application): void
    {
        $application->officers()->whereNull('ended_at')->update(['ended_at' => today()->toDateString()]);
        $application->officers()->create(ApplicationOfficer::snapshotFrom($this->officer) + [
            'role' => OfficerRole::Primary,
            'started_at' => today()->toDateString(),
            'assigned_by' => $this->urusSetia->id,
        ]);
    }

    private function v2Application(string $title, ?Decision $decision = null): Application
    {
        $application = Application::create([
            'reference_number' => 'SPPICT/2026/' . str_pad((string) (++$this->legacyId), 4, '0', STR_PAD_LEFT),
            'agency_id' => $this->agency->id,
            'applicant_id' => $this->officer->id,
            'title' => $title,
            'estimated_cost' => 50000,
            'total_cost' => 50000,
            'status' => ApplicationStatus::Closed->value,
        ]);

        if ($decision) {
            ApplicationDecision::create([
                'application_id' => $application->id,
                'stage' => DecisionStage::Jtict,
                'decision' => $decision,
                'from_status' => ApplicationStatus::InJtict->value,
                'to_status' => ApplicationStatus::Closed->value,
                'remarks' => 'Keputusan v2.',
                'decision_date' => today(),
                'decided_by' => $this->urusSetia->id,
            ]);
        }

        return $application;
    }
}
