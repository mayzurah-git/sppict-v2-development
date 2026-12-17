{{-- Senarai Pengguna Urus Setia (reka bentuk diluluskan 15/12/2026). Tema Urus Setia: hijau #0c2a1f dan amber. --}}
@php
    $focus = 'focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400';
    $field = 'h-10 rounded-xl border-[#cfe0d6] text-sm font-semibold focus:border-green-700 focus:ring-green-700/20';
    // Warna peranan: Urus Setia hijau, Pengurusan kelabu gelap, Pengguna Biasa biru langit.
    $roleTheme = [
        'pentadbir_urus_setia' => ['chip' => 'bg-green-100 text-green-900', 'avatar' => 'bg-green-100 text-green-900', 'dot' => 'bg-green-800', 'on' => 'border-green-800 bg-green-100'],
        'pengurusan' => ['chip' => 'bg-slate-200 text-slate-800', 'avatar' => 'bg-slate-200 text-slate-800', 'dot' => 'bg-slate-700', 'on' => 'border-slate-700 bg-slate-200'],
        'pengguna_biasa' => ['chip' => 'bg-sky-100 text-sky-800', 'avatar' => 'bg-sky-100 text-sky-800', 'dot' => 'bg-sky-700', 'on' => 'border-sky-700 bg-sky-100'],
    ];
    $initials = fn (string $name) => collect(preg_split('/\s+/', trim(preg_replace("/^(Dato'?\s+|Datuk\s+|Haji\s+|Hajah\s+|Dr\.?\s+)+/i", '', $name))))
        ->reject(fn ($word) => in_array(strtolower($word), ['bin', 'binti', 'bt', 'bt.', 'a/p', 'a/l'], true))
        ->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
    $byRole = $summary['byRole'];
    $tiles = [
        ['key' => 'active', 'label' => 'Pengguna aktif', 'count' => $summary['active'], 'stripe' => 'bg-green-800',
            'hint' => 'Urus Setia ' . $byRole['pentadbir_urus_setia'] . ' · Pengurusan ' . $byRole['pengurusan'] . ' · Pengguna Biasa ' . $byRole['pengguna_biasa'],
            'on' => $statusFilter === 'active' && $loginFilter === ''],
        ['key' => 'never', 'label' => 'Belum pernah log masuk', 'count' => $summary['never'], 'stripe' => 'bg-sky-700',
            'hint' => 'Pautan Tetapkan Kata Laluan boleh dijana semula', 'on' => $statusFilter === 'active' && $loginFilter === 'never'],
        ['key' => 'dormant', 'label' => 'Tiada log masuk ≥ ' . $dormantMonths . ' bulan', 'count' => $summary['dormant'], 'stripe' => 'bg-amber-600',
            'hint' => 'Akan dinyahaktif automatik selepas ' . ($dormantMonths + 1) . ' bulan', 'on' => $statusFilter === 'active' && $loginFilter === 'dormant'],
        ['key' => 'inactive', 'label' => 'Tidak aktif', 'count' => $summary['inactive'], 'stripe' => 'bg-slate-400',
            'hint' => 'Boleh diaktifkan semula', 'on' => $statusFilter === 'inactive'],
    ];
    $tabs = ['active' => ['Aktif', $summary['active']], 'inactive' => ['Tidak aktif', $summary['inactive']], '' => ['Semua', $summary['active'] + $summary['inactive']]];
    $activeLogin = $statusFilter === 'active' ? $loginFilter : '';
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-[18px]">
    <div class="flex flex-wrap items-end justify-between gap-3.5">
        <div>
            <nav aria-label="Laluan" class="text-[13px] font-semibold text-slate-500">
                <a href="{{ route('dashboard') }}" class="text-green-900 hover:text-green-950">Papan Pemuka</a> <span aria-hidden="true">/</span> Pengguna <span aria-hidden="true">/</span> Senarai Pengguna
            </nav>
            <h1 class="mt-1.5 text-[26px] font-black tracking-tight text-slate-900">Senarai Pengguna</h1>
            <p class="mt-1 text-sm text-slate-600">Kemas kini maklumat dan status akaun Pengguna Biasa, Pengurusan dan Urus Setia.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('users.requests') }}" class="inline-flex items-center gap-2 min-h-11 px-3.5 rounded-xl border border-[#bbd7c6] bg-white text-green-900 text-sm font-extrabold hover:bg-[#e8f3ec] transition {{ $focus }}">
                Permohonan Pendaftaran
                @if ($pendingRegistrations > 0)
                    <span class="px-2 py-px rounded-full bg-amber-600 text-white text-xs tabular-nums" aria-label="{{ $pendingRegistrations }} menunggu">{{ number_format($pendingRegistrations) }}</span>
                @endif
            </a>
            <a href="{{ route('users.create') }}" class="inline-flex items-center gap-2 min-h-11 px-[18px] rounded-xl bg-green-800 hover:bg-green-900 text-white text-sm font-extrabold transition {{ $focus }}">
                <svg aria-hidden="true" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 5v14M5 12h14" /></svg>Daftar Pengguna
            </a>
        </div>
    </div>

    {{-- Kad ringkasan: boleh klik = penapis --}}
    <section aria-label="Ringkasan akaun" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
        @foreach ($tiles as $tile)
            <button type="button" wire:click="setTile('{{ $tile['key'] }}')" aria-pressed="{{ $tile['on'] ? 'true' : 'false' }}" wire:key="kad-{{ $tile['key'] }}"
                @class(['relative flex flex-col gap-1 pl-4 pr-3.5 py-3 rounded-[14px] border text-left overflow-hidden transition', $focus, 'border-green-800 bg-[#e8f3ec]' => $tile['on'], 'border-slate-200 bg-white hover:border-slate-300' => ! $tile['on']])>
                <span aria-hidden="true" class="absolute inset-y-0 left-0 w-1 {{ $tile['stripe'] }}"></span>
                <span class="text-xs font-extrabold text-slate-600">{{ $tile['label'] }}</span>
                <span class="text-[26px] leading-tight font-black tabular-nums text-slate-900">{{ number_format($tile['count']) }}</span>
                <span class="text-xs leading-snug text-slate-500">{{ $tile['hint'] }}</span>
            </button>
        @endforeach
    </section>

    @if (session()->has('message'))
        <div role="status" class="px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold">{{ session('message') }}</div>
    @endif
    @if (session()->has('error'))
        <div role="alert" class="px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-semibold">{{ session('error') }}</div>
    @endif
    @if (session()->has('warning'))
        <div role="alert" class="flex gap-2.5 px-4 py-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-sm">
            <span aria-hidden="true" class="shrink-0 w-5 h-5 rounded-full bg-amber-600 text-white flex items-center justify-center text-xs font-black">!</span>
            <span>{{ session('warning') }}</span>
        </div>
    @endif

    <section aria-label="Senarai pengguna" class="bg-white rounded-2xl border border-slate-200 min-w-0">
        <div class="flex flex-wrap items-center justify-between gap-3 px-3.5 border-b border-[#edf2ef]">
            <div role="tablist" aria-label="Status akaun" class="flex gap-1">
                @foreach ($tabs as $key => [$label, $count])
                    @php $on = $statusFilter === $key; @endphp
                    <button type="button" role="tab" aria-selected="{{ $on ? 'true' : 'false' }}" wire:click="setStatus('{{ $key }}')" wire:key="tab-{{ $key ?: 'semua' }}"
                        @class(['inline-flex items-center gap-2 min-h-12 px-3 border-b-[3px] text-sm font-extrabold transition', $focus, 'border-green-800 text-[#0c2a1f]' => $on, 'border-transparent text-slate-500 hover:text-slate-800' => ! $on])>
                        {{ $label }}
                        <span @class(['px-2 py-px rounded-full text-xs tabular-nums', 'bg-green-800 text-white' => $on, 'bg-[#e8f3ec] text-green-900' => ! $on])>{{ number_format($count) }}</span>
                    </button>
                @endforeach
            </div>
            <div class="flex flex-wrap gap-2 my-1.5">
                <label>
                    <span class="sr-only">Tahap capaian</span>
                    <select wire:model.live="roleFilter" class="{{ $field }} pr-9">
                        <option value="">Semua tahap capaian</option>
                        @foreach ($roleLabels as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span class="sr-only">Jabatan/Agensi</span>
                    <select wire:model.live="agencyFilter" class="w-[230px] {{ $field }} pr-9">
                        <option value="">Semua Jabatan/Agensi</option>
                        @foreach ($agencyFilterOptions as $agency)
                            <option value="{{ $agency->id }}">{{ $agency->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="relative w-[280px]">
                    <span class="sr-only">Cari pengguna</span>
                    <svg aria-hidden="true" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></svg>
                    <input type="search" wire:model.live.debounce.300ms="search" placeholder="Nama, e-mel atau No. KP" class="w-full pl-9 h-10 rounded-xl border-[#cfe0d6] text-sm focus:border-green-700 focus:ring-green-700/20">
                </label>
            </div>
        </div>

        @if ($activeLogin !== '')
            <div class="flex flex-wrap items-center justify-between gap-2.5 px-4 py-2.5 bg-[#f7faf8] border-b border-[#edf2ef] text-[13px] text-slate-700">
                <span>{{ $activeLogin === 'never' ? 'Ditapis: pengguna aktif yang belum pernah log masuk.' : 'Ditapis: pengguna aktif tanpa log masuk ' . $dormantMonths . ' bulan atau lebih.' }}</span>
                <button type="button" wire:click="setTile('active')" class="min-h-8 px-2.5 rounded-lg border border-[#bbd7c6] bg-white text-green-900 text-xs font-extrabold hover:bg-[#e8f3ec] {{ $focus }}">Buang penapis</button>
            </div>
        @endif

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1120px] text-sm">
                <thead class="bg-[#f7faf8] text-xs text-slate-600 text-left">
                    <tr>
                        <th scope="col" class="px-4 py-2.5 font-extrabold">Pengguna</th>
                        <th scope="col" class="px-4 py-2.5 font-extrabold">Jawatan / Gred</th>
                        <th scope="col" class="px-4 py-2.5 font-extrabold">Jabatan/Agensi</th>
                        <th scope="col" class="px-4 py-2.5 font-extrabold">Tahap capaian</th>
                        <th scope="col" class="px-4 py-2.5 font-extrabold">Status</th>
                        <th scope="col" class="px-4 py-2.5 font-extrabold">Log masuk terakhir</th>
                        <th scope="col" class="px-4 py-2.5 font-extrabold text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        @php
                            $userRole = $user->roles->first()?->name;
                            $theme = $roleTheme[$userRole] ?? $roleTheme['pengguna_biasa'];
                            $isActive = $user->isActive();
                            $lastLogin = $user->last_login_at;
                            $loginDays = $lastLogin ? (int) $lastLogin->copy()->startOfDay()->diffInDays(today(), true) : null;
                            $loginMonths = $lastLogin ? (int) $lastLogin->diffInMonths(now(), true) : null;
                            $dormant = $isActive && $lastLogin && $lastLogin->lt(now()->subMonths($dormantMonths));
                            $link = $setupLinks[$user->email] ?? null;
                            $linkExpired = $link && $link->copy()->addMinutes($setupLinkExpiry)->isPast();
                        @endphp
                        <tr wire:key="managed-user-{{ $user->uuid }}" class="border-t border-[#f0f4f2] align-top">
                            <td class="px-4 py-3">
                                <span class="flex gap-2.5 items-start">
                                    <span aria-hidden="true" @class(['w-9 h-9 shrink-0 rounded-full flex items-center justify-center text-xs font-black', $theme['avatar'] => $isActive, 'bg-slate-100 text-slate-500' => ! $isActive])>{{ $initials($user->name) }}</span>
                                    <span class="min-w-0">
                                        <span @class(['block font-extrabold', 'text-slate-900' => $isActive, 'text-slate-500' => ! $isActive])>{{ $user->name }}</span>
                                        <span class="block text-xs text-slate-500 break-all">{{ $user->email }}</span>
                                        <span class="block text-xs text-slate-500 font-mono">{{ \App\Livewire\Users\RegistrationRequests::maskIc($user->no_kad_pengenalan) }}</span>
                                    </span>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-slate-700">
                                {{ $user->positionRelation?->title ?? ($user->getAttribute('position') ?: '-') }}
                                @if ($user->grade) <span class="text-slate-500">/ {{ $user->grade->code }}</span> @endif
                            </td>
                            <td class="px-4 py-3 max-w-[240px]">
                                @if ($user->agency)
                                    @if ($user->agency->code)
                                        <span class="inline-block px-[7px] py-px rounded-md bg-slate-100 text-slate-700 text-[11px] font-extrabold">{{ $user->agency->code }}</span>
                                    @endif
                                    <span class="block mt-0.5 text-xs leading-snug text-slate-500">{{ $user->agency->name }}</span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-extrabold whitespace-nowrap {{ $theme['chip'] }}">{{ $roleLabels[$userRole] ?? 'Pengguna Biasa' }}</span>
                            </td>
                            <td class="px-4 py-3">
                                @if ($isActive)
                                    <span class="inline-block px-2.5 py-0.5 rounded-full bg-green-100 text-green-800 text-xs font-extrabold">{{ $user->status->label() }}</span>
                                @else
                                    <span class="inline-block px-2.5 py-0.5 rounded-full bg-slate-200 text-slate-700 text-xs font-extrabold">{{ $user->status?->label() ?? '-' }}</span>
                                    <span class="block mt-1 text-xs font-bold text-slate-600">{{ $user->inactive_reason?->label() ?? '-' }}{{ $user->status_changed_at ? ' · ' . $user->status_changed_at->format('d/m/Y') : '' }}</span>
                                    @if ($user->statusChanger)
                                        <span class="block text-[11px] text-slate-500">Oleh {{ $user->statusChanger->name }}</span>
                                    @endif
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if ($lastLogin)
                                    <span class="block font-bold tabular-nums text-slate-900">{{ $lastLogin->format('d/m/Y') }}</span>
                                    <span @class(['block text-xs', 'font-extrabold text-amber-700' => $dormant, 'text-slate-500' => ! $dormant])>
                                        {{ $loginDays === 0 ? 'Hari ini' : ($loginDays < 30 ? $loginDays . ' hari lalu' : $loginMonths . ' bulan lalu') }}{{ $dormant ? ' · hampir ' . ($dormantMonths + 1) . ' bulan' : '' }}
                                    </span>
                                @else
                                    <span class="inline-block px-2 py-0.5 rounded-md bg-sky-100 text-sky-800 text-xs font-extrabold">Belum pernah log masuk</span>
                                    @if ($isActive)
                                        <span class="block mt-0.5 text-[11px] text-slate-500">{{ $link ? ($linkExpired ? 'Pautan tamat tempoh (dihantar ' . $link->format('d/m/Y') . ')' : 'Pautan dihantar ' . $link->format('d/m/Y')) : 'Tiada pautan aktif' }}</span>
                                    @endif
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                @if ($isActive)
                                    <span class="relative inline-flex gap-1.5" x-data="{ open: false }" @keydown.escape="open = false" @click.outside="open = false">
                                        <button type="button" wire:click="openModal('{{ $user->uuid }}')" class="min-h-9 px-3 rounded-[10px] border border-[#bbd7c6] bg-white text-green-900 text-[13px] font-extrabold hover:bg-[#e8f3ec] {{ $focus }}">Kemaskini</button>
                                        <button type="button" @click="open = ! open" :aria-expanded="open.toString()" aria-label="Tindakan lain bagi {{ $user->name }}"
                                            class="w-9 h-9 rounded-[10px] border border-[#bbd7c6] text-green-900 inline-flex items-center justify-center hover:bg-[#e8f3ec] {{ $focus }}" :class="open ? 'bg-[#e8f3ec]' : 'bg-white'">
                                            <svg aria-hidden="true" class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><circle cx="5" cy="12" r="2" /><circle cx="12" cy="12" r="2" /><circle cx="19" cy="12" r="2" /></svg>
                                        </button>
                                        <span x-show="open" x-cloak x-transition.opacity class="absolute z-20 top-[42px] right-0 w-[300px] p-1.5 bg-white border border-slate-200 rounded-xl shadow-xl flex flex-col text-left whitespace-normal" style="display: none">
                                            @if (\App\Support\AccountSetupLinkSender::canResend($user))
                                                <button type="button" wire:click="resendSetupLink('{{ $user->uuid }}')" @click="open = false" wire:loading.attr="disabled"
                                                    wire:confirm="Jana semula pautan Tetapkan Kata Laluan untuk {{ $user->name }}? Pautan lama akan dibatalkan."
                                                    class="flex flex-col gap-0.5 px-3 py-2.5 rounded-lg text-left hover:bg-[#f2f8f4] {{ $focus }}">
                                                    <span class="text-sm font-bold text-green-900">Jana semula pautan kata laluan</span>
                                                    <span class="text-xs text-slate-500">Hantar pautan Tetapkan Kata Laluan baharu ke {{ $user->email }}; pautan lama dibatalkan</span>
                                                </button>
                                            @endif
                                            <button type="button" wire:click="openDeactivate('{{ $user->uuid }}')" @click="open = false" class="flex flex-col gap-0.5 px-3 py-2.5 rounded-lg text-left hover:bg-red-50 {{ $focus }}">
                                                <span class="text-sm font-bold text-red-700">Nyahaktif akaun</span>
                                                <span class="text-xs text-slate-500">Pengguna tidak dapat log masuk; sebab wajib dipilih</span>
                                            </button>
                                        </span>
                                    </span>
                                @elseif ($user->isInactive())
                                    <button type="button" wire:click="openReactivate('{{ $user->uuid }}')" class="min-h-9 px-3 rounded-[10px] border border-emerald-200 bg-emerald-50 text-emerald-800 text-[13px] font-extrabold hover:bg-emerald-100 {{ $focus }}">Aktifkan semula</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center text-slate-500">Tiada pengguna sepadan dengan carian atau penapis.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-4 py-3 flex flex-wrap items-center justify-between gap-2.5 border-t border-[#edf2ef] text-[13px] text-slate-600">
            <span>Memaparkan <strong class="text-slate-900">{{ $users->total() ? $users->firstItem() . '–' . $users->lastItem() : '0' }}</strong> daripada <strong class="text-slate-900">{{ number_format($users->total()) }}</strong> pengguna</span>
            @if ($users->hasPages())
                <span class="flex gap-1.5">
                    <button type="button" wire:click="previousPage" @disabled($users->onFirstPage()) class="min-h-9 px-3 rounded-[10px] border border-[#bbd7c6] bg-white font-extrabold text-green-900 hover:bg-[#e8f3ec] disabled:bg-slate-50 disabled:text-slate-400 disabled:border-slate-200 disabled:cursor-not-allowed {{ $focus }}">‹ Sebelum</button>
                    <button type="button" wire:click="nextPage" @disabled(! $users->hasMorePages()) class="min-h-9 px-3 rounded-[10px] border border-[#bbd7c6] bg-white font-extrabold text-green-900 hover:bg-[#e8f3ec] disabled:bg-slate-50 disabled:text-slate-400 disabled:border-slate-200 disabled:cursor-not-allowed {{ $focus }}">Seterusnya ›</button>
                </span>
            @endif
        </div>
    </section>

    <p class="text-xs text-slate-500">Akaun Superadmin dan akaun anda sendiri tidak disenaraikan; kemas kini maklumat sendiri melalui Profil. Akaun yang tiada log masuk melebihi {{ $dormantMonths + 1 }} bulan dinyahaktifkan secara automatik.</p>

    {{-- Modal Kemaskini Pengguna --}}
    @if ($showModal && $editing)
        @php $editTheme = $roleTheme[$editing->roles->first()?->name] ?? $roleTheme['pengguna_biasa']; @endphp
        <div class="fixed inset-0 z-50 flex items-start justify-center p-4 pt-[6vh] bg-slate-900/50 backdrop-blur-sm overflow-y-auto">
            <div role="dialog" aria-modal="true" aria-labelledby="tajuk-kemaskini" class="bg-white rounded-2xl shadow-xl w-full max-w-[720px] overflow-hidden">
                <div class="px-6 py-[18px] flex items-start justify-between gap-3 border-b border-[#edf2ef]">
                    <span class="flex gap-3 items-center">
                        <span aria-hidden="true" class="w-11 h-11 rounded-full flex items-center justify-center text-sm font-black {{ $editTheme['avatar'] }}">{{ $initials($editing->name) }}</span>
                        <span>
                            <h2 id="tajuk-kemaskini" class="text-xl font-black text-slate-900">Kemaskini Pengguna</h2>
                            <span class="text-[13px] text-slate-500">{{ $editing->name }} · {{ $roleLabels[$editing->roles->first()?->name] ?? '-' }}</span>
                        </span>
                    </span>
                    <button type="button" wire:click="closeModal" aria-label="Tutup" class="w-10 h-10 shrink-0 rounded-[10px] bg-slate-100 text-slate-700 text-xl leading-none hover:bg-slate-200 {{ $focus }}">×</button>
                </div>

                <div class="px-6 py-[18px] space-y-[18px]">
                    <fieldset class="grid grid-cols-1 md:grid-cols-[200px_minmax(0,1fr)] gap-3">
                        <legend class="pb-2 text-xs font-black tracking-wider uppercase text-green-800">Maklumat peribadi</legend>
                        <div>
                            <x-form.input label="No. Kad Pengenalan" wire:model="no_kad_pengenalan" inputmode="numeric" maxlength="12" hint="12 digit, tanpa sengkang." required />
                            @error('no_kad_pengenalan') <span class="text-red-600 text-xs block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <x-form.input label="Nama Penuh" wire:model="name" required />
                            @error('name') <span class="text-red-600 text-xs block">{{ $message }}</span> @enderror
                        </div>
                    </fieldset>

                    <fieldset class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <legend class="pb-2 text-xs font-black tracking-wider uppercase text-green-800">Penempatan</legend>
                        <div class="md:col-span-2">
                            <x-form.select label="Jabatan/Agensi" wire:model.live="agency_id" required>
                                <option value="">-- Pilih Jabatan/Agensi --</option>
                                @foreach ($agencies as $agency)
                                    <option value="{{ $agency->id }}">{{ $agency->name }}</option>
                                @endforeach
                            </x-form.select>
                            @error('agency_id') <span class="text-red-600 text-xs block">{{ $message }}</span> @enderror
                        </div>
                        @if ($editingOfficerRefs->isNotEmpty())
                            <div role="note" class="md:col-span-2 flex gap-2.5 px-3 py-2.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-[13px] leading-normal">
                                <span aria-hidden="true" class="shrink-0 w-5 h-5 rounded-full bg-amber-600 text-white flex items-center justify-center text-xs font-black">!</span>
                                <span>{{ $editing->name }} ialah Pegawai Bertanggungjawab bagi {{ $editingOfficerRefs->count() }} permohonan/projek ({{ $editingOfficerRefs->implode(', ') }}). Selepas bertukar agensi, pegawai ini tidak lagi boleh mengisi kemajuan projek tersebut; sila lantik pegawai baharu.</span>
                            </div>
                        @endif
                        <div>
                            <x-form.select label="Jawatan" wire:model.live="position_id" required>
                                <option value="">-- Pilih Jawatan --</option>
                                @foreach ($positions as $position)
                                    <option value="{{ $position->id }}">{{ $position->title }}</option>
                                @endforeach
                            </x-form.select>
                            @error('position_id') <span class="text-red-600 text-xs block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <x-form.select label="Gred" wire:model="grade_id" wire:key="managed-grades-for-{{ $position_id ?: 'none' }}" :disabled="$grades->isEmpty()" required>
                                <option value="">{{ $position_id === '' ? '-- Pilih Jawatan dahulu --' : '-- Pilih Gred --' }}</option>
                                @foreach ($grades as $grade)
                                    <option value="{{ $grade->id }}">{{ $grade->code }}</option>
                                @endforeach
                            </x-form.select>
                            @if ($position_id !== '' && $grades->isEmpty())
                                <span class="text-red-600 text-xs block">Tiada Gred yang sah bagi Jawatan ini.</span>
                            @endif
                            @error('grade_id') <span class="text-red-600 text-xs block">{{ $message }}</span> @enderror
                        </div>
                        <p class="md:col-span-2 -mt-1 text-xs text-slate-500">Skim perkhidmatan: <strong class="text-slate-700">{{ $serviceScheme ? $serviceScheme->code . ' — ' . $serviceScheme->name : 'dipaparkan selepas Jawatan dipilih' }}</strong> (ikut Jawatan). Pilihan Gred ikut Jawatan yang dipilih.</p>
                    </fieldset>

                    <fieldset class="grid grid-cols-1 md:grid-cols-[160px_160px_minmax(0,1fr)] gap-3">
                        <legend class="pb-2 text-xs font-black tracking-wider uppercase text-green-800">Hubungan</legend>
                        <div>
                            <x-form.input label="No. Telefon Pejabat" type="tel" wire:model="phone_office" inputmode="numeric" maxlength="11" hint="cth. 067659999" required />
                            @error('phone_office') <span class="text-red-600 text-xs block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <x-form.input label="No. Telefon HP" type="tel" wire:model="phone_mobile" inputmode="numeric" maxlength="11" hint="cth. 0123456789" required />
                            @error('phone_mobile') <span class="text-red-600 text-xs block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <x-form.input label="E-mel Rasmi" type="email" wire:model="email" required />
                            @error('email') <span class="text-red-600 text-xs block">{{ $message }}</span> @enderror
                        </div>
                    </fieldset>

                    <fieldset class="space-y-2">
                        <legend class="pb-2 text-xs font-black tracking-wider uppercase text-green-800">Tahap Capaian</legend>
                        <div role="radiogroup" aria-label="Tahap Capaian" class="flex flex-wrap gap-1.5">
                            @foreach ($roleLabels as $value => $label)
                                @php
                                    $allowed = array_key_exists($value, $roleOptions);
                                    $picked = $role === $value;
                                @endphp
                                <label wire:key="peranan-{{ $value }}" @class(['inline-flex items-center gap-2 min-h-10 px-3.5 rounded-full border text-[13px] font-extrabold transition has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-amber-400',
                                    $roleTheme[$value]['on'] . ' text-slate-900' => $picked,
                                    'border-slate-200 bg-white text-slate-900 cursor-pointer hover:border-slate-300' => ! $picked && $allowed,
                                    'border-slate-200 bg-slate-50 text-slate-400 cursor-not-allowed' => ! $picked && ! $allowed])>
                                    <input type="radio" wire:model.live="role" value="{{ $value }}" class="sr-only" @disabled(! $allowed)>
                                    <span aria-hidden="true" @class(['w-2.5 h-2.5 rounded-full', $roleTheme[$value]['dot'] => $allowed || $picked, 'bg-slate-300' => ! $allowed && ! $picked])></span>
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                        <p class="text-xs text-slate-500">{{ count($roleOptions) < 2 ? 'Peranan Urus Setia hanya boleh ditukar oleh Superadmin.' : 'Urus Setia boleh menukar antara Pengguna Biasa dan Pengurusan sahaja.' }}</p>
                        @error('role') <span class="text-red-600 text-xs block">{{ $message }}</span> @enderror
                    </fieldset>
                </div>

                <div class="px-6 py-3.5 flex justify-end gap-2.5 border-t border-[#edf2ef] bg-[#f9fbfa]">
                    <button type="button" wire:click="closeModal" class="min-h-11 px-[18px] rounded-xl border border-[#cfe0d6] bg-white text-sm font-extrabold text-slate-700 hover:bg-slate-50 {{ $focus }}">Batal</button>
                    <button type="button" wire:click="save" wire:loading.attr="disabled" wire:target="save" class="min-h-11 px-[22px] rounded-xl bg-green-800 hover:bg-green-900 disabled:opacity-60 text-white text-sm font-extrabold {{ $focus }}">Simpan</button>
                </div>
            </div>
        </div>
    @endif

    {{-- UM11: modal Nyahaktif Akaun --}}
    @include('livewire.partials.deactivate-user-modal')

    {{-- Dialog Aktifkan semula --}}
    @if ($reactivating)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm" wire:key="reactivate-{{ $reactivating->uuid }}">
            <div role="dialog" aria-modal="true" aria-labelledby="tajuk-aktif" class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
                <div class="px-[22px] py-5 flex items-start gap-3">
                    <span aria-hidden="true" class="w-10 h-10 shrink-0 rounded-full bg-green-100 text-green-800 flex items-center justify-center">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7" /></svg>
                    </span>
                    <div>
                        <h3 id="tajuk-aktif" class="text-lg font-black text-slate-900">Aktifkan semula akaun?</h3>
                        <p class="mt-1 text-sm leading-relaxed text-slate-600">
                            <span class="font-bold text-slate-900">{{ $reactivating->name }}</span> akan dapat log masuk semula dengan kata laluan sedia ada.
                            Dinyahaktif: {{ $reactivating->inactive_reason?->label() ?? '-' }}{{ $reactivating->status_changed_at ? ' · ' . $reactivating->status_changed_at->format('d/m/Y') : '' }}.
                        </p>
                    </div>
                </div>
                <div class="px-[22px] py-3.5 flex justify-end gap-2.5 bg-[#f9fbfa] border-t border-[#edf2ef]">
                    <button type="button" wire:click="closeReactivate" class="min-h-11 px-[18px] rounded-xl border border-[#cfe0d6] bg-white text-sm font-extrabold text-slate-700 hover:bg-slate-50 {{ $focus }}">Batal</button>
                    <button type="button" wire:click="confirmReactivate" wire:loading.attr="disabled" class="min-h-11 px-[18px] rounded-xl bg-green-800 hover:bg-green-900 disabled:opacity-60 text-white text-sm font-extrabold {{ $focus }}">Aktifkan semula</button>
                </div>
            </div>
        </div>
    @endif
</div>
