{{-- Pengurusan Pengguna (reka bentuk diluluskan 24/11/2026; borang kekal modal di tengah). Tema Superadmin: indigo. --}}
@php
    // Warna peranan mengikut tema setiap peranan (App\Support\RoleTheme).
    $roleStyles = [
        'superadmin' => ['bg-indigo-100 text-indigo-950', 'bg-indigo-700', 'Pengguna, peranan, data induk dan log audit'],
        'pentadbir_urus_setia' => ['bg-emerald-100 text-emerald-950', 'bg-emerald-700', 'Semakan permohonan, mesyuarat dan agensi'],
        'pengurusan' => ['bg-slate-200 text-slate-800', 'bg-slate-600', 'Papan pemuka dan laporan, baca sahaja'],
        'pengguna_biasa' => ['bg-sky-100 text-sky-900', 'bg-sky-600', 'Mohon projek dan isi kemajuan'],
    ];
    $statusStyles = [
        'active' => 'bg-green-100 text-green-800',
        'pending' => 'bg-amber-100 text-amber-800',
        'inactive' => 'bg-slate-200 text-slate-700',
        'rejected' => 'bg-red-100 text-red-800',
    ];
    $statusTabs = ['' => ['Semua', $statusCounts->sum()]];
    foreach (\App\Enums\UserStatus::cases() as $case) {
        $statusTabs[$case->value] = [$case->label(), $statusCounts[$case->value] ?? 0];
    }
    $focus = 'focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-300';
    $legend = 'pb-2.5 text-xs font-extrabold tracking-[0.08em] uppercase text-indigo-800';
@endphp

