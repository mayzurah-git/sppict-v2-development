<?php

namespace Tests\Feature;

use App\Enums\UserStatus;
use App\Livewire\Admin\UserManagement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Reka bentuk Pengurusan Pengguna (diluluskan 24/11/2026): tab status dengan bilangan, cip peranan,
 * menu tindakan, dan borang Daftar/Kemaskini kekal sebagai modal di tengah.
 */
class UserManagementDesignTest extends TestCase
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

    private function user(string $name, string $role, string $status = 'active'): User
    {
        $user = User::factory()->create(['name' => $name]);
        $user->forceFill(['status' => $status])->save();
        $user->assignRole($role);

        return $user;
    }

    public function test_page_uses_indigo_theme_and_role_colours(): void
    {
        $this->user('Ali Urus Setia', 'pentadbir_urus_setia');

        $this->actingAs($this->superadmin)->get('/admin/users')
            ->assertOk()
            ->assertSee('bg-indigo-50/50', false)
            ->assertSee('Pengurusan Pengguna')
            ->assertSee('Daftar Pengguna')
            ->assertSee('bg-emerald-100 text-emerald-950', false)
            ->assertSee('Set semula kata laluan')
            ->assertDontSee('Reset Pass');
    }

    public function test_status_tabs_count_and_filter_with_role_chips(): void
    {
        $this->user('Ali Aktif', 'pengguna_biasa');
        $this->user('Bakar Menunggu', 'pengguna_biasa', 'pending');
        $this->user('Chong Pengurusan', 'pengurusan', 'inactive');

        $component = Livewire::actingAs($this->superadmin)->test(UserManagement::class)
            ->assertSeeHtml('Semua')
            ->assertSee('Ali Aktif')->assertSee('Bakar Menunggu')->assertSee('Chong Pengurusan');

        $component->call('setStatusFilter', 'pending')->assertSet('statusFilter', 'pending')
            ->assertSee('Bakar Menunggu')->assertDontSee('Ali Aktif')
            ->call('setStatusFilter', 'bukan')->assertSet('statusFilter', '');

        // Peranan Pemohon Agensi: 2 pengguna (1 aktif, 1 menunggu); tab Aktif dikira dalam skop peranan.
        $component->call('setRoleFilter', 'pengguna_biasa')->assertDontSee('Chong Pengurusan')
            ->call('setStatusFilter', UserStatus::Active->value)->assertSee('Ali Aktif')->assertDontSee('Bakar Menunggu')
            ->call('setRoleFilter', 'bukan')->assertSet('roleFilter', '');
    }

    public function test_form_stays_a_centred_modal_with_role_cards(): void
    {
        Livewire::actingAs($this->superadmin)->test(UserManagement::class)
            ->call('openModal')
            ->assertSet('showModal', true)
            ->assertSee('Daftar Pengguna')
            ->assertSeeInOrder(['Maklumat peribadi', 'Penempatan', 'Tahap Capaian', 'Hubungan'])
            ->assertSee('Pemohon Agensi mendaftar sendiri')
            ->assertSee('Daftar &amp; Hantar Pautan', false)
            ->assertSeeHtml('items-center justify-center p-4 bg-slate-900/50')
            ->assertSeeHtml('value="superadmin"');
    }
}
