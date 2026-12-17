<?php

namespace Tests\Feature;

use App\Enums\ApplicationDecision as Decision;
use App\Enums\ApplicationStatus;
use App\Enums\DecisionStage;
use App\Enums\OfficerRole;
use App\Livewire\ViewApplication;
use App\Models\Agency;
use App\Models\Application;
use App\Models\ApplicationDecision;
use App\Models\ApplicationOfficer;
use App\Models\ApplicationReview;
use App\Models\User;
use App\Services\ApplicationDecisionService;
use App\Services\ApplicationReviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\Concerns\OpensJtictMeeting;
use Tests\TestCase;

/**
 * Reka bentuk Semakan Permohonan, Rekod Pra JTICT dan Rekod JTICT (diluluskan 15/12/2026): panel keputusan
 * Urus Setia, semakan pantas, pilih keputusan dalam panel, semakan awal dan dialog pengesahan.
 */
class ApplicationDecisionPanelTest extends TestCase
{
    use RefreshDatabase, OpensJtictMeeting;

    private const REMARKS = 'Sila lampirkan Slaid Pembentangan dan perincikan skop modul.';

    private Agency $agency;

    private User $urusSetia;

    private User $applicant;

    private int $sequence = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Notification::fake();

        foreach (['pengguna_biasa', 'pentadbir_urus_setia', 'pengurusan', 'superadmin'] as $role) {
            Role::findOrCreate($role);
        }

