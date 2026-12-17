{{-- Daftar Pengguna Urus Setia (reka bentuk diluluskan 15/12/2026). Tema Urus Setia: hijau #0c2a1f dan amber. --}}
@php
    $focus = 'focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400';
    $input = 'block w-full h-11 px-3 rounded-xl border bg-white text-sm font-medium text-slate-900 placeholder:text-slate-400 focus:border-green-700 focus:ring-[3px] focus:ring-green-700/15';
    $label = 'flex flex-col gap-1.5 text-[13px] font-bold text-slate-700';
    $hintTone = ['idle' => 'text-slate-500 font-medium', 'ok' => 'text-green-800 font-bold', 'error' => 'text-red-700 font-bold'];
    // Warna peranan: Urus Setia hijau, Pengurusan kelabu gelap, Pengguna Biasa biru langit.
    $roleTheme = [
        'pengguna_biasa' => ['on' => 'border-2 border-sky-700 bg-sky-100', 'dot' => 'bg-sky-700', 'ring' => 'border-sky-700', 'chip' => 'bg-sky-100 text-sky-800'],
        'pengurusan' => ['on' => 'border-2 border-slate-700 bg-slate-200', 'dot' => 'bg-slate-700', 'ring' => 'border-slate-700', 'chip' => 'bg-slate-200 text-slate-800'],
        'pentadbir_urus_setia' => ['on' => 'border-2 border-green-800 bg-green-100', 'dot' => 'bg-green-800', 'ring' => 'border-green-800', 'chip' => 'bg-green-100 text-green-900'],
    ];
    $ok = $live['ok'];
    $checks = [
        'no_kad_pengenalan' => 'No. Kad Pengenalan', 'name' => 'Nama penuh', 'agency_id' => 'Jabatan/Agensi', 'position_id' => 'Jawatan', 'grade_id' => 'Gred',
        'phone_office' => 'No. telefon pejabat', 'phone_mobile' => 'No. telefon bimbit', 'email' => 'E-mel rasmi', 'role' => 'Tahap capaian',
    ];
    $done = count(array_filter($ok));
    $complete = $done === count($checks);
    $previewName = \Illuminate\Support\Str::squish($name);
    $initials = $previewName === '' ? '?' : collect(explode(' ', $previewName))
        ->reject(fn ($word) => in_array(strtolower($word), ['bin', 'binti', 'bt', 'bt.', 'a/p', 'a/l'], true))
        ->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
    $pickedRole = $roleCards[$role] ?? null;
    $usersUrl = fn (?string $term) => route('users.index', $term ? ['carian' => $term] : []);
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-[18px]">
    <div class="flex flex-wrap items-end justify-between gap-3.5">
        <div>
            <nav aria-label="Laluan" class="text-[13px] font-semibold text-slate-500">
                <a href="{{ route('dashboard') }}" class="text-green-900 hover:text-green-950">Papan Pemuka</a> <span aria-hidden="true">/</span>
                <a href="{{ route('users.index') }}" class="text-green-900 hover:text-green-950">Pengguna</a> <span aria-hidden="true">/</span> Daftar Pengguna
            </nav>
            <h1 class="mt-1.5 text-[26px] font-black tracking-tight text-slate-900">Daftar Pengguna</h1>
            <p class="mt-1 text-sm text-slate-600">Akaun yang didaftarkan oleh Urus Setia terus aktif. Pautan Tetapkan Kata Laluan dihantar ke e-mel pengguna.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('users.index') }}" class="inline-flex items-center min-h-11 px-3.5 rounded-xl border border-[#bbd7c6] bg-white text-green-900 text-sm font-extrabold hover:bg-[#e8f3ec] transition {{ $focus }}">Senarai Pengguna</a>
            <a href="{{ route('users.requests') }}" class="inline-flex items-center gap-2 min-h-11 px-3.5 rounded-xl border border-[#bbd7c6] bg-white text-green-900 text-sm font-extrabold hover:bg-[#e8f3ec] transition {{ $focus }}">
                Permohonan Pendaftaran
                @if ($pendingRegistrations > 0)
                    <span class="px-2 py-px rounded-full bg-amber-600 text-white text-xs tabular-nums" aria-label="{{ $pendingRegistrations }} menunggu">{{ number_format($pendingRegistrations) }}</span>
                @endif
            </a>
        </div>
    </div>

    @if (session()->has('error'))
        <div class="p-4 bg-red-50 border-l-4 border-red-500 text-red-700 text-sm rounded-r-xl" role="alert">{{ session('error') }}</div>
    @endif

    {{-- Keputusan pendaftaran --}}
    @if ($setupLinkSent === true)
        <section role="status" class="flex gap-3.5 items-start px-[18px] py-4 rounded-2xl bg-emerald-50 border border-emerald-200">
            <span aria-hidden="true" class="flex-none w-10 h-10 rounded-full bg-green-800 text-white flex items-center justify-center">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7" /></svg>
            </span>
            <div class="flex-1 flex flex-col gap-1">
                <p class="text-base font-bold text-emerald-950">Akaun {{ $createdUserName }} berjaya didaftarkan.</p>
                <p class="text-sm text-emerald-800">
                    Pautan Tetapkan Kata Laluan telah dihantar ke <strong>{{ $createdUserEmail }}</strong>. Pautan sah selama 72 jam.
                    Status akaun: <strong>Aktif</strong>{{ collect([$createdUserRole, $createdUserAgency])->filter()->map(fn ($part) => ' · ' . $part)->implode('') }}.
                </p>
                <div class="flex flex-wrap gap-2 mt-2">
                    <button type="button" wire:click="dismissSetupStatus" class="min-h-10 px-3.5 rounded-[10px] bg-green-800 hover:bg-green-900 text-white text-[13px] font-extrabold transition {{ $focus }}">Daftar pengguna lain</button>
                    <a href="{{ $usersUrl($createdUserEmail) }}" class="inline-flex items-center min-h-10 px-3.5 rounded-[10px] border border-emerald-200 bg-white text-emerald-800 text-[13px] font-extrabold hover:bg-emerald-50 {{ $focus }}">Lihat dalam Senarai Pengguna</a>
                </div>
            </div>
        </section>
    @elseif ($setupLinkSent === false)
        <section role="alert" class="flex gap-3.5 items-start px-[18px] py-4 rounded-2xl bg-red-50 border border-red-200">
            <span aria-hidden="true" class="flex-none w-10 h-10 rounded-full bg-red-700 text-white flex items-center justify-center text-lg font-black">!</span>
            <div class="flex-1 flex flex-col gap-1">
                <p class="text-base font-bold text-red-900">Akaun {{ $createdUserName }} berjaya didaftarkan, tetapi e-mel gagal dihantar.</p>
                <p class="text-sm text-red-800">Pautan Tetapkan Kata Laluan tidak dapat dihantar ke <strong>{{ $createdUserEmail }}</strong>. Semak alamat e-mel dan cuba jana semula. Akaun telah wujud; jangan daftar semula.</p>
                <div class="flex flex-wrap gap-2 mt-2">
                    <button type="button" wire:click="resendSetupLink('{{ $createdUserUuid }}')" wire:loading.attr="disabled" wire:target="resendSetupLink"
                        class="min-h-10 px-3.5 rounded-[10px] bg-red-700 hover:bg-red-800 disabled:opacity-60 text-white text-[13px] font-extrabold transition {{ $focus }}">Jana semula pautan</button>
                    <a href="{{ $usersUrl($createdUserEmail) }}" class="inline-flex items-center min-h-10 px-3.5 rounded-[10px] border border-red-200 bg-white text-red-800 text-[13px] font-extrabold hover:bg-red-50 {{ $focus }}">Betulkan e-mel dalam Senarai Pengguna</a>
                    <button type="button" wire:click="dismissSetupStatus" class="min-h-10 px-3.5 rounded-[10px] border border-red-200 bg-white text-red-800 text-[13px] font-extrabold hover:bg-red-50 {{ $focus }}">Tutup</button>
                </div>
            </div>
        </section>
    @endif

    <form wire:submit="save" novalidate class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_360px] gap-5 items-start">
        {{-- Borang --}}
        <div class="flex flex-col gap-[18px]">
            <section aria-labelledby="bahagian-1" class="bg-white border border-slate-200 rounded-2xl">
                <div class="flex items-center gap-2.5 px-[22px] py-4 border-b border-[#edf2ef]">
                    <span class="flex-none w-[26px] h-[26px] rounded-full bg-[#e8f3ec] text-green-900 flex items-center justify-center text-xs font-black">1</span>
                    <h2 id="bahagian-1" class="text-base font-black text-slate-900">Maklumat peribadi</h2>
                </div>
                <div class="px-[22px] py-5 grid grid-cols-1 md:grid-cols-[220px_minmax(0,1fr)] gap-3.5">
                    <label class="{{ $label }}">
                        <span>No. Kad Pengenalan <span class="text-red-700">*</span></span>
                        <input type="text" wire:model.live.debounce.400ms="no_kad_pengenalan" inputmode="numeric" maxlength="12" placeholder="cth. 900101055566" autocomplete="off"
                            aria-describedby="petunjuk-kp" @class([$input, 'font-mono', 'border-red-600' => $live['ic'][0] === 'error' || $errors->has('no_kad_pengenalan'), 'border-[#cfe0d6]' => ! ($live['ic'][0] === 'error' || $errors->has('no_kad_pengenalan'))])>
                        <span id="petunjuk-kp" aria-live="polite" class="text-xs {{ $hintTone[$live['ic'][0]] }}">{{ $live['ic'][1] }}</span>
                        @error('no_kad_pengenalan') @if ($live['ic'][0] !== 'error') <span class="text-red-700 text-xs font-bold">{{ $message }}</span> @endif @enderror
                    </label>
                    <label class="{{ $label }}">
                        <span>Nama penuh <span class="text-red-700">*</span></span>
                        <input type="text" wire:model.live.debounce.400ms="name" placeholder="Seperti dalam kad pengenalan" class="{{ $input }} border-[#cfe0d6]">
                        <span class="text-xs font-medium text-slate-500">Nama ini dipaparkan dalam permohonan dan surat makluman.</span>
                        @error('name') <span class="text-red-700 text-xs font-bold">{{ $message }}</span> @enderror
                    </label>
                </div>
            </section>

            <section aria-labelledby="bahagian-2" class="bg-white border border-slate-200 rounded-2xl">
                <div class="flex items-center gap-2.5 px-[22px] py-4 border-b border-[#edf2ef]">
                    <span class="flex-none w-[26px] h-[26px] rounded-full bg-[#e8f3ec] text-green-900 flex items-center justify-center text-xs font-black">2</span>
                    <h2 id="bahagian-2" class="text-base font-black text-slate-900">Penempatan</h2>
                </div>
                <div class="px-[22px] py-5 flex flex-col gap-[18px]">
                    <label class="{{ $label }}">
                        <span>Jabatan/Agensi <span class="text-red-700">*</span></span>
                        <select wire:model.live="agency_id" class="{{ $input }} border-[#cfe0d6]">
                            <option value="">-- Pilih Jabatan/Agensi --</option>
                            @foreach ($agencies as $agency)
                                <option value="{{ $agency->id }}">{{ $agency->name }}</option>
                            @endforeach
                        </select>
                        <span class="text-xs font-medium text-slate-500">Agensi tidak aktif tidak disenaraikan.</span>
                        @error('agency_id') <span class="text-red-700 text-xs font-bold">{{ $message }}</span> @enderror
                    </label>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        <label class="{{ $label }}">
                            <span>Jawatan <span class="text-red-700">*</span></span>
                            <select wire:model.live="position_id" class="{{ $input }} border-[#cfe0d6]">
                                <option value="">-- Pilih Jawatan --</option>
                                @foreach ($positions as $position)
                                    <option value="{{ $position->id }}">{{ $position->title }}</option>
                                @endforeach
                            </select>
                            @error('position_id') <span class="text-red-700 text-xs font-bold">{{ $message }}</span> @enderror
                        </label>
                        <label class="{{ $label }}">
                            <span>Gred <span class="text-red-700">*</span></span>
                            <select wire:model.live="grade_id" wire:key="gred-{{ $position_id ?: 'tiada' }}" @disabled($grades->isEmpty())
                                class="{{ $input }} border-[#cfe0d6] disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed">
                                <option value="">{{ $position_id === '' ? '-- Pilih Jawatan dahulu --' : '-- Pilih Gred --' }}</option>
                                @foreach ($grades as $grade)
                                    <option value="{{ $grade->id }}">{{ $grade->code }}</option>
                                @endforeach
                            </select>
                            @if ($position_id !== '' && $grades->isEmpty())
                                <span class="text-red-700 text-xs font-bold">Tiada Gred yang sah bagi Jawatan ini.</span>
                            @endif
                            @error('grade_id') <span class="text-red-700 text-xs font-bold">{{ $message }}</span> @enderror
                        </label>
                    </div>
                    <div class="flex gap-2 items-center px-3 py-2.5 rounded-[10px] bg-[#f7faf8] border border-[#e2ece6] text-[13px] text-slate-700">
                        <svg aria-hidden="true" class="flex-none w-[15px] h-[15px] text-green-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9" /><path d="M12 8h.01M11 12h1v4h1" /></svg>
                        <span>Skim perkhidmatan: <strong>{{ $serviceScheme ? $serviceScheme->code . ' — ' . $serviceScheme->name : 'dipaparkan selepas Jawatan dipilih' }}</strong>. Pilihan Gred ikut Jawatan yang dipilih.</span>
                    </div>
                </div>
            </section>

            <section aria-labelledby="bahagian-3" class="bg-white border border-slate-200 rounded-2xl">
                <div class="flex items-center gap-2.5 px-[22px] py-4 border-b border-[#edf2ef]">
                    <span class="flex-none w-[26px] h-[26px] rounded-full bg-[#e8f3ec] text-green-900 flex items-center justify-center text-xs font-black">3</span>
                    <h2 id="bahagian-3" class="text-base font-black text-slate-900">Hubungan</h2>
                </div>
                <div class="px-[22px] py-5 flex flex-col gap-[18px]">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        <label class="{{ $label }}">
                            <span>No. telefon pejabat <span class="text-red-700">*</span></span>
                            <input type="tel" wire:model.live.debounce.400ms="phone_office" inputmode="numeric" maxlength="11" placeholder="cth. 067659999" class="{{ $input }} border-[#cfe0d6]">
                            <span class="text-xs font-medium text-slate-500">Digit sahaja, bermula dengan 0.</span>
                            @error('phone_office') <span class="text-red-700 text-xs font-bold">{{ $message }}</span> @enderror
                        </label>
                        <label class="{{ $label }}">
                            <span>No. telefon bimbit <span class="text-red-700">*</span></span>
                            <input type="tel" wire:model.live.debounce.400ms="phone_mobile" inputmode="numeric" maxlength="11" placeholder="cth. 0123456789" class="{{ $input }} border-[#cfe0d6]">
                            <span class="text-xs font-medium text-slate-500">Digit sahaja, bermula dengan 0.</span>
                            @error('phone_mobile') <span class="text-red-700 text-xs font-bold">{{ $message }}</span> @enderror
                        </label>
                    </div>
                    <label class="{{ $label }}">
                        <span>E-mel rasmi <span class="text-red-700">*</span></span>
                        <input type="email" wire:model.live.debounce.400ms="email" placeholder="nama@ns.gov.my" autocomplete="off" aria-describedby="petunjuk-emel"
                            @class([$input, 'border-red-600' => $live['email'][0] === 'error' || $errors->has('email'), 'border-[#cfe0d6]' => ! ($live['email'][0] === 'error' || $errors->has('email'))])>
                        <span id="petunjuk-emel" aria-live="polite" class="text-xs {{ $hintTone[$live['email'][0]] }}">{{ $live['email'][1] }}</span>
                        @error('email') @if ($live['email'][0] !== 'error') <span class="text-red-700 text-xs font-bold">{{ $message }}</span> @endif @enderror
                    </label>
                </div>
            </section>

            <section aria-labelledby="bahagian-4" class="bg-white border border-slate-200 rounded-2xl">
                <div class="flex items-center gap-2.5 px-[22px] py-4 border-b border-[#edf2ef]">
                    <span class="flex-none w-[26px] h-[26px] rounded-full bg-[#e8f3ec] text-green-900 flex items-center justify-center text-xs font-black">4</span>
                    <h2 id="bahagian-4" class="text-base font-black text-slate-900">Tahap capaian</h2>
                </div>
                <div class="px-[22px] py-5 flex flex-col gap-3.5">
                    <div role="radiogroup" aria-labelledby="bahagian-4" class="grid grid-cols-1 md:grid-cols-3 gap-2.5">
                        @foreach ($roleCards as $value => $card)
                            @php($picked = $role === $value)
                            <label wire:key="peranan-{{ $value }}" @class(['flex flex-col gap-1.5 p-3.5 rounded-[14px] cursor-pointer transition has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-amber-400',
                                $roleTheme[$value]['on'] => $picked, 'border border-slate-200 bg-white hover:border-slate-300' => ! $picked])>
                                <input type="radio" wire:model.live="role" value="{{ $value }}" class="sr-only">
                                <span class="flex items-center gap-2">
                                    <span aria-hidden="true" @class(['flex-none w-[18px] h-[18px] rounded-full border-2 flex items-center justify-center', $roleTheme[$value]['ring'] => $picked, 'border-slate-400' => ! $picked])>
                                        <span @class(['w-2 h-2 rounded-full', $roleTheme[$value]['dot'] => $picked])></span>
                                    </span>
                                    <span class="text-sm font-black text-slate-900">{{ $card['label'] }}</span>
                                </span>
                                <span class="text-xs leading-relaxed text-slate-600">{{ $card['desc'] }}</span>
                            </label>
                        @endforeach
                    </div>
                    @if ($role === 'pentadbir_urus_setia')
                        <div role="note" class="flex gap-2.5 px-3 py-2.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-[13px] leading-snug">
                            <span aria-hidden="true" class="flex-none w-5 h-5 rounded-full bg-amber-600 text-white flex items-center justify-center text-xs font-black">!</span>
                            <span>Urus Setia mempunyai akses penuh kepada semua permohonan dan pengguna. Selepas didaftar, peranan Urus Setia hanya boleh ditukar oleh Superadmin.</span>
                        </div>
                    @endif
                    @error('role') <span class="text-red-700 text-xs font-bold">{{ $message }}</span> @enderror
                </div>
            </section>
        </div>

        {{-- Ringkasan (melekat) --}}
        <aside aria-labelledby="ringkasan" class="lg:sticky lg:top-4 flex flex-col gap-3.5">
            <section class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
                <div class="px-[18px] py-4 bg-[#0c2a1f] text-white flex flex-col gap-2.5">
                    <span id="ringkasan" class="text-xs font-extrabold tracking-wider text-amber-400">AKAUN BAHARU</span>
                    <span class="flex gap-3 items-center">
                        <span aria-hidden="true" @class(['flex-none w-11 h-11 rounded-full flex items-center justify-center text-sm font-black', $roleTheme[$role]['chip'] ?? 'bg-amber-400 text-[#0c2a1f]'])>{{ $initials }}</span>
                        <span class="flex flex-col gap-0.5 min-w-0">
                            <span class="text-[17px] font-black leading-tight">{{ $previewName !== '' ? $previewName : 'Nama pengguna' }}</span>
                            <span class="text-[13px] text-[#a7c4b5] break-all">{{ trim($email) !== '' ? trim($email) : 'e-mel rasmi' }}</span>
                        </span>
                    </span>
                    <span class="flex flex-wrap gap-1.5">
                        <span @class(['px-2.5 py-0.5 rounded-full text-xs font-extrabold', $roleTheme[$role]['chip'] ?? 'bg-white/10 text-[#d1e7dc]'])>{{ $pickedRole['label'] ?? 'Tahap capaian belum dipilih' }}</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-white/10 text-white text-xs font-extrabold" @if ($selectedAgency) title="{{ $selectedAgency->name }}" @endif>{{ $selectedAgency ? ($selectedAgency->code ?: $selectedAgency->name) : 'Agensi belum dipilih' }}</span>
                    </span>
                </div>
                <div class="px-[18px] py-3.5">
                    <h3 class="mb-2.5 text-[13px] font-black text-slate-900">Selepas didaftar</h3>
                    <ol>
                        @foreach ([
                            ['Akaun terus Aktif', 'Tiada kelulusan tambahan diperlukan.'],
                            ['Pautan dihantar ke e-mel', 'Pautan Tetapkan Kata Laluan sah selama 72 jam; boleh dijana semula dari Senarai Pengguna.'],
                            ['Pengguna menetapkan kata laluan', 'Kemudian log masuk dengan e-mel rasmi.'],
                        ] as $i => [$title, $sub])
                            <li class="flex gap-3">
                                <span aria-hidden="true" class="flex flex-col items-center">
                                    <span class="flex-none w-[22px] h-[22px] rounded-full bg-[#e8f3ec] text-green-900 flex items-center justify-center text-[11px] font-black">{{ $i + 1 }}</span>
                                    <span @class(['flex-1 w-0.5 min-h-3', 'bg-[#e2ece6]' => ! $loop->last])></span>
                                </span>
                                <span class="flex flex-col gap-px pb-3">
                                    <span class="text-[13px] font-extrabold text-slate-900">{{ $title }}</span>
                                    <span class="text-xs leading-snug text-slate-500">{{ $sub }}</span>
                                </span>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </section>

            <section class="bg-white border border-slate-200 rounded-2xl px-[18px] py-4 flex flex-col gap-2.5">
                <span class="flex justify-between items-center">
                    <h3 class="text-sm font-black text-slate-900">Semakan medan wajib</h3>
                    <span class="text-[13px] font-extrabold text-green-900 tabular-nums">{{ $done }}/{{ count($checks) }}</span>
                </span>
                <span aria-hidden="true" class="block h-1.5 rounded-full bg-[#e8f3ec] overflow-hidden">
                    <span class="block h-full rounded-full bg-green-800 transition-all" style="width: {{ round($done / count($checks) * 100) }}%"></span>
                </span>
                <ul class="flex flex-col gap-1.5 text-[13px]">
                    @foreach ($checks as $field => $checkLabel)
                        <li @class(['flex items-center gap-2', 'text-green-900' => $ok[$field], 'text-slate-500' => ! $ok[$field]])>
                            <span aria-hidden="true" @class(['flex-none w-4 h-4 rounded-full text-white flex items-center justify-center text-[10px] font-black', 'bg-green-800' => $ok[$field], 'bg-slate-300' => ! $ok[$field]])>{{ $ok[$field] ? '✓' : '' }}</span>
                            {{ $checkLabel }}<span class="sr-only">{{ $ok[$field] ? ' — lengkap' : ' — belum lengkap' }}</span>
                        </li>
                    @endforeach
                </ul>
                <div class="flex flex-col gap-2 mt-1">
                    <button type="submit" @disabled(! $complete) wire:loading.attr="disabled" wire:target="save"
                        class="min-h-[46px] rounded-xl text-[15px] font-black transition bg-green-800 hover:bg-green-900 text-white disabled:bg-slate-200 disabled:text-slate-500 disabled:cursor-not-allowed {{ $focus }}">
                        <span wire:loading.remove wire:target="save">Daftar Pengguna</span>
                        <span wire:loading wire:target="save">Mendaftar...</span>
                    </button>
                    <button type="button" wire:click="clearForm" class="min-h-10 rounded-xl border border-[#cfe0d6] bg-white text-slate-700 text-[13px] font-extrabold hover:bg-slate-50 {{ $focus }}">Kosongkan borang</button>
                </div>
            </section>
        </aside>
    </form>
</div>
