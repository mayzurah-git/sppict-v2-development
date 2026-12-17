<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\Application;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Papan pemuka Urus Setia padat (diluluskan 24/11/2026): kad tindakan kekal tetapi keterangan
 * diringkaskan; Pemantauan Projek dalam lajur kiri terus di bawah senarai (tiada ruang kosong);
 * lajur sisi melekat dengan amaran Pegawai Utama di atas.
 */
class UrusSetiaCompactDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_compact_layout_order_and_short_card_descriptions(): void
    {
        foreach (['pengguna_biasa', 'pentadbir_urus_setia', 'pengurusan', 'superadmin'] as $role) {
            Role::findOrCreate($role);
        }
        $agency = Agency::create(['code' => 'JKRNS', 'name' => 'Jabatan Kerja Raya', 'category' => 'SUK', 'is_active' => true]);
        $urusSetia = User::factory()->create(['agency_id' => $agency->id]);
        $urusSetia->assignRole('pentadbir_urus_setia');

        Application::create([
            'reference_number' => 'SPPICT/2026/0002', 'agency_id' => $agency->id, 'applicant_id' => $urusSetia->id,
            'title' => 'Perkhidmatan Sewa Guna Komputer', 'estimated_cost' => 450000, 'status' => 'SUBMITTED',
        ]);

        $this->actingAs($urusSetia)->get('/dashboard')
            ->assertOk()
            // Kad kekal (nombor besar), keterangan ringkas.
            ->assertSee('text-4xl', false)
            ->assertSee('Menunggu semakan kelengkapan.')
            ->assertSee('Menunggu kelulusan akaun.')
            ->assertDontSee('Dihantar oleh agensi, menunggu semakan kelengkapan.')
            // Tajuk senarai dalam kepala kad dengan bilangan; kategori di bawah nama projek.
            ->assertSeeInOrder(['Permohonan untuk Semakan', '1', 'Perkhidmatan Sewa Guna Komputer', 'JKRNS'])
            ->assertSee('line-clamp-1', false)
            // Pemantauan Projek terus di bawah senarai, sebelum lajur sisi.
            ->assertSeeInOrder(['id="senarai-permohonan"', 'id="pemantauan-projek"', 'Mesyuarat Akan Datang', 'Pautan Pantas'], false)
            ->assertSee('lg:sticky', false);
    }
}
