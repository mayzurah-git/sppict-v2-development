<?php

namespace Tests\Feature;

use App\Enums\InactiveReason;
use App\Enums\OfficerRole;
use App\Enums\UserStatus;
use App\Livewire\Users\ManageUsers;
use App\Models\Agency;
use App\Models\Application;
use App\Models\ApplicationOfficer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Senarai Pengguna Urus Setia (reka bentuk diluluskan 15/12/2026): kad ringkasan boleh klik, tab Aktif lalai,
 * amaran awal tiada log masuk >= 5 bulan, tarikh pautan kata laluan, lencana Permohonan Pendaftaran dan
 * amaran Pegawai Bertanggungjawab sebelum simpan / nyahaktif.
 */
class UrusSetiaUserListDesignTest extends TestCase
{
    use RefreshDatabase;

    private Agency $agency;

    private User $urusSetia;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-15 09:00');
        config(['sppict.dormancy.months' => 6]);

        foreach (['pengguna_biasa', 'pentadbir_urus_setia', 'pengurusan', 'superadmin'] as $role) {
            Role::findOrCreate($role);
        }

        $this->agency = Agency::create(['code' => 'JKR', 'name' => 'Agensi JKR', 'category' => 'SUK', 'is_active' => true]);
        $this->urusSetia = $this->person('pentadbir_urus_setia', ['name' => 'Saya Urus Setia', 'last_login_at' => now()]);
    }

    private function person(string $role, array $attributes = []): User
    {
        $user = User::factory()->create(['agency_id' => $this->agency->id] + $attributes);
        $user->assignRole($role);

        return $user;
    }

    public function test_summary_tiles_tabs_and_login_markers(): void
    {
        $this->person('pengguna_biasa', ['name' => 'Ali Baru Log Masuk', 'last_login_at' => now()->subDays(3)]);
        $this->person('pengurusan', ['name' => 'Bakar Lama Tidak Log Masuk', 'last_login_at' => now()->subMonths(5)->subDays(10)]);
        $never = $this->person('pengguna_biasa', ['name' => 'Chong Belum Log Masuk', 'last_login_at' => null]);
        $this->person('pentadbir_urus_setia', ['name' => 'Dina Urus Setia', 'last_login_at' => now()->subDay()]);
        $this->person('pengguna_biasa', ['name' => 'Eka Bersara', 'status' => UserStatus::Inactive, 'inactive_reason' => InactiveReason::Retired, 'status_changed_at' => now()->subMonth()]);
        User::factory()->create(['name' => 'Fadi Menunggu', 'status' => UserStatus::Pending])->assignRole('pengguna_biasa');
        DB::table('account_setup_tokens')->insert(['email' => $never->email, 'token' => 'hash', 'created_at' => now()->subDays(2)]);

        $component = Livewire::actingAs($this->urusSetia)->test(ManageUsers::class)
            ->assertSet('statusFilter', 'active')
            ->assertSee('Urus Setia 1 · Pengurusan 1 · Pengguna Biasa 2')
            ->assertSee('Tiada log masuk ≥ 5 bulan')
            ->assertSee('Ali Baru Log Masuk')
            ->assertDontSee('Eka Bersara')
            ->assertDontSee('Saya Urus Setia')
            ->assertSee('3 hari lalu')
            ->assertSee('5 bulan lalu · hampir 6 bulan')
            ->assertSee('Belum pernah log masuk')
            ->assertSee('Pautan dihantar 13/12/2026')
            ->assertSeeHtml('aria-label="1 menunggu"');

        $summary = $component->viewData('summary');
        $this->assertSame([4, 1, 1, 1], [$summary['active'], $summary['never'], $summary['dormant'], $summary['inactive']]);

        $component->call('setTile', 'dormant')
            ->assertSee('Bakar Lama Tidak Log Masuk')
            ->assertDontSee('Ali Baru Log Masuk')
            ->assertSee('Ditapis: pengguna aktif tanpa log masuk 5 bulan atau lebih.')
            ->call('setTile', 'never')
            ->assertSee('Chong Belum Log Masuk')
            ->assertDontSee('Bakar Lama Tidak Log Masuk')
            ->call('setTile', 'inactive')
            ->assertSet('statusFilter', 'inactive')
            ->assertSee('Eka Bersara')
            ->assertSee('Aktifkan semula')
            ->assertDontSee('Ali Baru Log Masuk')
            ->call('setStatus', '')
            ->assertSee('Eka Bersara')
            ->assertSee('Ali Baru Log Masuk')
            ->call('setStatus', 'bukan-status')
            ->assertSet('statusFilter', '');
    }

    public function test_officer_warning_before_agency_change_and_deactivation(): void
    {
        $officer = $this->person('pengguna_biasa', ['name' => 'Pegawai Utama', 'last_login_at' => now()]);
        $application = Application::create([
            'reference_number' => 'SPPICT/2026/0777',
            'agency_id' => $this->agency->id,
            'applicant_id' => $officer->id,
            'title' => 'Projek Ujian',
            'estimated_cost' => 10000,
            'status' => 'SUBMITTED',
        ]);
        $application->officers()->create(ApplicationOfficer::snapshotFrom($officer) + ['role' => OfficerRole::Primary, 'started_at' => today()->subMonth()]);
        $other = Agency::create(['code' => 'JPN', 'name' => 'Agensi JPN', 'category' => 'SUK', 'is_active' => true]);

        Livewire::actingAs($this->urusSetia)->test(ManageUsers::class)
            ->call('openModal', $officer->uuid)
            ->assertDontSee('Selepas bertukar agensi')
            ->set('agency_id', (string) $other->id)
            ->assertSee('Selepas bertukar agensi')
            ->assertSee('SPPICT/2026/0777')
            ->call('closeModal')
            ->call('openDeactivate', $officer->uuid)
            ->assertSee('Selepas dinyahaktif, sila lantik pegawai baharu.');
    }
}
