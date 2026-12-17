<?php

namespace Tests\Feature;

use App\Livewire\Admin\GradeManagement;
use App\Models\Grade;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Reka bentuk Gred Jawatan (diluluskan 24/11/2026): tab status, jawatan dibenarkan dan bilangan
 * pengguna, legacy baca sahaja, Padam dimatikan bila gred digunakan, amaran nyahaktif, dialog padam.
 */
class GradeManagementDesignTest extends TestCase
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

    public function test_list_shows_positions_users_legacy_and_disabled_delete(): void
    {
        $nine = Grade::create(['code' => '9', 'name' => '9', 'is_active' => true]);
        Grade::create(['code' => '14', 'name' => '14', 'is_active' => false]);
        Grade::create(['code' => null, 'name' => 'Gred Lama', 'is_active' => true]);
        foreach (['Pegawai Tadbir', 'Pegawai Teknologi Maklumat', 'Pembantu Operasi'] as $title) {
            Position::create(['title' => $title, 'is_active' => true])->grades()->attach($nine);
        }
        User::factory()->count(2)->create(['grade_id' => $nine->id]);

        $this->actingAs($this->superadmin)->get('/admin/grades')
            ->assertOk()
            ->assertSee('bg-indigo-50/50', false)
            ->assertSee('3 jawatan')
            ->assertSee('Pegawai Tadbir, Pegawai Teknologi Maklumat +1 lagi')
            ->assertSee('Belum dipautkan di halaman Jawatan')
            ->assertSee('Masih digunakan oleh 3 jawatan dan 2 pengguna; nyahaktif sahaja')
            ->assertSee('2 pengguna perlu memilih gred lain apabila profil dikemaskini')
            ->assertSeeInOrder(['Gred Lama', 'Legacy', 'Baca sahaja']);

        Livewire::actingAs($this->superadmin)->test(GradeManagement::class)
            ->call('setStatusFilter', 'inactive')->assertSet('statusFilter', 'inactive')
            ->call('setStatusFilter', 'bukan')->assertSet('statusFilter', '');
    }

    public function test_inactive_tab_filters_rows(): void
    {
        Grade::create(['code' => '3', 'name' => 'Gred Tiga', 'is_active' => true]);
        Grade::create(['code' => '15', 'name' => 'Gred Lima Belas', 'is_active' => false]);

        Livewire::actingAs($this->superadmin)->test(GradeManagement::class)
            ->call('setStatusFilter', 'inactive')
            ->assertSee('Gred Lima Belas')->assertDontSee('Gred Tiga');
    }

    public function test_modal_warns_when_deactivating_grade_in_use(): void
    {
        $grade = Grade::create(['code' => '10', 'name' => '10', 'is_active' => true]);
        User::factory()->create(['grade_id' => $grade->id]);

        Livewire::actingAs($this->superadmin)->test(GradeManagement::class)
            ->call('openModal', $grade->uuid)
            ->assertSee('Kemaskini Gred 10')
            ->assertDontSee('tidak lagi boleh dipilih semasa pendaftaran dan kemas kini pengguna.')
            ->set('is_active', false)
            ->assertSee('Gred 10 tidak lagi boleh dipilih semasa pendaftaran dan kemas kini pengguna.')
            ->assertSee('1 pengguna yang memegang gred ini kekal');
    }

    public function test_delete_dialog_flow_and_legacy_cannot_be_targeted(): void
    {
        $grade = Grade::create(['code' => '15', 'name' => '15', 'is_active' => false]);
        $legacy = Grade::create(['code' => null, 'name' => 'Gred Lama', 'is_active' => true]);

        Livewire::actingAs($this->superadmin)->test(GradeManagement::class)
            ->call('confirmDelete', $legacy->uuid)->assertSet('deletingUuid', null)
            ->call('confirmDelete', $grade->uuid)->assertSee('Padam gred 15?')
            ->call('cancelDelete')->assertSet('deletingUuid', null)
            ->call('confirmDelete', $grade->uuid)->call('delete', $grade->uuid)
            ->assertSet('deletingUuid', null)->assertSee('berjaya dipadamkan');

        $this->assertSoftDeleted($grade);
    }
}
