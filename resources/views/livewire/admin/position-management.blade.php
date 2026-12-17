{{-- Jawatan (reka bentuk diluluskan 24/11/2026). Tema Superadmin: indigo; modal kekal di tengah. --}}
@php
    $focus = 'focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-300';
    $tabs = ['' => 'Semua', 'active' => 'Aktif', 'inactive' => 'Tidak aktif'];
    $menuItem = 'px-3 py-2.5 rounded-lg text-left ' . $focus;
@endphp

<div class="min-h-screen bg-indigo-50/50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-3.5">
            <div>
                <nav aria-label="Laluan" class="text-[13px] font-semibold text-slate-500">
                    <a href="{{ route('dashboard') }}" class="text-indigo-800 hover:text-indigo-950">Papan Pemuka</a> <span aria-hidden="true">/</span> Data Induk <span aria-hidden="true">/</span> Jawatan
                </nav>
                <h1 class="mt-1.5 text-[26px] font-black tracking-tight text-slate-900">Jawatan</h1>
                <p class="mt-1 text-sm text-slate-600">Jawatan rasmi beserta Skim Perkhidmatan dan Gred yang sah. Digunakan semasa pendaftaran pengguna.</p>
            </div>
            <button type="button" wire:click="openModal" class="inline-flex items-center gap-2 min-h-11 px-[18px] rounded-xl bg-indigo-900 hover:bg-indigo-950 text-white text-sm font-extrabold transition {{ $focus }}">
                <svg aria-hidden="true" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 5v14M5 12h14" /></svg>Tambah Jawatan
            </button>
        </div>

        @foreach (['message' => 'bg-emerald-50 border-emerald-200 text-emerald-800', 'error' => 'bg-red-50 border-red-200 text-red-800'] as $key => $class)
            @if (session()->has($key))
                <div role="{{ $key === 'message' ? 'status' : 'alert' }}" class="px-4 py-3 rounded-xl border text-sm font-semibold {{ $class }}">{{ session($key) }}</div>
            @endif
        @endforeach

        <section aria-label="Senarai jawatan" class="bg-white rounded-2xl border border-indigo-100">
            <div role="tablist" aria-label="Status jawatan" class="flex gap-1 px-3.5 border-b border-indigo-50 overflow-x-auto">
                @foreach ($tabs as $value => $label)
                    <button type="button" role="tab" aria-selected="{{ $statusFilter === $value ? 'true' : 'false' }}" wire:click="setStatusFilter('{{ $value }}')"
                        @class(['inline-flex items-center gap-2 min-h-12 px-3 border-b-[3px] text-sm font-extrabold whitespace-nowrap transition', $focus, 'border-indigo-900 text-indigo-950' => $statusFilter === $value, 'border-transparent text-slate-500 hover:text-slate-800' => $statusFilter !== $value])>
                        {{ $label }}
                        <span @class(['px-2 rounded-full text-xs tabular-nums', 'bg-indigo-900 text-white' => $statusFilter === $value, 'bg-indigo-50 text-indigo-800' => $statusFilter !== $value])>{{ number_format($counts[$value]) }}</span>
                    </button>
                @endforeach
            </div>

            <div class="px-[18px] py-3.5 flex flex-wrap items-center gap-3 border-b border-indigo-50">
                <label class="relative flex-[1_1_320px]">
                    <span class="sr-only">Cari jawatan</span>
                    <svg aria-hidden="true" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></svg>
                    <input type="search" wire:model.live.debounce.300ms="search" placeholder="Nama jawatan, skim atau gred" class="w-full h-11 pl-9 rounded-xl border-indigo-200 text-sm focus:border-indigo-700 focus:ring-indigo-700/20">
                </label>
                <label class="flex-[0_1_300px] flex items-center gap-2.5 text-[13px] font-extrabold text-slate-600">Skim
                    <select wire:model.live="schemeFilter" class="flex-1 min-w-0 h-11 rounded-xl border-indigo-200 text-sm font-semibold text-slate-900 focus:border-indigo-700 focus:ring-indigo-700/20">
                        <option value="">Semua skim</option>
                        @foreach ($schemeOptions as $scheme)
                            <option value="{{ $scheme->id }}">{{ $scheme->code }} — {{ $scheme->name }}</option>
                        @endforeach
                    </select>
                </label>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[980px] text-sm">
                    <thead class="bg-indigo-50/40 text-xs text-slate-600 text-left">
                        <tr>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold">Jawatan</th>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold">Skim Perkhidmatan</th>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold">Gred yang sah</th>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold text-right">Pengguna</th>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold">Status</th>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold text-right">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($positions as $position)
                            @php
                                $isLegacy = $position->id === 1;
                                $inUse = $position->users_count > 0;
                            @endphp
                            <tr wire:key="position-{{ $position->uuid }}" @class(['border-t border-indigo-50/80', 'bg-slate-50' => $isLegacy])>
                                <td class="px-[18px] py-3 max-w-xs leading-snug">
                                    <span @class(['font-extrabold', 'text-slate-500' => $isLegacy, 'text-slate-900' => ! $isLegacy])>{{ $position->title }}</span>
                                    @if ($isLegacy)<span class="ms-1.5 px-2 py-px rounded-full bg-slate-200 text-slate-600 text-[11px] font-extrabold align-[2px]">Legacy</span>@endif
                                    @if (filled($position->description))<span class="block text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($position->description, 90) }}</span>@endif
                                </td>
                                <td class="px-[18px] py-3">
                                    @if ($position->serviceScheme)
                                        <span class="inline-flex items-center gap-2">
                                            <span class="min-w-7 px-2 py-0.5 rounded-lg bg-indigo-50 text-indigo-900 text-xs font-black text-center">{{ $position->serviceScheme->code }}</span>
                                            <span class="text-slate-700">{{ $position->serviceScheme->name }}</span>
                                        </span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="px-[18px] py-3">
                                    <span class="flex flex-wrap gap-1">
                                        @forelse ($position->grades as $grade)
                                            <span @class(['px-2 py-0.5 rounded-full text-xs font-bold', 'bg-slate-100 text-slate-700' => $grade->is_active, 'bg-white text-slate-400 line-through' => ! $grade->is_active])
                                                @unless ($grade->is_active) title="Gred tidak aktif" @endunless>{{ $grade->code ?? $grade->name }}</span>
                                        @empty
                                            <span class="text-slate-400">—</span>
                                        @endforelse
                                    </span>
                                </td>
                                <td class="px-[18px] py-3 text-right font-extrabold tabular-nums">{{ number_format($position->users_count) }}</td>
                                <td class="px-[18px] py-3">
                                    <span @class(['inline-block px-2.5 py-0.5 rounded-full text-xs font-extrabold', 'bg-green-100 text-green-800' => $position->is_active, 'bg-slate-200 text-slate-700' => ! $position->is_active])>{{ $position->is_active ? 'Aktif' : 'Tidak Aktif' }}</span>
                                </td>
                                <td class="px-[18px] py-3 text-right whitespace-nowrap">
                                    @if ($isLegacy)
                                        <span class="text-xs font-bold text-slate-500">Baca sahaja</span>
                                    @else
                                        <span class="relative inline-flex gap-1.5" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
                                            <button type="button" wire:click="openModal('{{ $position->uuid }}')" class="min-h-9 px-3 rounded-[10px] border border-indigo-200 bg-white text-[13px] font-extrabold text-indigo-800 hover:bg-indigo-50 {{ $focus }}">Kemaskini</button>
                                            <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-label="Tindakan lain bagi {{ $position->title }}"
                                                class="w-9 h-9 rounded-[10px] border border-indigo-200 bg-white text-indigo-800 hover:bg-indigo-50 inline-flex items-center justify-center {{ $focus }}" x-bind:class="open && 'bg-indigo-50'">
                                                <svg aria-hidden="true" class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><circle cx="5" cy="12" r="2" /><circle cx="12" cy="12" r="2" /><circle cx="19" cy="12" r="2" /></svg>
                                            </button>
                                            <span x-cloak x-show="open" x-transition.opacity class="absolute z-20 top-11 right-0 w-64 p-1.5 bg-white border border-indigo-100 rounded-xl shadow-lg flex flex-col text-left whitespace-normal" style="display: none">
                                                @if ($position->is_active)
                                                    <button type="button" x-on:click="open = false" wire:click="setStatus('{{ $position->uuid }}', false)" class="{{ $menuItem }} hover:bg-red-50">
                                                        <span class="block text-sm font-bold text-red-700">Nyahaktif jawatan</span>
                                                        <span class="block text-xs text-slate-500">Tidak lagi boleh dipilih untuk pengguna</span>
                                                    </button>
                                                @else
                                                    <button type="button" x-on:click="open = false" wire:click="setStatus('{{ $position->uuid }}', true)" class="{{ $menuItem }} hover:bg-emerald-50">
                                                        <span class="block text-sm font-bold text-emerald-700">Aktifkan jawatan</span>
                                                        <span class="block text-xs text-slate-500">Perlu Skim dan sekurang-kurangnya satu Gred aktif</span>
                                                    </button>
                                                @endif
                                                <button type="button" x-on:click="open = false" wire:click="confirmDelete('{{ $position->uuid }}')" @disabled($inUse) class="{{ $menuItem }} enabled:hover:bg-red-50 disabled:cursor-not-allowed">
                                                    <span @class(['block text-sm font-bold', 'text-slate-400' => $inUse, 'text-red-700' => ! $inUse])>Padam jawatan</span>
                                                    <span class="block text-xs text-slate-500">{{ $inUse ? "Digunakan oleh {$position->users_count} pengguna; nyahaktif sahaja" : 'Soft delete; tiada pengguna terlibat' }}</span>
                                                </button>
                                            </span>
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-[18px] py-12 text-center text-slate-500">Tiada jawatan sepadan dengan penapis.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($positions->total() > 0)
                <div class="px-[18px] py-3 flex flex-wrap items-center justify-between gap-2.5 border-t border-indigo-50 text-[13px] text-slate-600">
                    <span>Memaparkan <strong class="text-slate-900">{{ $positions->firstItem() }}–{{ $positions->lastItem() }}</strong> daripada <strong class="text-slate-900">{{ number_format($positions->total()) }}</strong> jawatan</span>
                    @if ($positions->hasPages())
                        <span class="flex gap-1.5">
                            <button type="button" wire:click="previousPage" @disabled($positions->onFirstPage()) class="min-h-9 px-3 rounded-[10px] border border-indigo-200 bg-white font-extrabold text-indigo-800 hover:bg-indigo-50 disabled:bg-indigo-50/40 disabled:text-slate-400 disabled:border-indigo-100 disabled:cursor-not-allowed {{ $focus }}">← Sebelum</button>
                            <button type="button" wire:click="nextPage" @disabled(! $positions->hasMorePages()) class="min-h-9 px-3 rounded-[10px] border border-indigo-200 bg-white font-extrabold text-indigo-800 hover:bg-indigo-50 disabled:bg-indigo-50/40 disabled:text-slate-400 disabled:border-indigo-100 disabled:cursor-not-allowed {{ $focus }}">Seterusnya →</button>
                        </span>
                    @endif
                </div>
            @endif
        </section>
    </div>

    {{-- Modal Tambah / Kemaskini (di tengah) --}}
    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm" x-data x-on:keydown.escape.window="$wire.closeModal()">
            <div role="dialog" aria-modal="true" aria-labelledby="tajuk-jawatan" class="bg-white rounded-2xl shadow-xl w-full max-w-[640px] max-h-[90vh] flex flex-col overflow-hidden">
                <div class="px-6 py-5 flex items-start justify-between gap-3 border-b border-indigo-50">
                    <div>
                        <h2 id="tajuk-jawatan" class="text-xl font-black text-slate-900">{{ $positionUuid ? 'Kemaskini Jawatan' : 'Tambah Jawatan' }}</h2>
                        <p class="mt-1 text-[13px] text-slate-500">Jawatan aktif dengan Skim dan Gred aktif sahaja yang boleh dipilih semasa pendaftaran pengguna.</p>
                    </div>
                    <button type="button" wire:click="closeModal" aria-label="Tutup" class="w-10 h-10 shrink-0 rounded-[10px] bg-slate-100 hover:bg-slate-200 text-slate-700 text-xl leading-none {{ $focus }}">×</button>
                </div>

                <div class="flex-1 overflow-y-auto px-6 py-5 space-y-5">
                    <div>
                        <x-form.input label="Nama Jawatan" wire:model="title" placeholder="cth. Pegawai Teknologi Maklumat" required />
                        @error('title') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <x-form.select label="Skim Perkhidmatan" wire:model="service_scheme_id" required>
                            <option value="">-- Pilih Skim Perkhidmatan --</option>
                            @foreach ($serviceSchemes as $scheme)
                                <option value="{{ $scheme->id }}">{{ $scheme->code }} — {{ $scheme->name }}{{ $scheme->is_active ? '' : ' (Tidak Aktif)' }}</option>
                            @endforeach
                        </x-form.select>
                        @error('service_scheme_id') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
                    </div>

                    <fieldset>
                        <legend class="w-full flex items-baseline justify-between gap-2.5 pb-2 text-[13px] font-bold text-slate-700">
                            <span>Gred yang sah <span class="text-red-600" aria-hidden="true">*</span></span>
                            <span class="text-xs font-bold text-indigo-800">{{ count($grade_ids) }} dipilih</span>
                        </legend>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($grades as $grade)
                                @php
                                    $gradeActive = $grade->is_active && ! $grade->trashed();
                                @endphp
                                <label wire:key="grade-option-{{ $grade->id }}" class="relative">
                                    <input type="checkbox" wire:model.live="grade_ids" value="{{ $grade->id }}" class="peer sr-only">
                                    <span @class([
                                        'inline-flex items-center justify-center gap-1.5 min-w-14 min-h-10 px-3 rounded-[10px] border text-[13px] font-extrabold cursor-pointer transition',
                                        'peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-300',
                                        'peer-checked:border-2 peer-checked:border-indigo-900 peer-checked:bg-indigo-50 peer-checked:text-indigo-950',
                                        'border-indigo-200 bg-white text-slate-700 hover:border-indigo-300' => $gradeActive,
                                        'border-slate-200 bg-slate-50 text-slate-400 line-through peer-checked:no-underline' => ! $gradeActive,
                                    ])>
                                        @if (in_array((string) $grade->id, array_map('strval', $grade_ids), true))
                                            <svg aria-hidden="true" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5 9-10" /></svg>
                                        @endif
                                        {{ $grade->code ?? $grade->name }}{{ $gradeActive ? '' : ' (tidak aktif)' }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <p class="mt-2 text-xs text-slate-500">Gred tidak aktif dipaparkan hanya jika masih dipautkan, supaya boleh dinyahpilih.</p>
                        @error('grade_ids') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
                        @error('grade_ids.*') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
                    </fieldset>

                    <div>
                        <label for="position-description" class="block text-[13px] font-bold text-slate-700">Penerangan</label>
                        <textarea id="position-description" wire:model="description" rows="3" class="mt-1.5 block w-full rounded-xl border-indigo-200 text-sm focus:border-indigo-700 focus:ring-indigo-700/20"></textarea>
                        @error('description') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
                    </div>

                    <label class="flex items-center justify-between gap-3 px-3.5 py-3 rounded-xl bg-indigo-50/40 border border-indigo-100 cursor-pointer">
                        <span>
                            <span class="block text-sm font-extrabold text-slate-900">Aktif</span>
                            <span class="block text-xs text-slate-500">Boleh dipilih semasa pendaftaran dan kemas kini pengguna</span>
                        </span>
                        <span class="relative shrink-0">
                            <input type="checkbox" role="switch" wire:model="is_active" class="peer sr-only">
                            <span aria-hidden="true" class="block w-12 h-7 rounded-full bg-slate-300 transition peer-checked:bg-indigo-900 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-300"></span>
                            <span aria-hidden="true" class="absolute top-[3px] left-[3px] w-[22px] h-[22px] rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
                        </span>
                    </label>
                    @error('is_active') <span class="text-red-600 text-xs block">{{ $message }}</span> @enderror
                </div>

                <div class="px-6 py-4 flex justify-end gap-2.5 border-t border-indigo-50 bg-indigo-50/30">
                    <button type="button" wire:click="closeModal" class="min-h-11 px-[18px] rounded-xl border border-indigo-200 bg-white text-sm font-extrabold text-slate-700 hover:bg-slate-50 {{ $focus }}">Batal</button>
                    <button type="button" wire:click="save" wire:loading.attr="disabled" wire:target="save" class="min-h-11 px-[22px] rounded-xl bg-indigo-900 hover:bg-indigo-950 disabled:opacity-60 text-white text-sm font-extrabold {{ $focus }}">Simpan</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Dialog padam --}}
    @if ($deleting)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm" wire:key="delete-{{ $deleting->uuid }}" x-data x-on:keydown.escape.window="$wire.cancelDelete()">
            <div role="dialog" aria-modal="true" aria-labelledby="tajuk-padam" class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
                <div class="px-[22px] py-5 flex items-start gap-3">
                    <span aria-hidden="true" class="w-10 h-10 shrink-0 rounded-full bg-red-100 text-red-700 flex items-center justify-center">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4h6v3" /></svg>
                    </span>
                    <div>
                        <h2 id="tajuk-padam" class="text-lg font-black text-slate-900">Padam jawatan?</h2>
                        <p class="mt-1 text-sm leading-relaxed text-slate-600"><span class="font-bold text-slate-900">{{ $deleting->title }}</span> akan dipadam (soft delete) dan tidak lagi dipaparkan dalam senarai pilihan.</p>
                    </div>
                </div>
                <div class="px-[22px] py-3.5 flex justify-end gap-2.5 bg-indigo-50/30 border-t border-indigo-50">
                    <button type="button" wire:click="cancelDelete" class="min-h-11 px-[18px] rounded-xl border border-indigo-200 bg-white text-sm font-extrabold text-slate-700 hover:bg-slate-50 {{ $focus }}">Batal</button>
                    <button type="button" wire:click="delete('{{ $deleting->uuid }}')" wire:loading.attr="disabled" class="min-h-11 px-[18px] rounded-xl bg-red-700 hover:bg-red-800 disabled:opacity-60 text-white text-sm font-extrabold focus:outline-none focus-visible:ring-2 focus-visible:ring-red-400">Padam</button>
                </div>
            </div>
        </div>
    @endif
</div>
