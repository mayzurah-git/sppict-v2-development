<?php

namespace Tests\Feature;

use App\Enums\ActivityKind;
use App\Enums\ApplicationDecision as Decision;
use App\Enums\DecisionStage;
use App\Enums\OfficerRole;
use App\Enums\ScheduleField;
use App\Exports\ProjectListExport;
use App\Livewire\Projects\ShowProject;
use App\Models\Agency;
use App\Models\Application;
use App\Models\ApplicationDecision;
use App\Models\ApplicationOfficer;
use App\Models\ProcurementType;
use App\Models\ProgressTemplate;
use App\Models\Project;
use App\Models\ProjectProgressActivity;
use App\Models\ProjectScheduleChange;
use App\Models\User;
use App\Services\ProjectMonitoringService;
use App\Services\ProjectProgressService;
use App\Services\ProjectReportService;
use Carbon\Carbon;
use Database\Seeders\ProgressTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\Concerns\OpensJtictMeeting;
use Tests\Concerns\UsesApplicationMasterData;
use Tests\TestCase;

/**
 * KP1 (docs/audit/KP1-Tempoh-Projek-SST-dan-Kontrak.md): Tempoh Projek dari Tarikh SST, maklumat kontrak, lanjutan
 * masa, bulan laporan dan maklumat tambahan aktiviti (K1–K11).
 */
class ProjectSstContractTest extends TestCase
{
    use OpensJtictMeeting, RefreshDatabase, UsesApplicationMasterData;

    private Agency $agency;

    private User $primary;

    private User $urusSetia;

    private \App\Models\Meeting $window;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(ProgressTemplateSeeder::class);
        foreach (['pengguna_biasa', 'pentadbir_urus_setia', 'pengurusan', 'superadmin'] as $role) {
            Role::findOrCreate($role);
        }

        $this->agency = Agency::create(['code' => 'JKR', 'name' => 'Agensi JKR', 'category' => 'SUK', 'is_active' => true]);
        $btm = Agency::create(['code' => 'BTM', 'name' => 'Bahagian Teknologi Maklumat', 'category' => 'SUK', 'is_active' => true]);
        $this->primary = User::factory()->create(['name' => 'Ahmad Pegawai Utama', 'agency_id' => $this->agency->id]);
        $this->primary->assignRole('pengguna_biasa');
        $this->urusSetia = User::factory()->create(['name' => 'Siti Urus Setia', 'agency_id' => $btm->id]);
        $this->urusSetia->assignRole('pentadbir_urus_setia');

        $this->travelTo(Carbon::parse('2027-05-20 10:00'));

