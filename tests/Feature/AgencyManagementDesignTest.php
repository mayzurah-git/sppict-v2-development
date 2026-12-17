<?php

namespace Tests\Feature;

use App\Livewire\Admin\AgencyManagement;
use App\Models\Agency;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Reka bentuk Pengurusan Agensi (diluluskan 14/12/2026): tab status, penapis kategori, bilangan pengguna dan
 * permohonan, nyahaktif agensi, dan padam hanya bagi agensi yang tidak dirujuk.
 */
class AgencyManagementDesignTest extends TestCase
{
    use RefreshDatabase;

    private User $urusSetia;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('pentadbir_urus_setia');
        $this->urusSetia = User::factory()->create();
        $this->urusSetia->assignRole('pentadbir_urus_setia');
    }

    public function test_list_shows_counts_filters_and_blocked_delete(): void
    {
        $jkr = Agency::create(['code' => 'JKRNS', 'name' => 'Jabatan Kerja Raya Negeri Sembilan', 'category' => 'STATE_DEPT', 'is_active' => true]);
        Agency::create(['code' => 'MDT', 'name' => 'Majlis Daerah Tampin', 'category' => 'PBT', 'is_active' => true]);
        Agency::create(['code' => 'UKPNS', 'name' => 'Unit Lama', 'category' => 'SUK', 'is_active' => false]);
        User::factory()->count(2)->create(['agency_id' => $jkr->id]);

        $this->actingAs($this->urusSetia)->get(route('admin.agencies'))
            ->assertOk()
            ->assertSee('Tambah Agensi')
            ->assertSee('Semua kategori')
            ->assertSee('Masih dirujuk oleh 2 pengguna; nyahaktif sahaja')
            ->assertSee('2 pengguna sedia ada kekal')
            ->assertSee('Tiada pengguna atau permohonan merujuk agensi ini')
            ->assertSee('Aktifkan agensi');

        Livewire::actingAs($this->urusSetia)->test(AgencyManagement::class)
            ->assertViewHas('counts', ['active' => 2, 'inactive' => 1, '' => 3])
            ->call('setStatusFilter', 'inactive')
            ->assertSee('Unit Lama')->assertDontSee('Majlis Daerah Tampin')
            ->call('setStatusFilter', 'bukan')->assertSet('statusFilter', '')
            ->set('categoryFilter', 'PBT')
            ->assertSee('Majlis Daerah Tampin')->assertDontSee('Jabatan Kerja Raya Negeri Sembilan');
    }

    public function test_referenced_agency_cannot_be_deleted_even_by_soft_deleted_user(): void
    {
        $agency = Agency::create(['code' => 'BTM', 'name' => 'Bahagian Teknologi Maklumat', 'category' => 'SUK', 'is_active' => true]);
        User::factory()->create(['agency_id' => $agency->id])->delete();

        Livewire::actingAs($this->urusSetia)->test(AgencyManagement::class)
            ->assertSee('Masih dirujuk oleh rekod yang dipadam; nyahaktif sahaja')
            ->call('confirmDelete', $agency->uuid)->assertSet('deletingUuid', null)
            ->call('deleteAgency', $agency->uuid);

        $this->assertNotSoftDeleted('agencies', ['id' => $agency->id]);
    }

    public function test_unused_agency_delete_dialog_and_status_toggle(): void
    {
        $agency = Agency::create(['code' => 'MDT', 'name' => 'Majlis Daerah Tampin', 'category' => 'PBT', 'is_active' => true]);

        Livewire::actingAs($this->urusSetia)->test(AgencyManagement::class)
            ->call('setStatus', $agency->uuid, false)
            ->assertSee('Agensi MDT berjaya dinyahaktifkan.')
            ->call('confirmDelete', $agency->uuid)
            ->assertSet('deletingUuid', $agency->uuid)
            ->assertSee('Padam agensi?')
            ->call('cancelDelete')->assertSet('deletingUuid', null)
            ->call('confirmDelete', $agency->uuid)
            ->call('deleteAgency', $agency->uuid)
            ->assertSet('deletingUuid', null);

        $this->assertSoftDeleted('agencies', ['id' => $agency->id]);
        $this->assertFalse((bool) Agency::withTrashed()->find($agency->id)->is_active);
    }

    public function test_modal_saves_status_and_warns_when_deactivating(): void
    {
        $agency = Agency::create(['code' => 'JKRNS', 'name' => 'Jabatan Kerja Raya Negeri Sembilan', 'category' => 'STATE_DEPT', 'is_active' => true]);
        User::factory()->create(['agency_id' => $agency->id]);

        Livewire::actingAs($this->urusSetia)->test(AgencyManagement::class)
            ->call('openModal', $agency->id)
            ->assertSet('is_active', true)
            ->assertDontSee('tidak lagi boleh dipilih dalam profil pengguna dan permohonan baharu.')
            ->set('is_active', false)
            ->assertSee('JKRNS tidak lagi boleh dipilih dalam profil pengguna dan permohonan baharu. Rekod sedia ada (1 pengguna) kekal di bawah agensi ini.')
            ->call('saveAgency')
            ->assertHasNoErrors();

        $this->assertFalse((bool) $agency->fresh()->is_active);

        Livewire::actingAs($this->urusSetia)->test(AgencyManagement::class)
            ->call('openModal')
            ->set('name', 'Majlis Daerah Jempol')->set('code', 'mdj')
            ->call('saveAgency')->assertHasNoErrors();

        $this->assertDatabaseHas('agencies', ['code' => 'MDJ', 'is_active' => true]);
    }
}
