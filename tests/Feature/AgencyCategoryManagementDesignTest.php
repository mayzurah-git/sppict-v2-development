<?php

namespace Tests\Feature;

use App\Livewire\Admin\AgencyCategoryManagement;
use App\Models\Agency;
use App\Models\AgencyCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Reka bentuk Kategori Agensi (diluluskan 30/11/2026): tab status, agensi berkaitan, ikon kod dikunci,
 * Padam dimatikan bila digunakan, amaran nyahaktif dalam modal, dialog padam dalam sistem.
 */
class AgencyCategoryManagementDesignTest extends TestCase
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

    public function test_list_shows_agencies_lock_and_disabled_delete(): void
    {
        foreach (['JKRNS', 'JPSNS', 'JPNNS', 'JKMNS'] as $code) {
            Agency::create(['code' => $code, 'name' => 'Jabatan ' . $code, 'category' => 'STATE_DEPT', 'is_active' => true]);
        }
        AgencyCategory::create(['code' => 'SYARIKAT_KERAJAAN', 'name' => 'Syarikat Milik Kerajaan Negeri', 'sort_order' => 60, 'is_active' => false]);

        $this->actingAs($this->superadmin)->get('/admin/agency-categories')
            ->assertOk()
            ->assertSee('bg-indigo-50/50', false)
            ->assertSee('4 agensi')
            ->assertSee('JKMNS, JKRNS, JPNNS +1 lagi')
            ->assertSee('(kod dikunci)')
            ->assertSee('Masih digunakan oleh 4 agensi; nyahaktif sahaja')
            ->assertSee('4 agensi sedia ada kekal')
            ->assertSee('Belum digunakan');

        Livewire::actingAs($this->superadmin)->test(AgencyCategoryManagement::class)
            ->call('setStatusFilter', 'inactive')
            ->assertSee('Syarikat Milik Kerajaan Negeri')->assertDontSee('Jabatan Negeri')
            ->call('setStatusFilter', 'bukan')->assertSet('statusFilter', '');
    }

    public function test_modal_shows_locked_code_and_deactivate_warning(): void
    {
        Agency::create(['code' => 'MBS', 'name' => 'Majlis Bandaraya Seremban', 'category' => 'PBT', 'is_active' => true]);
        $pbt = AgencyCategory::where('code', 'PBT')->firstOrFail();

        Livewire::actingAs($this->superadmin)->test(AgencyCategoryManagement::class)
            ->call('openModal', $pbt->uuid)
            ->assertSee('Kod dikunci kerana kategori ini digunakan oleh 1 agensi.')
            ->assertDontSee('tidak lagi boleh dipilih untuk agensi baharu')
            ->set('is_active', false)
            ->assertSee('Kategori ini tidak lagi boleh dipilih untuk agensi baharu. 1 agensi sedia ada kekal dalam kategori ini.');
    }

    public function test_delete_dialog_flow(): void
    {
        $category = AgencyCategory::create(['code' => 'UJIAN', 'name' => 'Kategori Ujian', 'sort_order' => 90, 'is_active' => true]);

        Livewire::actingAs($this->superadmin)->test(AgencyCategoryManagement::class)
            ->call('confirmDelete', $category->uuid)->assertSee('Padam kategori agensi?')
            ->call('cancelDelete')->assertSet('deletingUuid', null)
            ->call('confirmDelete', $category->uuid)->call('delete', $category->uuid)
            ->assertSet('deletingUuid', null)->assertSee('berjaya dipadamkan');

        $this->assertSoftDeleted($category);
    }
}