        // KP2 (K14): tempoh kemas kini kemajuan dibuka melalui Mesyuarat JTICT (Tanda Siap memerlukan tempoh dibuka)
        $this->window = $this->openJtictMeeting(['progress_update_opens_at' => today()->subDay(), 'progress_update_deadline' => today()->addYear()]);
    }

    // --- K2, K3: Mulakan Pemantauan ---

    public function test_template_activity_kinds_are_seeded(): void
    {
        $kinds = ProgressTemplate::where('code', 'D')->sole()->activities->mapWithKeys(fn ($a) => [$a->sequence => $a->kind?->value])->all();

        $this->assertSame(['TENDER_DOC', 'PROCUREMENT', 'SST', null, 'CONTRACT_DOC', null, null, null, 'TRAINING', null], array_values($kinds));
        $this->assertSame([null, 'PROCUREMENT', 'SST'], [null, ...ProgressTemplate::where('code', 'C')->sole()->activities->take(3)->skip(1)->pluck('kind')->map->value->all()]);
    }

    public function test_pre_sst_activities_are_marked_and_have_no_target_dates(): void
    {
        $project = $this->startProject();

        // KP2 (K12): tiada tarikh sasaran aktiviti; penanda pra-SST kekal untuk paparan.
        $this->assertNull($this->activity($project, ActivityKind::TenderDocument)->target_date);
        $this->assertTrue($this->activity($project, ActivityKind::Sst)->isPreSst());
        $this->assertFalse($project->activities()->where('sequence', 4)->sole()->isPreSst());
        $this->assertFalse($project->hasSst());
    }

    // --- K4, K5, K1, K6: Tanda Siap SST ---

    public function test_completing_sst_requires_contract_details(): void
    {
        $project = $this->startProject();
        $sst = $this->activity($project, ActivityKind::Sst);
        $this->upload($project, $sst);

        try {
            $this->progress()->completeActivity($sst, $this->primary, '2027-03-10', null);
            $this->fail('Jangkaan ValidationException');
        } catch (ValidationException $e) {
            $this->assertEqualsCanonicalizing(
                ['contract.contract_start_date', 'contract.contract_end_date', 'contract.contractor_name', 'contract.contract_value'],
                array_keys($e->errors()));
        }

        $this->assertFalse($sst->fresh()->is_completed);
        $this->assertFalse($project->fresh()->hasSst());
    }

    public function test_contract_dates_and_value_are_validated(): void
    {
        $project = $this->startProject();
        $sst = $this->activity($project, ActivityKind::Sst);
        $this->upload($project, $sst);

        foreach ([
            [['contract_end_date' => '2027-03-01'], 'contract.contract_end_date'],  // sebelum Tarikh Mula Kontrak
            [['contract_start_date' => '2027-01-01', 'contract_end_date' => '2027-03-05'], 'contract.contract_end_date'],  // sebelum Tarikh SST
            [['contract_value' => 'abc'], 'contract.contract_value'],
            [['contract_value' => '0'], 'contract.contract_value'],
        ] as [$override, $key]) {
            try {
                $this->progress()->completeActivity($sst, $this->primary, '2027-03-10', null, [], $override + $this->contract());
                $this->fail("Jangkaan ralat {$key}");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey($key, $e->errors());
            }
        }
    }

    public function test_sst_sets_project_period_and_records_contract(): void
    {
        $project = $this->startProject();
        $sst = $this->activity($project, ActivityKind::Sst);
        $this->upload($project, $sst);

        $this->progress()->completeActivity($sst, $this->primary, '2027-03-10', 'SST ditandatangani.', [], $this->contract());

        $project->refresh();
        $this->assertTrue($project->hasSst());
        $this->assertSame(
            ['2027-03-10', '2027-04-01', '2030-03-31', 'MMZ System Sdn Bhd', '331500.00', 'SST/BTM/2027/01', '2027-03-10', '2030-03-31'],
            [$project->sst_date->toDateString(), $project->start_date->toDateString(), $project->end_date->toDateString(), $project->contractor_name,
                $project->actual_cost, $project->contract_reference, $project->planned_start_date->toDateString(), $project->planned_end_date->toDateString()]);
        $this->assertSame($this->primary->id, $project->contract_recorded_by);
        $this->assertSame('3 tahun', $project->contractDurationLabel());

        // Perubahan tempoh direkodkan dalam sejarah pindaan jadual
        $changes = ProjectScheduleChange::where('project_id', $project->id)->get();
        $this->assertSame([ScheduleField::PlannedStartDate, ScheduleField::PlannedEndDate], $changes->pluck('field')->all());
        $this->assertSame(['2027-03-01', '2027-12-31'], $changes->map(fn ($c) => $c->old_value->toDateString())->all());
        $this->assertStringContainsString('Tempoh Projek ditetapkan mengikut SST: Tarikh SST 10/03/2027 hingga Tarikh Tamat Kontrak 31/03/2030.', $changes->first()->justification);
    }

    public function test_sst_through_the_screen_shows_contract_section(): void
    {
        $project = $this->startProject();
        $sst = $this->activity($project, ActivityKind::Sst);
        $this->upload($project, $sst);

        $component = Livewire::actingAs($this->primary)->test(ShowProject::class, ['uuid' => $project->uuid])
            ->assertSee('Maklumat kontrak akan direkodkan semasa aktiviti')
            ->assertSee('Anggaran, sehingga SST ditanda siap')
            ->call('openActivityModal', $sst->uuid)
            ->assertSet('requiresContract', true)
            ->assertSee('Tarikh Dilaksanakan di atas ialah')
            ->set('completionDate', '2027-03-10');

        foreach ($this->contract() as $key => $value) {
            $component->set("contract.{$key}", $value);
        }

        $component->call('completeActivity')
            ->assertHasNoErrors()
            ->assertSee('Maklumat kontrak direkodkan dan Tempoh Projek kini bermula dari Tarikh SST.')
            ->assertSee('Tarikh SST hingga Tarikh Tamat Kontrak')
            ->assertSee('MMZ System Sdn Bhd')
            ->assertSee('RM 331,500.00')
            ->assertSee('3 tahun')
            ->assertSee('SST/BTM/2027/01');

        // Aktiviti selain SST tidak memaparkan borang kontrak
        Livewire::actingAs($this->primary)->test(ShowProject::class, ['uuid' => $project->uuid])
            ->call('openActivityModal', $this->activity($project, ActivityKind::Procurement)->uuid)
            ->assertSet('requiresContract', false)
            ->assertDontSee('Tarikh Dilaksanakan di atas ialah');
    }

    // --- K9: lanjutan masa; tarikh mula dikunci ---

    public function test_after_sst_start_is_locked_and_end_change_extends_contract(): void
    {
        $project = $this->projectWithSst();

        $count = $this->monitoring()->amendSchedule($project, $this->primary, [
            'planned_start_date' => '2027-01-01',   // diabaikan: dikunci pada Tarikh SST
            'planned_end_date' => '2030-09-30',
        ], 'Lanjutan masa (EOT) 6 bulan.');

        $project->refresh();
        $this->assertSame(1, $count);
        $this->assertSame('2027-03-10', $project->planned_start_date->toDateString());
        $this->assertSame('2030-09-30', $project->planned_end_date->toDateString());
        $this->assertSame('2030-09-30', $project->end_date->toDateString(), 'Tarikh Tamat Kontrak mengikut EOT');
        $this->assertSame('Lanjutan masa (EOT) 6 bulan.', ProjectScheduleChange::latest('id')->first()->justification);
    }

    // --- KP2 (K14, K15, K18): tempoh kemas kini kemajuan ---

    public function test_activity_updates_are_locked_outside_the_update_window(): void
    {
        $project = $this->startProject();
        $procurement = $this->activity($project, ActivityKind::Procurement);
        $this->upload($project, $procurement);   // muat naik dokumen dibenarkan bila-bila masa (K15)

        // Tempoh mesyuarat ditutup
        $this->window->update(['progress_update_opens_at' => today()->subDays(30), 'progress_update_deadline' => today()->subDay()]);
        $next = $this->openJtictMeeting(['series' => 'Bil. 2/2027', 'progress_update_opens_at' => today()->addDays(10), 'progress_update_deadline' => today()->addDays(20)]);

        try {
            $this->progress()->completeActivity($procurement, $this->primary, '2027-05-01', null);
            $this->fail('Jangkaan ValidationException');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Tempoh kemas kini kemajuan projek ditutup', $e->errors()['activity'][0]);
            $this->assertStringContainsString($next->progress_update_opens_at->format('d/m/Y'), $e->errors()['activity'][0]);
        }
        $this->assertFalse($procurement->fresh()->is_completed);

        Livewire::actingAs($this->primary)->test(ShowProject::class, ['uuid' => $project->uuid])
            ->assertSee('Tempoh kemas kini kemajuan ditutup.')
            ->call('openActivityModal', $procurement->uuid)
            ->assertSee('Dokumen sokongan boleh dimuat naik, tetapi Tanda Siap');

        // Tempoh dibuka semula: Tanda Siap dibenarkan
        $this->travelTo(today()->addDays(10));
        $this->progress()->completeActivity($procurement->fresh(), $this->primary, today()->toDateString(), null);
        $this->assertTrue($procurement->fresh()->is_completed);

        Livewire::actingAs($this->primary)->test(ShowProject::class, ['uuid' => $project->uuid])
            ->assertSee('Tempoh kemas kini kemajuan dibuka');
    }

    public function test_urus_setia_opens_updates_for_one_project_with_remarks(): void
    {
        $project = $this->startProject();
        $procurement = $this->activity($project, ActivityKind::Procurement);
        $this->upload($project, $procurement);
        $this->window->update(['progress_update_opens_at' => today()->subDays(30), 'progress_update_deadline' => today()->subDay()]);

        $this->assertFalse($this->primary->can('openProgressUpdate', $project));
        $this->assertTrue($this->urusSetia->can('openProgressUpdate', $project));

        $window = app(\App\Services\ProgressUpdateWindow::class);
        try {
            $window->openForProject($project, $this->urusSetia, today()->addDays(90)->toDateString(), '');
            $this->fail('Jangkaan ValidationException');
        } catch (ValidationException $e) {
            $this->assertEqualsCanonicalizing(['openUntil', 'openRemarks'], array_keys($e->errors()));
        }

        Livewire::actingAs($this->urusSetia)->test(ShowProject::class, ['uuid' => $project->uuid])
            ->assertSee('Buka Kemas Kini Khas')
            ->call('openUpdateModal')
            ->set('openUntil', today()->addDays(7)->toDateString())
            ->set('openRemarks', 'Pembetulan tarikh perolehan atas permintaan pegawai.')
            ->call('saveUpdateOpening')
            ->assertHasNoErrors()
            ->assertSee('Kemas kini kemajuan dibuka secara khas');

        $opening = \App\Models\ProjectUpdateOpening::sole();
        $this->assertSame([$this->urusSetia->id, 'Pembetulan tarikh perolehan atas permintaan pegawai.'], [$opening->opened_by, $opening->remarks]);

        // Pegawai boleh Tanda Siap semasa pembukaan khas; projek lain tidak terjejas
        $this->progress()->completeActivity($procurement, $this->primary, '2027-05-01', null);
        $this->assertTrue($procurement->fresh()->is_completed);
        $this->assertFalse($window->isOpen($this->startProject()));

        // Tamat tempoh pembukaan khas
        $this->travelTo(today()->addDays(8));
        $this->assertFalse($window->isOpen($project->fresh()));
        $this->assertThrows(fn () => $opening->update(['remarks' => 'Ubah']), \LogicException::class);
    }

    // --- Batal tanda SST ---

    public function test_uncompleting_sst_returns_to_estimated_period_and_keeps_contract(): void
    {
        $project = $this->projectWithSst();
        $sst = $this->activity($project, ActivityKind::Sst);

        $this->progress()->uncompleteActivity($sst, $this->primary, 'Tarikh SST tersilap.');

        $project->refresh();
        $this->assertFalse($project->hasSst());
        $this->assertSame('MMZ System Sdn Bhd', $project->contractor_name);

        Livewire::actingAs($this->primary)->test(ShowProject::class, ['uuid' => $project->uuid])
            ->call('openActivityModal', $sst->uuid)
            ->assertSet('requiresContract', true)
            ->assertSet('contract.contractor_name', 'MMZ System Sdn Bhd')
            ->assertSet('contract.contract_end_date', '2030-03-31');
    }

    // --- K8: satu SST bagi projek berfasa ---

    public function test_second_sst_in_a_phased_project_does_not_ask_for_contract_again(): void
    {
        $application = $this->approvedApplication();
        $all = $this->dates();
        $project = $this->monitoring()->start($application, $this->primary, ['is_phased' => true, 'planned_start_date' => '2027-03-01', 'planned_end_date' => '2027-12-31',
            'phases' => [['name' => 'Fasa 1', 'activities' => $all], ['name' => 'Fasa 2', 'activities' => $all]]]);

        [$first, $second] = $project->activities()->where('kind', 'SST')->orderBy('project_phase_id')->get()->all();
        $this->upload($project, $first);
        $this->upload($project, $second);

        $this->progress()->completeActivity($first, $this->primary, '2027-03-10', null, [], $this->contract());
        $this->progress()->completeActivity($second, $this->primary, '2027-04-10', null);   // tiada maklumat kontrak

        $this->assertSame('2027-03-10', $project->fresh()->sst_date->toDateString());
    }

    // --- K11: maklumat tambahan aktiviti ---

    public function test_optional_activity_details_are_saved_and_validated(): void
    {
        $project = $this->startProject();
        $procurement = $this->activity($project, ActivityKind::Procurement);
        $this->upload($project, $procurement);

        try {
            $this->progress()->completeActivity($procurement, $this->primary, '2027-02-20', null, ['advert_start_date' => '2027-02-10', 'advert_end_date' => '2027-02-01']);
            $this->fail('Jangkaan ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('details.advert_end_date', $e->errors());
        }

        $this->progress()->completeActivity($procurement, $this->primary, '2027-02-20', null, ['advert_start_date' => '2027-02-01', 'advert_end_date' => '2027-02-15', 'lain' => 'abaikan']);
        $this->assertSame(['advert_start_date' => '2027-02-01', 'advert_end_date' => '2027-02-15'], $procurement->fresh()->details);

        // Medan pilihan boleh dikosongkan; aktiviti tanpa medan tambahan mengabaikan input
        $kickoff = $project->activities()->where('sequence', 4)->sole();
        $this->upload($project, $kickoff);
        $this->progress()->completeActivity($kickoff, $this->primary, '2027-03-15', null, ['training_venue' => 'Bilik Bunga Raya']);
        $this->assertNull($kickoff->fresh()->details);

        $training = $this->activity($project, ActivityKind::Training);
        $this->progress()->completeActivity($training, $this->primary, '2027-05-01', null, ['training_venue' => 'Bilik Bunga Raya']);
        $this->assertSame(['Tempat Latihan' => 'Bilik Bunga Raya'], $training->fresh()->detailLines());

        Livewire::actingAs($this->primary)->test(ShowProject::class, ['uuid' => $project->uuid])
            ->assertSee('Tarikh Mula Iklan: 01/02/2027')
            ->assertSee('Tempat Latihan: Bilik Bunga Raya')
            ->call('openActivityModal', $this->activity($project, ActivityKind::ContractDocument)->uuid)
            ->assertSee('Tarikh Duti Setem');
    }

    // --- K7: bulan laporan ---

    public function test_monthly_reports_start_from_the_month_monitoring_started(): void
    {
        $project = $this->startProject();   // dimulakan 20/05/2027; Tarikh Mula Projek (anggaran) 01/03/2027

        $this->assertSame([[2027, 5]], app(ProjectReportService::class)->availablePeriods($project));

        $project->forceFill(['started_at' => '2027-04-02 09:00:00'])->save();
        $this->assertSame([[2027, 5], [2027, 4]], app(ProjectReportService::class)->availablePeriods($project->fresh()));
    }

    public function test_jtict_approval_date_is_shown_in_the_header_cards(): void
    {
        $application = $this->approvedApplication();   // Lulus JTICT 05/01/2027

        Livewire::actingAs($this->primary)->test(\App\Livewire\Projects\ProjectSetup::class, ['application' => $application->uuid])
            ->assertSee('Lulus JTICT · 05/01/2027');

        $project = $this->monitoring()->start($application, $this->primary, ['is_phased' => false, 'planned_start_date' => '2027-03-01', 'planned_end_date' => '2027-12-31', 'phases' => [['activities' => $this->dates()]]]);
        Livewire::actingAs($this->primary)->test(ShowProject::class, ['uuid' => $project->uuid])
            ->assertSeeInOrder(['Jabatan/Agensi:', 'Lulus JTICT:', '05/01/2027', 'Pegawai Utama:']);
    }

    public function test_export_includes_contract_columns(): void
    {
        $project = $this->projectWithSst();
        $export = new ProjectListExport(Project::whereKey($project->id)->with(['application', 'agency', 'progressTemplate'])->withCount('phases')->get());

        $row = array_combine($export->headings(), $export->array()[0]);
        $this->assertSame(['10/03/2027', '01/04/2027', '31/03/2030', 'MMZ System Sdn Bhd', 331500.0],
            [$row['Tarikh SST'], $row['Tarikh Mula Kontrak'], $row['Tarikh Tamat Kontrak'], $row['Nama Syarikat'], $row['Nilai Kontrak (RM)']]);
    }

    // --- PEMBANTU ---

    private function monitoring(): ProjectMonitoringService
    {
        return app(ProjectMonitoringService::class);
    }

    private function progress(): ProjectProgressService
    {
        return app(ProjectProgressService::class);
    }

    private function contract(): array
    {
        return [
            'contract_start_date' => '2027-04-01',
            'contract_end_date' => '2030-03-31',
            'contractor_name' => 'MMZ System Sdn Bhd',
            'contract_value' => '331500',
            'contract_reference' => 'SST/BTM/2027/01',
        ];
    }

    private function projectWithSst(): Project
    {
        $project = $this->startProject();
        $sst = $this->activity($project, ActivityKind::Sst);
        $this->upload($project, $sst);
        $this->progress()->completeActivity($sst, $this->primary, '2027-03-10', null, [], $this->contract());

        return $project->fresh();
    }

    /** Templat D: pra-SST Jan–Feb 2027 (sebelum Tarikh Mula Projek anggaran 01/03/2027), selebihnya Apr–Dis 2027. */
    private function startProject(): Project
    {
        return $this->monitoring()->start($this->approvedApplication(), $this->primary, [
            'is_phased' => false,
            'planned_start_date' => '2027-03-01',
            'planned_end_date' => '2027-12-31',
            'phases' => [['activities' => $this->dates()]],
        ]);
    }

    private function dates(): array
    {
        $map = [1 => '2027-01-15', 2 => '2027-02-15', 3 => '2027-02-28', 4 => '2027-04-15', 5 => '2027-05-15', 6 => '2027-08-15', 7 => '2027-09-15', 8 => '2027-10-15', 9 => '2027-11-15', 10 => '2027-12-15'];

        return collect($map)->mapWithKeys(fn ($date, $sequence) => [$this->templateId($sequence) => $date])->all();
    }

    private function templateId(int $sequence): int
    {
        return ProgressTemplate::where('code', 'D')->sole()->activities->firstWhere('sequence', $sequence)->id;
    }

    private function activity(Project $project, ActivityKind $kind): ProjectProgressActivity
    {
        return $project->activities()->where('kind', $kind->value)->firstOrFail();
    }

    private function upload(Project $project, ProjectProgressActivity $activity): void
    {
        if ($activity->requires_document) {
            $this->progress()->uploadAttachment($project, $this->primary, UploadedFile::fake()->createWithContent('dokumen.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF"), activity: $activity);
        }
    }

    private int $sequence = 0;

    private function approvedApplication(): Application
    {
        $this->sequence++;
        $application = Application::create([
            'reference_number' => 'SPPICT/2027/' . str_pad((string) $this->sequence, 4, '0', STR_PAD_LEFT),
            'agency_id' => $this->agency->id,
            'applicant_id' => $this->primary->id,
            'title' => "Projek SST {$this->sequence}",
            'procurement_type_id' => $this->masterId(ProcurementType::class, 'pembangunan_aplikasi'),
            'estimated_cost' => 300000,
            'total_cost' => 300000,
            'status' => 'CLOSED',
        ]);
        $application->officers()->create(ApplicationOfficer::snapshotFrom($this->primary) + ['role' => OfficerRole::Primary, 'started_at' => '2026-12-01']);

        foreach ([Decision::Accepted, Decision::Approved] as $item) {
            ApplicationDecision::create([
                'application_id' => $application->id,
                'stage' => $item->stage(),
                'decision' => $item,
                'from_status' => $item->stage() === DecisionStage::PreJtict ? 'COMPLETE' : 'IN_JTICT',
                'to_status' => $item->targetStatus()->value,
                'remarks' => 'Ulasan keputusan ujian.',
                'decision_date' => '2027-01-05',
                'decided_by' => $this->urusSetia->id,
            ]);
        }

        return $application->fresh();
    }
}
