<?php

namespace Tests\Feature;

use App\Enums\ApplicationDecision as Decision;
use App\Enums\ApplicationStatus;
use App\Enums\DecisionStage;
use App\Livewire\JtictList;
use App\Models\Agency;
use App\Models\Application;
use App\Models\Meeting;
use App\Models\User;
use App\Services\ApplicationDecisionService;
use App\Services\ApplicationReviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\Concerns\OpensJtictMeeting;
use Tests\TestCase;

/**
 * Keputusan Mesyuarat JTICT (reka bentuk diluluskan 15/12/2026): kad mengikut Mesyuarat JTICT dengan
 * kemajuan X/Y direkod, tab kumpulan (lalai Sedia diputuskan), susunan ikut tarikh mesyuarat dan
 * penanda amber jika mesyuarat telah bersidang >= 14 hari.
 */
class JtictListDesignTest extends TestCase
{
    use RefreshDatabase, OpensJtictMeeting;

    private const NOW = '2026-12-15 09:00';

    private Agency $agency;

    private User $urusSetia;

    private User $applicant;

    private int $sequence = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Notification::fake();
        $this->travelTo(self::NOW);

        foreach (['pengguna_biasa', 'pentadbir_urus_setia', 'pengurusan', 'superadmin'] as $role) {
            Role::findOrCreate($role);
        }

        $this->agency = Agency::create(['code' => 'JKR', 'name' => 'Agensi JKR', 'category' => 'SUK', 'is_active' => true]);
        $this->urusSetia = User::factory()->create(['agency_id' => $this->agency->id]);
        $this->urusSetia->assignRole('pentadbir_urus_setia');
        $this->applicant = User::factory()->create(['agency_id' => $this->agency->id]);
        $this->applicant->assignRole('pengguna_biasa');
    }

    /** Permohonan Dalam Proses JTICT: Lengkap dan Pra JTICT Diterima pada $acceptedAt. */
    private function inJtict(string $title, Meeting $meeting, string $acceptedAt): Application
    {
        $this->sequence++;
        $this->travelTo($acceptedAt);
        $application = Application::create([
            'reference_number' => 'SPPICT/2026/' . str_pad((string) $this->sequence, 4, '0', STR_PAD_LEFT),
            'agency_id' => $this->agency->id,
            'applicant_id' => $this->applicant->id,
            'title' => $title,
            'estimated_cost' => 10000,
            'status' => 'SUBMITTED',
            'jtict_meeting_id' => $meeting->id,
        ]);
        app(ApplicationReviewService::class)->review($application, ApplicationStatus::Complete, null, $this->urusSetia);
        app(ApplicationDecisionService::class)->decide($application->fresh(), DecisionStage::PreJtict, Decision::Accepted, null, today(), $this->urusSetia);
        $this->travelTo(self::NOW);

        return $application->fresh();
    }

    public function test_meeting_tiles_tabs_sorting_and_aging_marker(): void
    {
        $recent = $this->openJtictMeeting(['series' => 'Bil. 4/2026', 'meeting_date' => '2026-12-10']);
        $older = $this->openJtictMeeting(['series' => 'Bil. 3/2026', 'meeting_date' => '2026-11-20']);
        $upcoming = $this->openJtictMeeting(['series' => 'Bil. 1/2027', 'meeting_date' => '2027-01-21']);

        $this->inJtict('Projek Bersidang Baru', $recent, '2026-12-01 10:00');
        $decided = $this->inJtict('Projek Telah Direkod', $recent, '2026-12-02 10:00');
        $this->inJtict('Projek Bersidang Lama', $older, '2026-11-10 10:00');
        $this->inJtict('Projek Akan Datang', $upcoming, '2026-12-14 10:00');
        app(ApplicationDecisionService::class)->decide($decided->fresh(), DecisionStage::Jtict, Decision::Approved, 'Mesyuarat JTICT bersetuju dengan cadangan projek ini.', today(), $this->urusSetia);

        $component = Livewire::actingAs($this->urusSetia)->test(JtictList::class)
            ->assertSee('Mengikut Mesyuarat JTICT')
            ->assertSee('Semua dalam proses JTICT')
            ->assertSee('2 sedia diputuskan')
            ->assertSee('Bersidang 5 hari lalu')
            ->assertSee('1/2 direkod')
            ->assertSee('0/1 direkod')
            ->assertSee('Dalam 37 hari · keputusan belum boleh direkod')
            ->assertSeeInOrder(['Projek Bersidang Lama', 'Projek Bersidang Baru'])
            ->assertDontSee('Projek Akan Datang')
            ->assertDontSee('Projek Telah Direkod');

        $this->assertSame(3, $component->viewData('total'));
        $tiles = $component->viewData('tiles');
        $this->assertSame([(string) $recent->id, (string) $older->id, (string) $upcoming->id], $tiles->pluck('id')->all(), 'Telah bersidang (terkini) dahulu');
        $this->assertSame([1, 1, 1], $tiles->pluck('count')->all());

        $html = $component->html();
        $this->assertMatchesRegularExpression('/text-amber-700">\s*Bersidang 25 hari lalu/', $html);
        $this->assertMatchesRegularExpression('/text-green-800">\s*Bersidang 5 hari lalu/', $html);

        $component->call('setTab', 'waiting')
            ->assertSet('tab', 'waiting')
            ->assertSee('Projek Akan Datang')
            ->assertSee('Dalam 37 hari')
            ->assertDontSee('Projek Bersidang Lama')
            ->call('setTab', 'bukan-tab')
            ->assertSet('tab', 'ready')
            ->call('setMeeting', (string) $older->id)
            ->assertSee('Projek Bersidang Lama')
            ->assertDontSee('Projek Bersidang Baru')
            ->call('setMeeting', '')
            ->set('search', 'Baru')
            ->assertSee('Projek Bersidang Baru')
            ->assertDontSee('Projek Bersidang Lama')
            ->call('setMeeting', 'bukan-id')
            ->assertSet('meeting', '');
    }
}
