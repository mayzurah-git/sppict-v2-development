<?php

namespace Tests\Feature;

use App\Enums\UserStatus;
use App\Livewire\Users\ManageUsers;
use App\Livewire\Users\RegisterUser;
use App\Models\Agency;
use App\Models\Grade;
use App\Models\Position;
use App\Models\ServiceScheme;
use App\Models\User;
use Database\Seeders\GradeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Reka bentuk Daftar Pengguna Urus Setia (diluluskan 15/12/2026): semakan serta-merta,
 * kad Tahap capaian, semakan 9 medan wajib dan kad keputusan.
 */
class UrusSetiaRegisterUserDesignTest extends TestCase
{
    use RefreshDatabase;

    private User $urusSetia;

    private Agency $agency;

    private Position $position;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['pengguna_biasa', 'pentadbir_urus_setia', 'pengurusan', 'superadmin'] as $role) {
            Role::create(['name' => $role]);
        }

        $this->seed(GradeSeeder::class);

        $this->agency = Agency::create(['code' => 'JKRNS', 'name' => 'Jabatan Kerja Raya Negeri Sembilan', 'category' => 'STATE_DEPT', 'is_active' => true]);
        $scheme = ServiceScheme::create(['code' => 'F', 'name' => 'Teknologi Maklumat', 'is_active' => true]);
        $this->position = Position::create(['title' => 'Pegawai Teknologi Maklumat', 'service_scheme_id' => $scheme->id, 'is_active' => true]);
        $this->position->grades()->sync(Grade::whereIn('code', ['9', '10'])->pluck('id'));

        $this->urusSetia = User::factory()->create(['name' => 'Urus Setia MKK']);
        $this->urusSetia->assignRole('pentadbir_urus_setia');
    }

    public function test_live_checks_flag_duplicates_and_enable_submit_only_when_complete(): void
    {
        User::factory()->create(['name' => 'Ahmad Faizal', 'no_kad_pengenalan' => '850412051234', 'email' => 'faizal@ns.gov.my']);

        $component = Livewire::actingAs($this->urusSetia)->test(RegisterUser::class)
            ->assertSee('0/9')
            ->assertSeeHtml('disabled')
            ->set('no_kad_pengenalan', '85041205')
            ->assertSee('Mesti 12 digit tanpa sengkang.')
            ->set('no_kad_pengenalan', '850412051234')
            ->assertSee('No. Kad Pengenalan ini telah didaftarkan (Ahmad Faizal).')
            ->set('no_kad_pengenalan', '050303051111')
            ->assertSee('✓ Belum didaftarkan')
            ->set('email', 'FAIZAL@ns.gov.my')
            ->assertSee('E-mel Rasmi ini telah didaftarkan.')
            ->set('email', 'siti@ns.gov.my')
            ->assertSee('✓ Pautan Tetapkan Kata Laluan akan dihantar ke alamat ini');

        $component->set('name', 'Siti binti Hassan')
            ->set('agency_id', (string) $this->agency->id)
            ->set('position_id', (string) $this->position->id)
            ->set('grade_id', (string) Grade::where('code', '10')->value('id'))
            ->set('phone_office', '067651234')
            ->set('phone_mobile', '0198765432')
            ->assertSee('8/9')
            ->set('role', 'pengguna_biasa')
            ->assertSee('9/9')
            ->assertSeeHtmlInOrder(['Pengguna Biasa', 'Pengurusan', 'Urus Setia'])
            ->assertDontSee('peranan Urus Setia hanya boleh ditukar oleh Superadmin')
            ->set('role', 'pentadbir_urus_setia')
            ->assertSee('peranan Urus Setia hanya boleh ditukar oleh Superadmin')
            ->call('clearForm')
            ->assertSet('no_kad_pengenalan', '')
            ->assertSet('role', '')
            ->assertSee('0/9');
    }

    public function test_success_card_links_to_user_list_and_pending_badge_is_shown(): void
    {
        Notification::fake();
        User::factory()->count(2)->create(['status' => UserStatus::Pending]);

        Livewire::actingAs($this->urusSetia)->test(RegisterUser::class)
            ->assertSeeHtml('aria-label="2 menunggu"')
            ->set('no_kad_pengenalan', '050303051111')
            ->set('name', 'Siti binti Hassan')
            ->set('agency_id', (string) $this->agency->id)
            ->set('position_id', (string) $this->position->id)
            ->set('grade_id', (string) Grade::where('code', '9')->value('id'))
            ->set('phone_office', '067651234')
            ->set('phone_mobile', '0198765432')
            ->set('email', 'siti@ns.gov.my')
            ->set('role', 'pengurusan')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Akaun Siti binti Hassan berjaya didaftarkan.')
            ->assertSee('Pengurusan · JKRNS')
            ->assertSee('Daftar pengguna lain')
            ->assertSeeHtml(e(route('users.index', ['carian' => 'siti@ns.gov.my'])))
            ->assertSet('name', '')
            ->call('dismissSetupStatus')
            ->assertDontSee('Daftar pengguna lain');

        Livewire::withQueryParams(['carian' => 'siti@ns.gov.my'])->actingAs($this->urusSetia)->test(ManageUsers::class)
            ->assertSet('search', 'siti@ns.gov.my')
            ->assertSee('Siti binti Hassan');
    }
}
