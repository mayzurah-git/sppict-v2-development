<?php

namespace Tests\Feature;

use App\Livewire\Admin\AgencyCategoryManagement;
use App\Livewire\Admin\AgencyManagement;
use App\Models\Agency;
use App\Models\AgencyCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Tetapan Kategori Agensi (Superadmin) — peraturan a–d diluluskan 24/11/2026.
 */
class AgencyCategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $superadmin;
    private User $urusSetia;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'superadmin']);
        Role::create(['name' => 'pentadbir_urus_setia']);

        $this->superadmin = User::factory()->create();
        $this->superadmin->assignRole('superadmin');

        $this->urusSetia = User::factory()->create();
        $this->urusSetia->assignRole('pentadbir_urus_setia');
    }

    public function test_migration_seeds_existing_categories_and_badan_berkanun_in_order(): void
    {
        $this->assertSame(
            ['SUK', 'STATE_DEPT', 'DISTRICT_OFFICE', 'PBT', 'BADAN_BERKANUN'],
            AgencyCategory::ordered()->pluck('code')->all(),
        );
        $this->assertSame('Badan Berkanun', AgencyCategory::where('code', 'BADAN_BERKANUN')->value('name'));
        $this->assertSame(5, AgencyCategory::active()->count());
    }

    public function test_only_superadmin_can_open_agency_category_settings(): void
    {
        $this->actingAs($this->superadmin)->get(route('admin.agency-categories'))
            ->assertOk()->assertSee('Kategori Agensi')->assertSee('Badan Berkanun');

        $this->actingAs($this->urusSetia)->get(route('admin.agency-categories'))->assertForbidden();

        Livewire::actingAs($this->urusSetia)->test(AgencyCategoryManagement::class)->assertForbidden();
    }

    public function test_superadmin_can_create_category_with_normalised_code(): void
    {
        Livewire::actingAs($this->superadmin)
            ->test(AgencyCategoryManagement::class)
            ->call('openModal')
            ->assertSet('sort_order', 60)
            ->set('code', ' syarikat negeri ')
            ->set('name', 'Syarikat Milik Kerajaan Negeri')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('agency_categories', [
            'code' => 'SYARIKAT_NEGERI',
            'name' => 'Syarikat Milik Kerajaan Negeri',
            'sort_order' => 60,
            'is_active' => true,
        ]);
    }

    public function test_code_and_name_must_be_unique_and_code_format_valid(): void
    {
        Livewire::actingAs($this->superadmin)
            ->test(AgencyCategoryManagement::class)
            ->call('openModal')
            ->set('code', 'PBT')
            ->set('name', 'Badan Berkanun')
            ->call('save')
            ->assertHasErrors(['code' => 'unique', 'name' => 'unique'])
            ->set('code', 'KOD-SALAH!')
            ->set('name', 'Kategori Baharu')
            ->call('save')
            ->assertHasErrors(['code' => 'regex']);
    }

    public function test_code_is_locked_once_used_by_an_agency_but_name_can_change(): void
    {
        $pbt = AgencyCategory::where('code', 'PBT')->first();
        Agency::create(['code' => 'MBS', 'name' => 'Majlis Bandaraya Seremban', 'category' => 'PBT', 'is_active' => true]);

        Livewire::actingAs($this->superadmin)
            ->test(AgencyCategoryManagement::class)
            ->call('openModal', $pbt->uuid)
            ->assertSet('codeLocked', true)
            ->assertSee('Kod dikunci')
            ->set('code', 'PBT_BARU') // cubaan tukar kod (contoh melalui manipulasi permintaan)
            ->set('name', 'Pihak Berkuasa Tempatan')
            ->call('save')
            ->assertHasNoErrors();

        $pbt->refresh();
        $this->assertSame('PBT', $pbt->code);
        $this->assertSame('Pihak Berkuasa Tempatan', $pbt->name);
    }

    public function test_unused_category_code_can_be_changed(): void
    {
        $category = AgencyCategory::where('code', 'BADAN_BERKANUN')->first();

        Livewire::actingAs($this->superadmin)
            ->test(AgencyCategoryManagement::class)
            ->call('openModal', $category->uuid)
            ->assertSet('codeLocked', false)
            ->set('code', 'BADAN_KANUN')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('BADAN_KANUN', $category->fresh()->code);
    }

    public function test_category_in_use_cannot_be_deleted_even_by_soft_deleted_agency(): void
    {
        $suk = AgencyCategory::where('code', 'SUK')->first();
        Agency::create(['code' => 'OLD', 'name' => 'Agensi Lama', 'category' => 'SUK', 'is_active' => true])->delete();

        Livewire::actingAs($this->superadmin)
            ->test(AgencyCategoryManagement::class)
            ->call('delete', $suk->uuid)
            ->assertSee('tidak boleh dipadam');

        $this->assertNotSoftDeleted('agency_categories', ['id' => $suk->id]);
    }

    public function test_unused_category_can_be_soft_deleted(): void
    {
        $category = AgencyCategory::where('code', 'BADAN_BERKANUN')->first();

        Livewire::actingAs($this->superadmin)
            ->test(AgencyCategoryManagement::class)
            ->call('delete', $category->uuid);

        $this->assertSoftDeleted('agency_categories', ['id' => $category->id]);
    }

    public function test_deleted_code_cannot_be_reused(): void
    {
        AgencyCategory::where('code', 'BADAN_BERKANUN')->first()->delete();

        Livewire::actingAs($this->superadmin)
            ->test(AgencyCategoryManagement::class)
            ->call('openModal')
            ->set('code', 'BADAN_BERKANUN')
            ->set('name', 'Badan Berkanun Negeri')
            ->call('save')
            ->assertHasErrors(['code' => 'unique']);
    }

    public function test_agency_management_offers_active_categories_and_shows_category_name(): void
    {
        AgencyCategory::where('code', 'PBT')->update(['is_active' => false]);
        Agency::create(['code' => 'JKR', 'name' => 'Jabatan Kerja Raya', 'category' => 'STATE_DEPT', 'is_active' => true]);

        $component = Livewire::actingAs($this->urusSetia)->test(AgencyManagement::class)
            ->assertSee('Jabatan Negeri')
            ->call('openModal')
            ->assertSet('category', 'SUK');

        $options = $component->instance()->categoryOptions();
        $this->assertArrayHasKey('BADAN_BERKANUN', $options);
        $this->assertArrayNotHasKey('PBT', $options);

        // Kategori tidak aktif ditolak untuk agensi baharu
        $component->set('code', 'MBS')->set('name', 'Majlis Bandaraya Seremban')->set('category', 'PBT')
            ->call('saveAgency')->assertHasErrors(['category']);

        // Badan Berkanun boleh dipilih
        $component->set('code', 'PKNNS')->set('name', 'Perbadanan Kemajuan Negeri')->set('category', 'BADAN_BERKANUN')
            ->call('saveAgency')->assertHasNoErrors();

        $this->assertDatabaseHas('agencies', ['code' => 'PKNNS', 'category' => 'BADAN_BERKANUN']);
    }

    public function test_existing_agency_keeps_inactive_category_when_edited(): void
    {
        $agency = Agency::create(['code' => 'MBS', 'name' => 'Majlis Bandaraya Seremban', 'category' => 'PBT', 'is_active' => true]);
        AgencyCategory::where('code', 'PBT')->update(['is_active' => false]);

        Livewire::actingAs($this->urusSetia)->test(AgencyManagement::class)
            ->assertSee('Pihak Berkuasa Tempatan (PBT)')
            ->call('openModal', $agency->id)
            ->assertSet('category', 'PBT')
            ->assertSee('(Tidak Aktif)')
            ->set('name', 'Majlis Bandaraya Seremban (MBS)')
            ->call('saveAgency')
            ->assertHasNoErrors();

        $this->assertSame('PBT', $agency->fresh()->category);
        $this->assertSame('Majlis Bandaraya Seremban (MBS)', $agency->fresh()->name);
    }

    public function test_superadmin_navigation_and_dashboard_link_to_category_settings(): void
    {
        $this->actingAs($this->superadmin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('admin.agency-categories'));
    }
}
