<?php

namespace Tests\Feature;

use App\Livewire\Admin\AuditLog;
use App\Models\Grade;
use App\Models\User;
use App\Support\AuditPresenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use OwenIt\Auditing\Models\Audit;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Reka bentuk Log Audit (diluluskan 24/11/2026): penapis peristiwa/modul/tempoh dengan bilangan,
 * kumpulan ikut hari, label Bahasa Melayu dan butiran nilai lama → baharu.
 */
class AuditLogDesignTest extends TestCase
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

    private function audit(string $event, string $type, array $old, array $new, ?string $at = null, ?User $user = null): Audit
    {
        $audit = Audit::create([
            'user_type' => User::class, 'user_id' => ($user ?? $this->superadmin)->id, 'event' => $event,
            'auditable_type' => $type, 'auditable_id' => 9, 'old_values' => $old, 'new_values' => $new,
            'url' => 'http://sppict.test/admin/grades', 'ip_address' => '10.12.4.21',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
        ]);
        if ($at) {
            $audit->forceFill(['created_at' => $at])->save();
        }

        return $audit;
    }

    public function test_page_shows_malay_labels_grouped_by_day_with_event_counts(): void
    {
        $this->audit('deleted', Grade::class, ['code' => 'F44', 'name' => 'Pegawai Teknologi Maklumat'], []);
        $this->audit('updated', User::class, ['status' => 'pending'], ['status' => 'active'], now()->subDay()->toDateTimeString());

        $this->actingAs($this->superadmin)->get('/admin/audit-logs')
            ->assertOk()
            ->assertSee('bg-indigo-50/50', false)
            ->assertSee('Rekod setiap perubahan data dalam sistem')
            ->assertSeeInOrder(['Hari ini', 'Gred Jawatan', 'Pegawai Teknologi Maklumat', 'Rekod dipadam', 'Semalam', 'Pengguna', 'Status'])
            ->assertSee('Pentadbir Utama')
            ->assertSee('2 rekod sepadan');
    }

    public function test_filters_detail_and_reset(): void
    {
        $deleted = $this->audit('deleted', Grade::class, ['code' => 'F44'], []);
        $this->audit('created', \App\Models\Meeting::class, [], ['title' => 'JTICT Bil. 4/2026']);
        $this->audit('updated', \App\Models\Application::class, ['status' => 'SUBMITTED'], ['status' => 'COMPLETE'], now()->subDays(20)->toDateTimeString());

        $component = Livewire::actingAs($this->superadmin)->test(AuditLog::class)
            ->assertSee('2 rekod sepadan')            // lalai 7 hari
            ->set('period', '30')->assertSee('3 rekod sepadan');

        $component->call('setEvent', 'deleted')->assertSee('1 rekod sepadan')->assertSee('F44')->assertDontSee('JTICT Bil. 4/2026')
            ->call('setEvent', 'bukan')->assertSet('event', '');

        $component->set('module', 'mesyuarat')->assertSee('JTICT Bil. 4/2026')->assertSee('1 rekod sepadan');

        // Carian ikut label modul Bahasa Melayu.
        $component->set('module', '')->set('search', 'gred')->assertSee('1 rekod sepadan');

        // Butiran: nilai lama/baharu, IP dan pelayar.
        $component->call('toggle', $deleted->id)->assertSet('open', $deleted->id)
            ->assertSee('Nilai lama')->assertSee('10.12.4.21')->assertSee('Chrome 131 · Windows')
            ->call('toggle', $deleted->id)->assertSet('open', null);

        $component->call('resetFilters')->assertSet('search', '')->assertSet('period', '7')->assertSee('2 rekod sepadan');
    }

    public function test_presenter_hides_secrets_and_summarises_changes(): void
    {
        $audit = $this->audit('updated', User::class, ['password' => 'lama', 'name' => 'A', 'phone' => '1', 'email' => 'a@x'], ['password' => 'baharu', 'name' => 'B', 'phone' => '2', 'email' => 'b@x']);

        $changes = AuditPresenter::changes($audit);
        $this->assertSame('(disembunyikan)', $changes[0]['old']);
        $this->assertSame('Password, Nama +2', AuditPresenter::summary($audit));
        $this->assertSame('Pengguna', AuditPresenter::modelLabel(User::class));
    }
}
