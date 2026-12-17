<?php

namespace Tests\Feature;

use App\Livewire\Admin\PositionManagement;
use App\Models\Grade;
use App\Models\Position;
use App\Models\ServiceScheme;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Reka bentuk Jawatan (diluluskan 24/11/2026): tab status dengan bilangan, penapis skim,
 * gred tidak aktif bergaris, Padam dimatikan bila digunakan, dialog padam dalam sistem.
 */
class PositionManagementDesignTest extends TestCase
{
    use RefreshDatabase;

    private User $superadmin;

    private ServiceScheme $f;

    private ServiceScheme $n;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('superadmin');
        $this->superadmin = User::factory()->create();
        $this->superadmin->assignRole('superadmin');

        $this->f = ServiceScheme::create(['code' => 'F', 'name' => 'Teknologi Maklumat', 'is_active' => true]);
        $this->n = ServiceScheme::create(['code' => 'N', 'name' => 'Tadbir dan Sokongan', 'is_active' => true]);
    }

    private function position(string $title, ServiceScheme $scheme, bool $active = true, array $grades = []): Position
    {
        $position = Position::create(['title' => $title, 'service_scheme_id' => $scheme->id, 'is_active' => $active]);
        $position->grades()->sync($grades);

        return $position;
    }

    public function test_tabs_scheme_filter_and_inactive_grades(): void
    {
        $legacy = $this->position('Rekod Lama', $this->n); // ID 1 = legacy
        $active = Grade::create(['code' => '41', 'name' => 'Gred 41', 'is_active' => true]);
        $retired = Grade::create(['code' => '27', 'name' => 'Gred 27', 'is_active' => false]);
        $this->position('Pegawai Teknologi Maklumat', $this->f, true, [$active->id, $retired->id]);
        $this->position('Pegawai Tadbir', $this->n, false);

        $this->actingAs($this->superadmin)->get('/admin/positions')
            ->assertOk()
            ->assertSee('bg-indigo-50/50', false)
            ->assertSee('Legacy')->assertSee('Baca sahaja')
            ->assertSee('line-through', false);

        Livewire::actingAs($this->superadmin)->test(PositionManagement::class)
            ->assertSeeInOrder(['Semua', '3', 'Aktif', '2', 'Tidak aktif', '1'])
            ->call('setStatusFilter', 'inactive')->assertSee('Pegawai Tadbir')->assertDontSee('Pegawai Teknologi Maklumat')
            ->call('setStatusFilter', 'bukan')->assertSet('statusFilter', '')
            ->set('schemeFilter', (string) $this->f->id)->assertSee('Pegawai Teknologi Maklumat')->assertDontSee('Pegawai Tadbir');

        $this->assertSame(1, $legacy->id);
    }

    public function test_delete_uses_in_app_dialog_and_is_disabled_when_in_use(): void
    {
        $this->position('Rekod Lama', $this->n);
        $unused = $this->position('Jawatan Kosong', $this->n);
        $used = $this->position('Jawatan Digunakan', $this->n);
        User::factory()->create(['position_id' => $used->id]);

        Livewire::actingAs($this->superadmin)->test(PositionManagement::class)
            ->assertSee('Digunakan oleh 1 pengguna; nyahaktif sahaja')
            ->call('confirmDelete', $unused->uuid)
            ->assertSet('deletingUuid', $unused->uuid)
            ->assertSee('Padam jawatan?')
            ->call('cancelDelete')->assertSet('deletingUuid', null)
            ->call('confirmDelete', $unused->uuid)
            ->call('delete', $unused->uuid)
            ->assertSet('deletingUuid', null)
            ->assertSee('Jawatan berjaya dipadamkan');

        $this->assertSoftDeleted($unused);
    }
}
