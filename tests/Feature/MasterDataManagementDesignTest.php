<?php

namespace Tests\Feature;

use App\Livewire\MasterData\ApplicationCategoryManagement;
use App\Livewire\MasterData\ProjectCategoryManagement;
use App\Models\Agency;
use App\Models\Application;
use App\Models\ApplicationCategory;
use App\Models\ProjectCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Reka bentuk Kategori Permohonan (diluluskan 14/12/2026), dikongsi oleh Kategori Projek, Jenis Perolehan dan
 * Kaedah Perolehan: tab status, lajur bilangan penggunaan, pratonton borang, menu ⋯, dialog padam.
 */
class MasterDataManagementDesignTest extends TestCase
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

    public function test_list_shows_usage_lock_preview_and_tabs(): void
    {
        ApplicationCategory::create(['code' => 'pembangunan_sistem', 'name' => 'Pembangunan Sistem / Aplikasi', 'sort_order' => 1, 'is_active' => true]);
        ApplicationCategory::create(['code' => 'rangkaian', 'name' => 'Rangkaian dan Keselamatan Siber', 'sort_order' => 2, 'is_active' => true]);
        ApplicationCategory::create(['code' => 'latihan_ict', 'name' => 'Latihan ICT', 'sort_order' => 3, 'is_active' => false]);
        $this->makeApplication('pembangunan_sistem', 'SPPICT/2026/0001');
        $this->makeApplication('pembangunan_sistem', 'SPPICT/2026/0002');

        $this->actingAs($this->urusSetia)->get(route('master-data.application-categories'))
            ->assertOk()
            ->assertSee('Tambah Kategori Permohonan')
            ->assertSee('(kod dikunci)')
            ->assertSee('Digunakan oleh 2 permohonan; nyahaktif sahaja')
            ->assertSee('2 permohonan sedia ada kekal')
            ->assertSee('Belum digunakan oleh mana-mana permohonan')
            ->assertSee('Pratonton dalam borang')
            ->assertSee('1 kategori permohonan tidak aktif tidak dipaparkan kepada pemohon.');

        Livewire::actingAs($this->urusSetia)->test(ApplicationCategoryManagement::class)
            ->assertViewHas('counts', ['active' => 2, 'inactive' => 1, '' => 3])
            ->assertViewHas('preview', fn ($preview) => $preview->pluck('code')->all() === ['pembangunan_sistem', 'rangkaian'])
            ->call('setStatusFilter', 'inactive')
            ->assertViewHas('records', fn ($records) => $records->pluck('code')->all() === ['latihan_ict'])
            ->call('setStatusFilter', 'bukan')->assertSet('statusFilter', '');
    }

    public function test_delete_dialog_blocks_used_records_and_deletes_unused(): void
    {
        $used = ApplicationCategory::create(['code' => 'digunakan', 'name' => 'Digunakan', 'sort_order' => 1, 'is_active' => true]);
        $unused = ApplicationCategory::create(['code' => 'kosong', 'name' => 'Kosong', 'sort_order' => 2, 'is_active' => true]);
        $this->makeApplication('digunakan', 'SPPICT/2026/0003')->delete();

        Livewire::actingAs($this->urusSetia)->test(ApplicationCategoryManagement::class)
            ->assertSee('Masih dirujuk oleh rekod yang dipadam; nyahaktif sahaja')
            ->call('confirmDelete', $used->uuid)->assertSet('deletingUuid', null)
            ->call('confirmDelete', $unused->uuid)->assertSet('deletingUuid', $unused->uuid)
            ->assertSee('Padam kategori permohonan?')
            ->call('cancelDelete')->assertSet('deletingUuid', null)
            ->call('confirmDelete', $unused->uuid)
            ->call('delete', $unused->uuid)
            ->assertSet('deletingUuid', null);

        $this->assertSoftDeleted('application_categories', ['id' => $unused->id]);
        $this->assertNotSoftDeleted('application_categories', ['id' => $used->id]);
    }

    public function test_modal_warns_when_deactivating_used_record(): void
    {
        $category = ApplicationCategory::create(['code' => 'pembangunan_sistem', 'name' => 'Pembangunan Sistem / Aplikasi', 'sort_order' => 1, 'is_active' => true]);
        $this->makeApplication('pembangunan_sistem', 'SPPICT/2026/0004');

        Livewire::actingAs($this->urusSetia)->test(ApplicationCategoryManagement::class)
            ->call('openModal', $category->uuid)
            ->assertSet('codeLocked', true)
            ->assertSee('Kod dikunci kerana pilihan ini digunakan oleh 1 permohonan.')
            ->assertDontSee('Pilihan ini tidak lagi ditawarkan')
            ->set('is_active', false)
            ->assertSee('Pilihan ini tidak lagi ditawarkan dalam borang Permohonan Projek. 1 permohonan sedia ada kekal dengan pilihan ini.');
    }

    public function test_project_categories_use_detail_noun_and_prefix_preview(): void
    {
        ProjectCategory::create(['code' => 'projek_baharu', 'name' => 'Projek Baharu', 'sort_order' => 1, 'is_active' => true]);

        Livewire::actingAs($this->urusSetia)->test(ProjectCategoryManagement::class)
            ->assertSee('Item perincian')
            ->assertSee('Belum digunakan oleh mana-mana item perincian')
            ->assertSeeHtml('text-[11px] font-extrabold">A</span>');
    }

    private function makeApplication(string $category, string $reference): Application
    {
        $agency = Agency::firstOrCreate(['code' => 'JKR'], ['name' => 'Agensi JKR', 'category' => 'SUK', 'is_active' => true]);

        return Application::create([
            'reference_number' => $reference,
            'agency_id' => $agency->id,
            'applicant_id' => User::factory()->create(['agency_id' => $agency->id])->id,
            'title' => 'Permohonan Ujian',
            'estimated_cost' => 10000,
            'status' => 'SUBMITTED',
            'application_category' => $category,
        ]);
    }
}
