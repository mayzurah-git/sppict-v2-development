<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use OwenIt\Auditing\Models\Audit;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Reka bentuk Papan Pemuka Superadmin (diluluskan 24/11/2026): bar menu satu baris
 * (Data Induk ▾), pengguna mengikut peranan, jubin data induk dan aktiviti terkini.
 */
class SuperadminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $superadmin;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['pengguna_biasa', 'pentadbir_urus_setia', 'pengurusan', 'superadmin'] as $role) {
            Role::findOrCreate($role);
        }

        $this->superadmin = User::factory()->create(['name' => 'Pentadbir Utama']);
        $this->superadmin->assignRole('superadmin');
    }

    public function test_menu_groups_master_data_into_one_dropdown(): void
    {
        $html = $this->actingAs($this->superadmin)->get('/dashboard')->assertOk()->getContent();
        $nav = Str::between($html, 'aria-label="Menu utama"', '</nav>');

        $this->assertStringContainsString('Data Induk', $nav);
        $this->assertStringContainsString('Senarai jawatan rasmi', $nav);
        $this->assertStringContainsString(route('admin.agency-categories'), $nav);
        $this->assertStringContainsString('Log Audit', $nav);
        $this->assertStringNotContainsString('Pengurusan Pengguna', $nav);
    }

    public function test_dashboard_shows_stats_roles_master_data_and_recent_activity(): void
    {
        foreach (range(1, 3) as $i) {
            User::factory()->create()->assignRole('pengguna_biasa');
        }
        User::factory()->create(['status' => 'inactive'])->assignRole('pengguna_biasa');

        Audit::create([
            'user_type' => User::class, 'user_id' => $this->superadmin->id, 'event' => 'deleted',
            'auditable_type' => 'App\\Models\\Grade', 'auditable_id' => 9, 'old_values' => [], 'new_values' => [],
        ]);

        $html = $this->actingAs($this->superadmin)->get('/dashboard')
            ->assertOk()
            ->assertSee('bg-indigo-50/50', false)
            ->assertSee('Dashboard Induk')
            ->assertSeeInOrder(['Agensi Berdaftar', 'Pengguna Aktif', 'Permohonan Direkodkan', 'Projek Direkodkan'])
            ->assertSee('Pengguna mengikut peranan')
            ->assertSeeInOrder(['Data induk', 'Jawatan', 'Skim Perkhidmatan', 'Gred Jawatan', 'Kategori Agensi'])
            ->assertSee('Aktiviti terkini')
            ->assertSee('Grade #9')
            ->assertSee('Padam')
            ->getContent();

        // Pemohon Agensi: 3 aktif sahaja (yang tidak aktif dikecualikan).
        $roles = Str::between($html, 'Pengguna mengikut peranan', '</section>');
        $this->assertMatchesRegularExpression('/Pemohon Agensi<\/span>.*?tabular-nums">3<\/span>/s', $roles);
    }

    public function test_other_roles_do_not_see_superadmin_dashboard(): void
    {
        $urusSetia = User::factory()->create();
        $urusSetia->assignRole('pentadbir_urus_setia');

        $this->actingAs($urusSetia)->get('/dashboard')->assertOk()
            ->assertDontSee('Dashboard Induk')->assertDontSee('Aktiviti terkini');
    }
}