<div class="min-h-screen bg-indigo-50/50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-3.5">
            <div>
                <nav aria-label="Laluan" class="text-[13px] font-semibold text-slate-500">
                    <a href="{{ route('dashboard') }}" class="text-indigo-800 hover:text-indigo-950">Papan Pemuka</a> <span aria-hidden="true">/</span> Pengurusan Pengguna
                </nav>
                <h1 class="mt-1.5 text-[26px] font-black tracking-tight text-slate-900">Pengurusan Pengguna</h1>
                <p class="mt-1 text-sm text-slate-600">Akaun pengguna, peranan capaian, agensi dan status akaun.</p>
            </div>
            <button type="button" wire:click="openModal" class="inline-flex items-center gap-2 min-h-11 px-[18px] rounded-xl bg-indigo-900 hover:bg-indigo-950 text-white text-sm font-extrabold transition {{ $focus }}">
                <svg aria-hidden="true" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 5v14M5 12h14" /></svg>Daftar Pengguna
            </button>
        </div>

        @foreach (['message' => 'bg-emerald-50 border-emerald-200 text-emerald-800', 'error' => 'bg-red-50 border-red-200 text-red-800', 'warning' => 'bg-amber-50 border-amber-200 text-amber-900'] as $key => $class)
            @if (session()->has($key))
                <div role="{{ $key === 'message' ? 'status' : 'alert' }}" class="px-4 py-3 rounded-xl border text-sm font-semibold {{ $class }}">{{ session($key) }}</div>
            @endif
        @endforeach

        <section aria-label="Senarai pengguna" class="bg-white rounded-2xl border border-indigo-100">
            <div role="tablist" aria-label="Status akaun" class="flex gap-1 px-3.5 border-b border-indigo-50 overflow-x-auto">
                @foreach ($statusTabs as $value => [$label, $count])
                    <button type="button" role="tab" aria-selected="{{ $statusFilter === $value ? 'true' : 'false' }}" wire:click="setStatusFilter('{{ $value }}')"
                        @class(['inline-flex items-center gap-2 min-h-12 px-3 border-b-[3px] text-sm font-extrabold whitespace-nowrap transition', $focus, 'border-indigo-900 text-indigo-950' => $statusFilter === $value, 'border-transparent text-slate-500 hover:text-slate-800' => $statusFilter !== $value])>
                        {{ $label }}
                        <span @class(['px-2 rounded-full text-xs tabular-nums', 'bg-indigo-900 text-white' => $statusFilter === $value, 'bg-indigo-50 text-indigo-800' => $statusFilter !== $value])>{{ number_format($count) }}</span>
                    </button>
                @endforeach
            </div>

            <div class="px-[18px] py-3.5 flex flex-wrap items-center gap-3 border-b border-indigo-50">
                <label class="relative flex-[1_1_320px]">
                    <span class="sr-only">Cari pengguna</span>
                    <svg aria-hidden="true" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></svg>
                    <input type="search" wire:model.live.debounce.300ms="search" placeholder="Nama, e-mel atau No. KP" class="w-full h-11 pl-9 rounded-xl border-indigo-200 text-sm focus:border-indigo-700 focus:ring-indigo-700/20">
                </label>
                <div role="group" aria-label="Peranan" class="flex flex-wrap gap-1.5">
                    @foreach (['' => ['Semua peranan', 'bg-slate-500']] + collect($roleLabels)->map(fn ($label, $key) => [$label, $roleStyles[$key][1]])->all() as $value => [$label, $dot])
                        <button type="button" wire:click="setRoleFilter('{{ $value }}')" aria-pressed="{{ $roleFilter === $value ? 'true' : 'false' }}"
                            @class(['inline-flex items-center gap-1.5 min-h-9 px-3 rounded-full border text-[13px] font-extrabold transition', $focus, 'bg-indigo-950 border-indigo-950 text-white' => $roleFilter === $value, 'bg-white border-indigo-200 text-slate-700 hover:border-indigo-300' => $roleFilter !== $value])>
                            <span aria-hidden="true" class="w-2 h-2 rounded-full {{ $dot }}"></span>{{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[1000px] text-sm">
                    <thead class="bg-indigo-50/40 text-xs text-slate-600 text-left">
                        <tr>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold">Pengguna</th>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold">Jawatan / Gred</th>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold">Agensi</th>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold">Peranan</th>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold">Status</th>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold text-right">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            @php
                                $userRole = $user->roles->first()?->name;
                                [$roleClass, $roleDot] = $roleStyles[$userRole] ?? ['bg-slate-100 text-slate-600', 'bg-slate-400'];
                                $initials = \Illuminate\Support\Str::upper(collect(preg_split('/\s+/', trim($user->name)))
                                    ->reject(fn ($word) => in_array(\Illuminate\Support\Str::lower($word), ['bin', 'binti', 'a/p', 'a/l'], true))
                                    ->take(2)->map(fn ($word) => \Illuminate\Support\Str::substr($word, 0, 1))->implode(''));
                            @endphp
                            <tr class="border-t border-indigo-50/80" wire:key="user-{{ $user->uuid }}">
                                <td class="px-[18px] py-3">
                                    <span class="flex items-center gap-3">
                                        <span aria-hidden="true" class="w-9 h-9 shrink-0 rounded-full flex items-center justify-center text-xs font-extrabold {{ $roleClass }}">{{ $initials }}</span>
                                        <span class="min-w-0 leading-snug">
                                            <span class="block font-extrabold text-slate-900">{{ $user->name }}</span>
                                            <span class="block text-xs text-slate-500">{{ $user->email }}</span>
                                            <span class="block text-xs text-slate-500 font-mono">{{ \App\Livewire\Users\RegistrationRequests::maskIc($user->no_kad_pengenalan) }}</span>
                                        </span>
                                    </span>
                                </td>
                                <td class="px-[18px] py-3 leading-snug">
                                    <span class="block font-semibold text-slate-800">{{ $user->positionRelation?->title ?? ($user->getAttribute('position') ?: '-') }}</span>
                                    @if ($user->grade)<span class="text-xs text-slate-500">Gred {{ $user->grade->code }}</span>@endif
                                </td>
                                <td class="px-[18px] py-3 text-slate-700">{{ $user->agency->name ?? 'Tiada Agensi' }}</td>
                                <td class="px-[18px] py-3">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-extrabold {{ $roleClass }}"><span aria-hidden="true" class="w-1.5 h-1.5 rounded-full {{ $roleDot }}"></span>{{ \App\Livewire\Admin\UserManagement::roleLabel($userRole) }}</span>
                                </td>
                                <td class="px-[18px] py-3 leading-snug">
                                    <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-extrabold {{ $statusStyles[$user->status?->value] ?? 'bg-slate-100 text-slate-700' }}">{{ $user->status?->label() ?? '-' }}</span>
                                    @if ($user->isInactive())
                                        <span class="block mt-1 text-xs text-slate-500">{{ $user->inactive_reason?->label() ?? '-' }}{{ $user->status_changed_at ? ' · ' . $user->status_changed_at->format('d/m/Y') : '' }}{{ $user->statusChanger ? ' · ' . $user->statusChanger->name : '' }}</span>
                                    @elseif ($user->must_change_password)
                                        <span class="block mt-1 text-xs font-bold text-amber-700">Belum tetapkan kata laluan</span>
                                    @endif
                                    <span class="block text-xs text-slate-500">Log masuk: {{ $user->last_login_at?->format('d/m/Y') ?? 'Tiada rekod' }}</span>
                                </td>
                                <td class="px-[18px] py-3 text-right whitespace-nowrap">
                                    <span class="relative inline-flex gap-1.5" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
                                        <button type="button" wire:click="openModal('{{ $user->uuid }}')" class="min-h-9 px-3 rounded-[10px] border border-indigo-200 bg-white text-[13px] font-extrabold text-indigo-800 hover:bg-indigo-50 {{ $focus }}">Kemaskini</button>
                                        <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-label="Tindakan lain bagi {{ $user->name }}"
                                            class="w-9 h-9 rounded-[10px] border border-indigo-200 bg-white text-indigo-800 hover:bg-indigo-50 inline-flex items-center justify-center {{ $focus }}" x-bind:class="open && 'bg-indigo-50'">
                                            <svg aria-hidden="true" class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><circle cx="5" cy="12" r="2" /><circle cx="12" cy="12" r="2" /><circle cx="19" cy="12" r="2" /></svg>
                                        </button>
                                        <span x-cloak x-show="open" x-transition.opacity class="absolute z-20 top-11 right-0 w-60 p-1.5 bg-white border border-indigo-100 rounded-xl shadow-lg flex flex-col text-left whitespace-normal" style="display: none">
                                            <button type="button" x-on:click="open = false" wire:click="resetPassword('{{ $user->uuid }}')" wire:loading.attr="disabled"
                                                wire:confirm="Set semula kata laluan {{ $user->name }}? Kata laluan semasa dibatalkan dan pautan Tetapkan Kata Laluan dihantar ke e-mel pengguna."
                                                class="px-3 py-2.5 rounded-lg text-left hover:bg-indigo-50 {{ $focus }}">
                                                <span class="block text-sm font-bold text-slate-900">Set semula kata laluan</span>
                                                <span class="block text-xs text-slate-500">Hantar pautan Tetapkan Kata Laluan ke e-mel</span>
                                            </button>
                                            @if ($user->isActive())
                                                <button type="button" x-on:click="open = false" wire:click="openDeactivate('{{ $user->uuid }}')" class="px-3 py-2.5 rounded-lg text-left hover:bg-red-50 {{ $focus }}">
                                                    <span class="block text-sm font-bold text-red-700">Nyahaktif akaun</span>
                                                    <span class="block text-xs text-slate-500">Sekat log masuk dengan sebab</span>
                                                </button>
                                            @elseif ($user->isInactive())
                                                <button type="button" x-on:click="open = false" wire:click="reactivate('{{ $user->uuid }}')" wire:loading.attr="disabled"
                                                    wire:confirm="Aktifkan semula akaun {{ $user->name }}? Pengguna akan dapat log masuk semula."
                                                    class="px-3 py-2.5 rounded-lg text-left hover:bg-emerald-50 {{ $focus }}">
                                                    <span class="block text-sm font-bold text-emerald-700">Aktifkan Semula</span>
                                                    <span class="block text-xs text-slate-500">Pengguna boleh log masuk semula</span>
                                                </button>
                                            @endif
                                        </span>
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-[18px] py-12 text-center text-slate-500">Tiada pengguna sepadan dengan penapis.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($users->total() > 0)
                <div class="px-[18px] py-3 flex flex-wrap items-center justify-between gap-2.5 border-t border-indigo-50 text-[13px] text-slate-600">
                    <span>Memaparkan <strong class="text-slate-900">{{ $users->firstItem() }}–{{ $users->lastItem() }}</strong> daripada <strong class="text-slate-900">{{ number_format($users->total()) }}</strong> pengguna</span>
                    <span class="flex gap-1.5">
                        <button type="button" wire:click="previousPage" @disabled($users->onFirstPage()) class="min-h-9 px-3 rounded-[10px] border border-indigo-200 bg-white font-extrabold text-indigo-800 hover:bg-indigo-50 disabled:bg-indigo-50/40 disabled:text-slate-400 disabled:border-indigo-100 disabled:cursor-not-allowed {{ $focus }}">← Sebelum</button>
                        <button type="button" wire:click="nextPage" @disabled(! $users->hasMorePages()) class="min-h-9 px-3 rounded-[10px] border border-indigo-200 bg-white font-extrabold text-indigo-800 hover:bg-indigo-50 disabled:bg-indigo-50/40 disabled:text-slate-400 disabled:border-indigo-100 disabled:cursor-not-allowed {{ $focus }}">Seterusnya →</button>
                    </span>
                </div>
            @endif
        </section>
    </div>

    {{-- Modal Daftar / Kemaskini Pengguna (kekal di tengah) --}}
    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm" x-data x-on:keydown.escape.window="$wire.closeModal()">
            <div role="dialog" aria-modal="true" aria-labelledby="tajuk-borang-pengguna" class="bg-white rounded-2xl shadow-xl w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden">
                <div class="px-6 py-5 flex items-start justify-between gap-3 border-b border-indigo-50">
                    <div>
                        <h2 id="tajuk-borang-pengguna" class="text-xl font-black text-slate-900">{{ $userUuid ? 'Kemaskini Pengguna' : 'Daftar Pengguna' }}</h2>
                        <p class="mt-1 text-[13px] text-slate-500">{{ $userUuid ? trim($name . ' · ' . $email, ' ·') : 'Akaun Urus Setia atau Superadmin baharu' }}</p>
                    </div>
                    <button type="button" wire:click="closeModal" aria-label="Tutup" class="w-10 h-10 shrink-0 rounded-[10px] bg-slate-100 hover:bg-slate-200 text-slate-700 text-xl leading-none {{ $focus }}">×</button>
                </div>

                <div class="flex-1 overflow-y-auto px-6 py-5 space-y-6">
                    <fieldset class="space-y-3">
                        <legend class="{{ $legend }}">Maklumat peribadi</legend>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <x-form.input label="No. Kad Pengenalan" wire:model="no_kad_pengenalan" inputmode="numeric" maxlength="12" hint="12 digit, tanpa sengkang." required />
                                @error('no_kad_pengenalan') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <x-form.input label="Nama Penuh" wire:model="name" required />
                                @error('name') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </fieldset>

                    <fieldset class="space-y-3">
                        <legend class="{{ $legend }}">Penempatan</legend>
                        <div>
                            <x-form.select label="Agensi" wire:model="agency_id" required>
                                <option value="">-- Pilih Agensi --</option>
                                @foreach ($agencies as $agency)
                                    <option value="{{ $agency->id }}">{{ $agency->name }}</option>
                                @endforeach
                            </x-form.select>
                            @error('agency_id') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <x-form.select label="Jawatan" wire:model.live="position_id" required>
                                    <option value="">-- Pilih Jawatan --</option>
                                    @foreach ($positions as $position)
                                        <option value="{{ $position->id }}">{{ $position->title }}</option>
                                    @endforeach
                                </x-form.select>
                                @error('position_id') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <x-form.select label="Gred" wire:model="grade_id" wire:key="grades-for-{{ $position_id ?: 'none' }}" :disabled="$grades->isEmpty()" required>
                                    <option value="">{{ $position_id === '' ? '-- Pilih Jawatan dahulu --' : '-- Pilih Gred --' }}</option>
                                    @foreach ($grades as $grade)
                                        <option value="{{ $grade->id }}">{{ $grade->code }}</option>
                                    @endforeach
                                </x-form.select>
                                @if ($position_id !== '' && $grades->isEmpty())
                                    <span class="text-red-600 text-xs block mt-1">Tiada Gred yang sah bagi Jawatan ini.</span>
                                @endif
                                @error('grade_id') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 px-3 py-2.5 rounded-xl bg-indigo-50/40 border border-dashed border-indigo-200 text-[13px] text-slate-700">
                            <span class="font-extrabold text-slate-600">Skim Perkhidmatan</span>
                            <span class="font-semibold">{{ $serviceScheme ? $serviceScheme->code . ' — ' . $serviceScheme->name : 'Dipaparkan selepas Jawatan dipilih' }}</span>
                            <span class="ms-auto text-xs text-slate-500">ikut Jawatan</span>
                        </div>
                    </fieldset>

                    <fieldset class="space-y-2.5">
                        <legend class="{{ $legend }}">Peranan / Tahap Capaian <span class="text-red-600" aria-hidden="true">*</span></legend>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            @foreach ($roleOptions as $value => $label)
                                <label wire:key="role-option-{{ $value }}" @class(['flex items-start gap-2.5 p-3 rounded-xl border cursor-pointer transition has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-indigo-300', 'border-2 border-indigo-900 bg-indigo-50' => $role === $value, 'border-indigo-100 bg-white hover:border-indigo-300' => $role !== $value])>
                                    <input type="radio" wire:model.live="role" value="{{ $value }}" name="role" class="mt-0.5 w-4 h-4 text-indigo-900 border-indigo-300 focus:ring-indigo-300">
                                    <span>
                                        <span class="block text-sm font-extrabold text-slate-900">{{ $label }}</span>
                                        <span class="block text-xs leading-snug text-slate-500">{{ $roleStyles[$value][2] ?? '' }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @unless ($userUuid)
                            <p class="text-xs text-slate-500">Akaun baharu oleh Superadmin: Urus Setia atau Superadmin sahaja. Pemohon Agensi mendaftar sendiri.</p>
                        @endunless
                        @error('role') <span class="text-red-600 text-xs block">{{ $message }}</span> @enderror
                    </fieldset>

                    <fieldset class="space-y-3">
                        <legend class="{{ $legend }}">Hubungan</legend>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <x-form.input label="No. Telefon Pejabat" type="tel" wire:model="phone_office" inputmode="numeric" maxlength="11" hint="Digit sahaja, cth. 067659999" required />
                                @error('phone_office') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <x-form.input label="No. Telefon Bimbit" type="tel" wire:model="phone_mobile" inputmode="numeric" maxlength="11" hint="Digit sahaja, cth. 0123456789" required />
                                @error('phone_mobile') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
                            </div>
                        </div>
                        <div>
                            <x-form.input label="E-mel Rasmi" type="email" wire:model="email" required />
                            @error('email') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
                        </div>
                    </fieldset>

                    @unless ($userUuid)
                        <div class="flex gap-2.5 px-3.5 py-3 rounded-xl bg-indigo-50 text-indigo-900 text-[13px] leading-relaxed">
                            <svg aria-hidden="true" class="w-[18px] h-[18px] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2" /><path d="m3 7 9 6 9-6" /></svg>
                            <span>Pautan Tetapkan Kata Laluan (sah 72 jam) akan dihantar ke e-mel pengguna selepas akaun didaftarkan.</span>
                        </div>
                    @endunless
                </div>

                <div class="px-6 py-4 flex justify-end gap-2.5 border-t border-indigo-50 bg-indigo-50/30">
                    <button type="button" wire:click="closeModal" class="min-h-11 px-[18px] rounded-xl border border-indigo-200 bg-white text-sm font-extrabold text-slate-700 hover:bg-slate-50 {{ $focus }}">Batal</button>
                    <button type="button" wire:click="saveUser" wire:loading.attr="disabled" wire:target="saveUser" class="min-h-11 px-[22px] rounded-xl bg-indigo-900 hover:bg-indigo-950 disabled:opacity-60 text-white text-sm font-extrabold {{ $focus }}">{{ $userUuid ? 'Simpan Perubahan' : 'Daftar & Hantar Pautan' }}</button>
                </div>
            </div>
        </div>
    @endif

    {{-- UM11: modal Nyahaktif Akaun (dikongsi dengan halaman Pengguna Urus Setia) --}}
    @include('livewire.partials.deactivate-user-modal')
</div>
