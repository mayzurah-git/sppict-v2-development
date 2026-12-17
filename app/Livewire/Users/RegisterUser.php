<?php

namespace App\Livewire\Users;

use App\Enums\UserStatus;
use App\Livewire\Concerns\HandlesUserProfileFields;
use App\Livewire\Concerns\ResendsAccountSetupLinks;
use App\Models\User;
use App\Support\AccountSetupLinkSender;
use App\Support\TemporaryPassword;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * UM4: Pendaftaran pengguna oleh Urus Setia (reka bentuk diluluskan 15/12/2026).
 *
 * Akaun dicipta aktif dengan kata laluan rawak yang tidak didedahkan kepada sesiapa
 * (`must_change_password`). UM13: pengguna menerima pautan "Tetapkan Kata Laluan" melalui e-mel.
 * Jika e-mel gagal, status dipaparkan bersama butang Jana semula pautan.
 *
 * No. KP dan e-mel disemak serta-merta; butang Daftar hanya aktif apabila 9 medan wajib lengkap.
 * Semakan serta-merta itu untuk paparan sahaja: save() tetap mengesahkan semua medan di pelayan.
 */
#[Layout('layouts.app')]
class RegisterUser extends Component
{
    use HandlesUserProfileFields;
    use ResendsAccountSetupLinks;

    /**
     * Tahap capaian yang boleh didaftarkan oleh Urus Setia. `superadmin` sengaja dikecualikan.
     */
    public const ASSIGNABLE_ROLES = [
        'pengguna_biasa' => 'Pengguna Biasa (Pemohon Agensi)',
        'pentadbir_urus_setia' => 'Urus Setia',
        'pengurusan' => 'Pengurusan',
    ];

    /**
     * Susunan dan penerangan kad Tahap capaian.
     */
    public const ROLE_CARDS = [
        'pengguna_biasa' => ['label' => 'Pengguna Biasa', 'desc' => 'Pemohon agensi: daftar permohonan projek dan kemas kini kemajuan projek agensi sendiri.'],
        'pengurusan' => ['label' => 'Pengurusan', 'desc' => 'Paparan sahaja: papan pemuka, pemantauan dan laporan projek semua agensi.'],
        'pentadbir_urus_setia' => ['label' => 'Urus Setia', 'desc' => 'Semak permohonan, rekod keputusan mesyuarat, urus pengguna dan tetapan sistem.'],
    ];

    public string $role = '';

    /**
     * Akaun terakhir yang didaftarkan dan status penghantaran e-mel pautan (UM13).
     */
    #[Locked]
    public ?string $createdUserUuid = null;

    #[Locked]
    public ?string $createdUserName = null;

    #[Locked]
    public ?string $createdUserEmail = null;

    #[Locked]
    public ?bool $setupLinkSent = null;

    #[Locked]
    public ?string $createdUserRole = null;

    #[Locked]
    public ?string $createdUserAgency = null;

    public function mount(): void
    {
        $this->ensureUrusSetia();
    }

    /**
     * Ralat lama bagi sesuatu medan dibuang apabila nilainya berubah; petunjuk serta-merta
     * (pendua No. KP / e-mel) dikira semula oleh render().
     */
    public function updated(string $property): void
    {
        if (in_array($property, ['no_kad_pengenalan', 'name', 'agency_id', 'grade_id', 'phone_office', 'phone_mobile', 'email', 'role'], true)) {
            $this->resetValidation($property);
        }
    }

    public function save(): void
    {
        $this->ensureUrusSetia();
        $this->normalizeProfileFields();

        $validated = $this->validate($this->rules(), $this->messages(), $this->validationAttributes());

        $user = DB::transaction(function () use ($validated): User {
            $user = new User();
            $user->fill($this->profileAttributesForSave($validated) + [
                // Kata laluan rawak yang tidak didedahkan; pengguna menetapkan sendiri melalui pautan e-mel.
                'password' => Hash::make(TemporaryPassword::generate(32)),
            ]);
            // Didaftar oleh Urus Setia: terus aktif, kata laluan perlu ditetapkan oleh pengguna.
            $user->forceFill([
                'status' => UserStatus::Active,
                'must_change_password' => true,
            ])->save();
            $user->assignRole($validated['role']);

            return $user;
        });

        // Dihantar selepas transaksi: kegagalan e-mel tidak membatalkan pendaftaran.
        $this->afterSetupLinkAttempt($user, AccountSetupLinkSender::send($user));
        $this->createdUserRole = self::ROLE_CARDS[$validated['role']]['label'];
        $this->createdUserAgency = $user->agency?->code ?: $user->agency?->name;

        $this->clearForm();
    }

