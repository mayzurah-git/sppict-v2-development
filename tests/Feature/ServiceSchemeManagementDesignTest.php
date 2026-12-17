<?php

namespace Tests\Feature;

use App\Livewire\Admin\ServiceSchemeManagement;
use App\Models\Position;
use App\Models\ServiceScheme;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Reka bentuk Skim Perkhidmatan (diluluskan 24/11/2026): tab status, jawatan berkaitan,
 * amaran nyahaktif dalam modal, Padam dimatikan bila ada jawatan, dialog padam dalam sistem.
 */
class ServiceSchemeManagementDesignTest extends TestCase
{
    use RefreshDatabase;

    private User $superadmin;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('superadmin');
        $this->superadmin = User::factory()->create();
        $this->superadmin->assignRole('superadmin');
    }

    public function test_list_shows_related_positions_tabs_and_disabled_delete(): void
    {
        $n = ServiceScheme::create(['code' => 'N', 'name' => 'Tadbir dan Sokongan', 'is_active' => true]);
        ServiceScheme::create(['code' => 'J', 'name' => 'Kejuruteraan', 'is_active' => false]);
        foreach (['Pegawai Tadbir', 'Pembantu Operasi', 'Setiausaha Pejabat'] as $title) {
            Position::create(['title' => $title, 'service_scheme_id' => $n->id, 'is_active' => true]);
        }

        $this->actingAs($this->superadmin)->get('/admin/service-schemes')
            ->assertOk()
            ->assertSee('bg-indigo-50/50', false)
            ->assertSee('3 jawatan')
            ->assertSee('Pegawai Tadbir, Pembantu Operasi +1 lagi')
            ->assertSee('3 jawatan aktif tidak lagi boleh dipilih semasa pendaftaran')
            ->assertSee('Masih mempunyai 3 jawatan berkaitan; nyahaktif sahaja')
            ->assertSee('Belum dipautkan');

        Livewire::actingAs($this->superadmin)->test(ServiceSchemeManagement::class)
            ->call('setStatusFilter', 'inactive')->assertSee('Kejuruteraan')->assertDontSee('Tadbir dan Sokongan')
            ->call('setStatusFilter', 'bukan')->assertSet('statusFilter', '');
    }

    public function test_modal_warns_when_deactivating_scheme_with_active_positions(): void
    {
        $f = ServiceScheme::create(['code' => 'F', 'name' => 'Teknologi Maklumat', 'is_active' => true]);
        Position::create(['title' => 'Pegawai Teknologi Maklumat', 'service_scheme_id' => $f->id, 'is_active' => true]);

        Livewire::actingAs($this->superadmin)->test(ServiceSchemeManagement::class)
            ->call('openModal', $f->uuid)
            ->assertDontSee('Menyahaktifkan skim ini')
            ->set('is_active', false)
            ->assertSee('Menyahaktifkan skim ini menyebabkan 1 jawatan aktif');
    }

    public function test_delete_dialog_flow(): void
    {
        $w = ServiceScheme::create(['code' => 'W', 'name' => 'Kewangan', 'is_active' => true]);

        Livewire::actingAs($this->superadmin)->test(ServiceSchemeManagement::class)
            ->call('confirmDelete', $w->uuid)->assertSee('Padam skim perkhidmatan?')
            ->call('cancelDelete')->assertSet('deletingUuid', null)
            ->call('confirmDelete', $w->uuid)->call('delete', $w->uuid)
            ->assertSet('deletingUuid', null)->assertSee('berjaya dipadamkan');

        $this->assertSoftDeleted($w);
    }
}
