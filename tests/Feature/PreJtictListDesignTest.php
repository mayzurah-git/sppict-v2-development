<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Livewire\PreJtictList;
use App\Models\Agency;
use App\Models\Application;
use App\Models\Meeting;
use App\Models\User;
use App\Services\ApplicationReviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\Concerns\OpensJtictMeeting;
use Tests\TestCase;

/**
 * Keputusan Pra JTICT (reka bentuk diluluskan 15/12/2026): kad mengikut Mesyuarat JTICT sasaran, penapis
 * mesyuarat & agensi, susunan ikut tarikh disahkan Lengkap dan penanda amber >= 14 hari.
 */
class PreJtictListDesignTest extends TestCase
{
    use RefreshDatabase, OpensJtictMeeting;

    private Agency $agency;

    private Agency $otherAgency;

    private User $urusSetia;

    private User $applicant;

    private int $sequence = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-15 09:00');

        foreach (['pengguna_biasa', 'pentadbir_urus_setia', 'pengurusan', 'superadmin'] as $role) {
            Role::findOrCreate($role);
        }

        $this->agency = Agency::create(['code' => 'JKR', 'name' => 'Agensi JKR', 'category' => 'SUK', 'is_active' => true]);
        $this->otherAgency = Agency::create(['code' => 'JPN', 'name' => 'Jabatan Pendidikan', 'category' => 'SUK', 'is_active' => true]);
        $this->urusSetia = User::factory()->create(['agency_id' => $this->agency->id]);
        $this->urusSetia->assignRole('pentadbir_urus_setia');
        $this->applicant = User::factory()->create(['agency_id' => $this->agency->id]);
        $this->applicant->assignRole('pengguna_biasa');
    }

    private function completed(string $title, Meeting $meeting, string $completedAt, ?Agency $agency = null): Application
    {
        $this->sequence++;
        $application = Application::create([
            'reference_number' => 'SPPICT/2026/' . str_pad((string) $this->sequence, 4, '0', STR_PAD_LEFT),
            'agency_id' => ($agency ?? $this->agency)->id,
            'applicant_id' => $this->applicant->id,
            'title' => $title,
            'estimated_cost' => 10000,
            'status' => 'SUBMITTED',
            'jtict_meeting_id' => $meeting->id,
        ]);

        $this->travelTo($completedAt);
        app(ApplicationReviewService::class)->review($application, ApplicationStatus::Complete, null, $this->urusSetia);
        $this->travelTo('2026-12-15 09:00');

        return $application;
    }

    public function test_meeting_tiles_filters_sorting_and_aging_marker(): void
    {
        $open = $this->openJtictMeeting(['series' => 'Bil. 1/2027', 'meeting_date' => '2027-01-21']);
        $passed = $this->openJtictMeeting(['series' => 'Bil. 4/2026', 'meeting_date' => '2026-12-10']);

        $this->completed('Projek Lama Menunggu', $passed, '2026-11-24 10:00');
        $this->completed('Projek Baru Lengkap', $open, '2026-12-12 10:00');
        $this->completed('Projek Agensi Lain', $open, '2026-12-08 10:00', $this->otherAgency);

        $component = Livewire::actingAs($this->urusSetia)->test(PreJtictList::class)
            ->assertSee('Mengikut Mesyuarat JTICT sasaran')
            ->assertSee('1 permohonan tidak boleh Diterima')
            ->assertSee('JTICTNS Bil. 1/2027 · 21/01/2027')
            ->assertSee('Dalam 37 hari · dibuka')
            ->assertSee('Diterima tidak dibenarkan.')
            ->assertSeeInOrder(['Projek Lama Menunggu', 'Projek Agensi Lain', 'Projek Baru Lengkap']);

        $html = $component->html();
        $this->assertStringContainsString('tabular-nums text-amber-700">21 hari', $html);
        $this->assertStringContainsString('tabular-nums text-slate-900">3 hari', $html);

        $tiles = $component->viewData('tiles');
        $this->assertSame([(string) $open->id, (string) $passed->id], $tiles->pluck('id')->all(), 'Mesyuarat sah dahulu');
        $this->assertSame([2, 1], $tiles->pluck('count')->all());

        $component->set('sort', 'new')
            ->assertSeeInOrder(['Projek Baru Lengkap', 'Projek Agensi Lain', 'Projek Lama Menunggu'])
            ->call('setMeeting', (string) $open->id)
            ->assertSee('Permohonan untuk mesyuarat ini boleh Diterima.')
            ->assertDontSee('Projek Lama Menunggu')
            ->set('agency', (string) $this->otherAgency->id)
            ->assertSee('Projek Agensi Lain')
            ->assertDontSee('Projek Baru Lengkap')
            ->call('setMeeting', 'bukan-id')
            ->assertSet('meeting', '');
    }
}
