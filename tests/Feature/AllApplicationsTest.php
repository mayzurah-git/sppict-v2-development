<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Livewire\Applications\AllApplications;
use App\Models\Agency;
use App\Models\Application;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Senarai Permohonan Urus Setia (reka bentuk diluluskan 14/12/2026): semua permohonan v2 semua agensi,
 * tanpa draf pemohon lain dan tanpa rekod SPPICT v1.
 */
class AllApplicationsTest extends TestCase
{
    use RefreshDatabase;

    private Agency $agency;

    private Agency $otherAgency;

    private User $urusSetia;

    private User $applicant;

    private int $sequence = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-14 09:00');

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

    private function application(string $status, array $attributes = [], ?string $updatedAt = null): Application
    {
        $this->sequence++;

        $application = Application::create($attributes + [
            'reference_number' => 'SPPICT/2026/' . str_pad((string) $this->sequence, 4, '0', STR_PAD_LEFT),
            'agency_id' => $this->agency->id,
            'applicant_id' => $this->applicant->id,
            'title' => "Projek Senarai {$this->sequence}",
            'estimated_cost' => 10000,
            'status' => $status,
        ]);

        if ($updatedAt) {
            Application::whereKey($application->id)->toBase()->update(['updated_at' => $updatedAt]);
        }

        return $application;
    }

    public function test_only_active_urus_setia_can_open_page_and_menu_links_to_it(): void
    {
        $this->actingAs($this->applicant)->get(route('applications.all'))->assertForbidden();

        $management = User::factory()->create(['agency_id' => $this->agency->id]);
        $management->assignRole('pengurusan');
        $this->actingAs($management)->get(route('applications.all'))->assertForbidden();

        $this->actingAs($this->urusSetia)->get(route('applications.all'))
            ->assertOk()
            ->assertSee('Aliran permohonan')
            ->assertSee('Dihantar – menunggu semakan')
            ->assertSee('href="' . route('applications.all') . '"', false)
            // Menu "Semakan Permohonan" membuka Senarai Permohonan berstatus Dihantar (15/12/2026).
            ->assertSee('href="' . e(route('applications.all', ['status' => 'SUBMITTED'])) . '"', false);
    }

    public function test_counts_and_list_exclude_applicant_drafts_and_v1_records(): void
    {
        $submitted = $this->application('SUBMITTED', ['agency_id' => $this->otherAgency->id]);
        $complete = $this->application('COMPLETE');
        $this->application('DRAFT', ['title' => 'Draf Pemohon Lain']);
        $legacy = $this->application('SUBMITTED', ['title' => 'Rekod Lama v1']);
        Application::whereKey($legacy->id)->toBase()->update(['source' => 'V1']);
        $mine = $this->application('DRAFT', ['applicant_id' => $this->urusSetia->id, 'title' => 'Draf Bagi Pihak Agensi']);

        $component = Livewire::actingAs($this->urusSetia)->test(AllApplications::class)
            ->assertSet('stage', 'SUBMITTED')
            ->assertSee($submitted->title)
            ->assertDontSee($complete->title)
            ->assertDontSee('Draf Pemohon Lain')
            ->assertDontSee('Rekod Lama v1')
            ->assertSee('Draf saya · 1');

        $stages = $component->viewData('stages');
        $this->assertSame(2, $stages['ALL']['count']);
        $this->assertSame(1, $stages['SUBMITTED']['count']);
        $this->assertSame(1, $stages['COMPLETE']['count']);
        $this->assertSame('us', $stages['SUBMITTED']['who']);
        $this->assertSame('pemohon', $stages['NEEDS_AMENDMENT']['who']);

        $component->call('setStage', 'ALL')
            ->assertSee($submitted->title)->assertSee($complete->title)->assertDontSee('Draf Pemohon Lain')
            ->call('setStage', 'DRAFT')->assertSet('stage', 'SUBMITTED')
            ->call('setStage', 'bukan-status')->assertSet('stage', 'SUBMITTED')
            ->call('toggleMine')
            ->assertSee('Draf Bagi Pihak Agensi')->assertDontSee('Draf Pemohon Lain')->assertDontSee($submitted->title)
            ->assertSee('Kemaskini')
            ->set('agency', (string) $this->otherAgency->id)
            ->assertDontSee($mine->title);

        $this->assertNotNull($mine);
    }

    public function test_days_in_status_marks_long_waits_for_urus_setia_in_amber(): void
    {
        $this->application('SUBMITTED', ['title' => 'Lama Menunggu'], '2026-11-20 10:00:00');
        $this->application('SUBMITTED', ['title' => 'Baru Dihantar'], '2026-12-10 10:00:00');
        $this->application('NEEDS_AMENDMENT', ['title' => 'Pemohon Lambat'], '2026-11-01 10:00:00');

        $component = Livewire::actingAs($this->urusSetia)->test(AllApplications::class)
            ->set('sort', 'old');

        $html = $component->html();
        $this->assertLessThan(strpos($html, 'Baru Dihantar'), strpos($html, 'Lama Menunggu'));
        $this->assertStringContainsString('tabular-nums text-amber-700">24 hari', $html);
        $this->assertStringContainsString('tabular-nums text-slate-900">4 hari', $html);
        $this->assertStringContainsString('sejak 20/11/2026', $html);
        $component->assertSee('Semak');

        // Menunggu pemohon: tiada penanda amber walaupun lama.
        $component->call('setStage', ApplicationStatus::NeedsAmendment->value)
            ->assertSee('Pemohon Lambat')->assertSee('43 hari')->assertDontSee('text-amber-700', false);
    }
}