    public function clearForm(): void
    {
        $this->resetProfileFields();
        $this->reset('role');
        $this->resetValidation();
    }

    public function dismissSetupStatus(): void
    {
        $this->reset('createdUserUuid', 'createdUserName', 'createdUserEmail', 'setupLinkSent', 'createdUserRole', 'createdUserAgency');
    }

    protected function afterSetupLinkAttempt(User $user, bool $sent): void
    {
        $this->createdUserUuid = $user->uuid;
        $this->createdUserName = $user->name;
        $this->createdUserEmail = $user->email;
        $this->setupLinkSent = $sent;
    }

    protected function rules(): array
    {
        return $this->profileRules() + [
            // Whitelist di server: nilai lain (termasuk `superadmin`) ditolak walaupun dihantar secara manual.
            'role' => ['required', 'string', Rule::in(array_keys(self::ASSIGNABLE_ROLES)), Rule::exists('roles', 'name')],
        ];
    }

    protected function messages(): array
    {
        return $this->profileMessages() + [
            'role.in' => 'Tahap Capaian yang dipilih tidak dibenarkan.',
        ];
    }

    protected function validationAttributes(): array
    {
        return $this->profileAttributes() + [
            'role' => 'Tahap Capaian',
        ];
    }

    /**
     * Status setiap medan wajib untuk petunjuk serta-merta dan senarai semakan 9 medan.
     *
     * @return array{ok: array<string, bool>, ic: array{0: string, 1: string}, email: array{0: string, 1: string}}
     */
    protected function liveChecks(Collection $grades): array
    {
        $ic = trim($this->no_kad_pengenalan);
        $icFormat = preg_match('/^\d{12}$/', $ic) === 1;
        $icOwner = $icFormat ? User::withTrashed()->where('no_kad_pengenalan', $ic)->first(['id', 'name', 'deleted_at']) : null;

        $email = Str::lower(trim($this->email));
        $emailFormat = strlen($email) <= 255 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
        $emailTaken = $emailFormat && User::withTrashed()->whereRaw('LOWER(email) = ?', [$email])->exists();

        $phone = fn (string $value): bool => preg_match('/^0\d{8,10}$/', trim($value)) === 1;

        return [
            'ok' => [
                'no_kad_pengenalan' => $icFormat && $icOwner === null,
                'name' => Str::squish($this->name) !== '',
                'agency_id' => $this->agency_id !== '',
                'position_id' => $this->position_id !== '',
                'grade_id' => $this->grade_id !== '' && $grades->contains('id', (int) $this->grade_id),
                'phone_office' => $phone($this->phone_office),
                'phone_mobile' => $phone($this->phone_mobile),
                'email' => $emailFormat && ! $emailTaken,
                'role' => array_key_exists($this->role, self::ASSIGNABLE_ROLES),
            ],
            'ic' => match (true) {
                // Nama pemilik tidak dipaparkan bagi akaun yang telah dipadam.
                $icOwner !== null => ['error', 'No. Kad Pengenalan ini telah didaftarkan' . ($icOwner->trashed() ? '.' : " ({$icOwner->name}).")],
                $ic !== '' && ! $icFormat => ['error', 'Mesti 12 digit tanpa sengkang.'],
                $icFormat => ['ok', '✓ Belum didaftarkan'],
                default => ['idle', '12 digit, tanpa sengkang.'],
            },
            'email' => match (true) {
                $emailTaken => ['error', 'E-mel Rasmi ini telah didaftarkan.'],
                $email !== '' && ! $emailFormat => ['error', 'Format e-mel tidak sah.'],
                $emailFormat => ['ok', '✓ Pautan Tetapkan Kata Laluan akan dihantar ke alamat ini'],
                default => ['idle', 'Pautan Tetapkan Kata Laluan akan dihantar ke alamat ini.'],
            },
        ];
    }

    protected function ensureUrusSetia(): void
    {
        $user = auth()->user();

        // Disemak semula pada setiap tindakan Livewire (middleware route tidak diulang untuk permintaan Livewire).
        abort_unless($user?->hasRole('pentadbir_urus_setia') && $user->canUseSystem(), 403);
    }

    public function render()
    {
        $options = $this->profileOptions();

        return view('livewire.users.register-user', $options + [
            'roleCards' => self::ROLE_CARDS,
            'live' => $this->liveChecks($options['grades']),
            'pendingRegistrations' => User::pending()->count(),
            'selectedAgency' => $this->agency_id !== '' ? $options['agencies']->firstWhere('id', (int) $this->agency_id) : null,
        ]);
    }
}