        $this->agency = Agency::create(['code' => 'JKR', 'name' => 'Agensi JKR', 'category' => 'SUK', 'is_active' => true]);
        $this->urusSetia = User::factory()->create(['name' => 'Siti Urus Setia', 'agency_id' => $this->agency->id]);
        $this->urusSetia->assignRole('pentadbir_urus_setia');
        $this->applicant = User::factory()->create(['name' => 'Ali Pemohon', 'agency_id' => $this->agency->id]);
        $this->applicant->assignRole('pengguna_biasa');
    }

    private function application(string $status, array $attributes = []): Application
    {
        $this->sequence++;
        $application = Application::create($attributes + [
            'reference_number' => 'SPPICT/2026/' . str_pad((string) $this->sequence, 4, '0', STR_PAD_LEFT),
            'agency_id' => $this->agency->id,
            'applicant_id' => $this->applicant->id,
            'title' => "Projek Panel {$this->sequence}",
            'estimated_cost' => 10000,
            'ceiling_cost' => 10500,
            'total_cost' => 10000,
            'subtotal_cost' => 0,
            'status' => $status,
            'jtict_meeting_id' => $this->openJtictMeeting(['series' => 'Bil. ' . $this->sequence . '/2026'])->id,
        ]);
        $application->officers()->create(ApplicationOfficer::snapshotFrom($this->applicant) + [
            'role' => OfficerRole::Primary,
            'started_at' => today()->subMonth(),
        ]);

        return $application;
    }

    private function complete(Application $application): Application
    {
        app(ApplicationReviewService::class)->review($application, ApplicationStatus::Complete, 'Dokumen lengkap dan teratur.', $this->urusSetia);

        return $application->fresh();
    }

    public function test_review_panel_shows_previous_remarks_and_quick_checks_to_urus_setia_only(): void
    {
        $application = $this->application('SUBMITTED');
        app(ApplicationReviewService::class)->review($application, ApplicationStatus::NeedsAmendment, self::REMARKS, $this->urusSetia);
        ApplicationReview::create(['application_id' => $application->id, 'from_status' => 'NEEDS_AMENDMENT', 'to_status' => 'SUBMITTED', 'user_id' => $this->applicant->id]);
        $application->forceFill(['status' => 'SUBMITTED'])->save();

        Livewire::actingAs($this->urusSetia)->test(ViewApplication::class, ['uuid' => $application->uuid])
            ->assertSee('Semakan Kelengkapan')
            ->assertSee('Dihantar semula selepas pindaan')
            ->assertSee('Ulasan Tidak Lengkap terdahulu')
            ->assertSee(self::REMARKS)
            ->assertSee('Semakan pantas')
            ->assertSeeInOrder(['Kertas Cadangan', 'belum dimuat naik (wajib)'])
            ->assertSeeInOrder(['Kos siling', '95% daripada siling'])
            ->assertSee('aktif dalam agensi JKR')
            ->assertSee('Tandakan Lengkap')
            ->assertSee('Tandakan Tidak Lengkap')
            ->assertSee('6 · Sejarah Semakan');

        Livewire::actingAs($this->applicant)->test(ViewApplication::class, ['uuid' => $application->uuid])
            ->assertDontSee('Semakan Kelengkapan')
            ->assertDontSee('Semakan pantas')
            ->assertSee('Sejarah Semakan');
    }

    public function test_pre_jtict_choice_is_prechecked_before_confirmation_dialog(): void
    {
        $application = $this->complete($this->application('SUBMITTED'));

        $component = Livewire::actingAs($this->urusSetia)->test(ViewApplication::class, ['uuid' => $application->uuid])
            ->assertSee('Keputusan Pra JTICT')
            ->assertSee('Semakan kelengkapan: Lengkap')
            ->assertSee('Dokumen lengkap dan teratur.')
            ->assertSeeHtml('wire:click="confirmPreJtict" disabled')
            ->call('choosePreJtict', Decision::AmendmentRequired->value)
            ->assertSet('preJtictDecision', 'AMENDMENT_REQUIRED')
            ->assertSee('Tarikh Keputusan')
            ->assertSee('dikembalikan kepada pemohon')
            // Ulasan wajib & tarikh: disemak sebelum dialog dibuka; tiada rekod disimpan
            ->call('confirmPreJtict')
            ->assertHasErrors(['preJtictRemarks', 'preJtictDate'])
            ->assertSet('showPreJtictModal', false)
            ->set('preJtictDate', today()->toDateString())
            ->set('preJtictRemarks', self::REMARKS)
            ->call('confirmPreJtict')
            ->assertHasNoErrors()
            ->assertSet('showPreJtictModal', true)
            ->assertSee('Sahkan Keputusan Pra JTICT')
            ->assertSee('Tidak boleh diubah atau dipadam.');

        $this->assertSame(0, ApplicationDecision::count());

        // Kembali mengekalkan pilihan; sahkan merekod keputusan
        $component->call('closePreJtictModal')
            ->assertSet('preJtictRemarks', self::REMARKS)
            ->call('confirmPreJtict')
            ->call('submitPreJtictDecision')
            ->assertHasNoErrors()
            ->assertSee('Keputusan Pra JTICT direkodkan: Ditolak dengan Pindaan');

        $this->assertSame('PRE_JTICT_AMENDMENT', $application->fresh()->status);
    }

    public function test_accepted_cannot_be_chosen_when_meeting_has_passed(): void
    {
        $application = $this->complete($this->application('SUBMITTED'));
        $application->jtictMeeting->forceFill(['meeting_date' => today()->subDays(2)])->save();

        Livewire::actingAs($this->urusSetia)->test(ViewApplication::class, ['uuid' => $application->uuid])
            ->assertSee('Keputusan Diterima tidak dibenarkan')
            ->assertSeeHtml('wire:click="choosePreJtict(\'ACCEPTED\')" disabled')
            ->call('choosePreJtict', Decision::Accepted->value)
            ->assertSet('preJtictDecision', '');
    }

    public function test_jtict_panel_is_locked_before_meeting_and_records_after_confirmation(): void
    {
        $application = $this->complete($this->application('SUBMITTED'));
        app(ApplicationDecisionService::class)->decide($application, DecisionStage::PreJtict, Decision::Accepted, 'Dibawa ke mesyuarat.', today(), $this->urusSetia);

        Livewire::actingAs($this->urusSetia)->test(ViewApplication::class, ['uuid' => $application->uuid])
            ->assertSee('Keputusan Mesyuarat JTICT belum boleh direkodkan.')
            ->assertSee('Keputusan Pra JTICT: Diterima')
            ->assertDontSeeHtml('chooseJtict')
            ->assertSeeHtml('wire:click="confirmJtict" disabled');

        $this->travelTo(Carbon::parse($application->jtictMeeting->meeting_date)->addDay()->setTime(10, 0));

        Livewire::actingAs($this->urusSetia)->test(ViewApplication::class, ['uuid' => $application->uuid])
            ->assertSee('Rekod keputusan hanya selepas Mesyuarat JTICT benar-benar bersidang')
            ->call('chooseJtict', Decision::Approved->value)
            ->set('jtictDate', today()->toDateString())
            ->set('jtictRemarks', 'Diluluskan dengan syarat.')
            ->call('confirmJtict')
            ->assertSet('showJtictModal', true)
            ->assertSee('Sahkan Keputusan Mesyuarat JTICT')
            ->call('submitJtictDecision')
            ->assertHasNoErrors()
            ->assertSee('Keputusan Mesyuarat JTICT direkodkan: Lulus');

        $this->assertSame('CLOSED', $application->fresh()->status);
    }

    public function test_applicant_cannot_use_new_panel_actions(): void
    {
        $application = $this->complete($this->application('SUBMITTED'));

        Livewire::actingAs($this->applicant)->test(ViewApplication::class, ['uuid' => $application->uuid])
            ->call('choosePreJtict', Decision::Accepted->value)
            ->assertForbidden();

        Livewire::actingAs($this->applicant)->test(ViewApplication::class, ['uuid' => $application->uuid])
            ->set('preJtictDecision', Decision::Accepted->value)
            ->set('preJtictDate', today()->toDateString())
            ->call('confirmPreJtict')
            ->assertForbidden();

        $this->assertSame(0, ApplicationDecision::count());
    }
}
