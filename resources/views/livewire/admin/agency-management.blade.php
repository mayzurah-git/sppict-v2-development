{{-- Pengurusan Agensi (reka bentuk diluluskan 14/12/2026). Tema Urus Setia: hijau #0c2a1f dan amber; modal di tengah. --}}
@php
    $focus = 'focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400';
    $tabs = ['' => 'Semua', 'active' => 'Aktif', 'inactive' => 'Tidak aktif'];
    $menuItem = 'px-3 py-2.5 rounded-lg text-left ' . $focus;
    $input = 'rounded-xl border-[#cfe0d6] text-sm focus:border-green-700 focus:ring-green-700/20';
    $usageText = function (int $users, int $applications): string {
        return collect([$users ? "{$users} pengguna" : null, $applications ? "{$applications} permohonan" : null])->filter()->implode(' dan ');
    };
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3.5">
        <div>
            <nav aria-label="Laluan" class="text-[13px] font-semibold text-slate-500">
                <a href="{{ route('dashboard') }}" class="text-green-900 hover:text-green-950">Papan Pemuka</a> <span aria-hidden="true">/</span> Tetapan <span aria-hidden="true">/</span> Pengurusan Agensi
            </nav>
            <h1 class="mt-1.5 text-[26px] font-black tracking-tight text-slate-900">Pengurusan Agensi</h1>
            <p class="mt-1 text-sm text-slate-600">Jabatan dan agensi yang boleh dipilih dalam profil pengguna dan permohonan projek.</p>
        </div>
        <button type="button" wire:click="openModal" class="inline-flex items-center gap-2 min-h-11 px-[18px] rounded-xl bg-green-800 hover:bg-green-900 text-white text-sm font-extrabold transition {{ $focus }}">
            <svg aria-hidden="true" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 5v14M5 12h14" /></svg>Tambah Agensi
        </button>
    </div>

    @foreach (['message' => 'bg-emerald-50 border-emerald-200 text-emerald-800', 'error' => 'bg-red-50 border-red-200 text-red-800'] as $key => $class)
        @if (session()->has($key))
            <div role="{{ $key === 'message' ? 'status' : 'alert' }}" class="px-4 py-3 rounded-xl border text-sm font-semibold {{ $class }}">{{ session($key) }}</div>
        @endif
    @endforeach

    <section aria-label="Senarai agensi" class="bg-white rounded-2xl border border-slate-200">
        <div class="flex flex-wrap items-center justify-between gap-3 px-3.5 border-b border-[#edf2ef]">
            <div role="tablist" aria-label="Status agensi" class="flex gap-1 overflow-x-auto">
                @foreach ($tabs as $value => $label)
                    <button type="button" role="tab" aria-selected="{{ $statusFilter === $value ? 'true' : 'false' }}" wire:click="setStatusFilter('{{ $value }}')"
                        @class(['inline-flex items-center gap-2 min-h-12 px-3 border-b-[3px] text-sm font-extrabold whitespace-nowrap transition', $focus, 'border-green-800 text-[#0c2a1f]' => $statusFilter === $value, 'border-transparent text-slate-500 hover:text-slate-800' => $statusFilter !== $value])>
                        {{ $label }}
                        <span @class(['px-2 rounded-full text-xs tabular-nums', 'bg-green-800 text-white' => $statusFilter === $value, 'bg-[#e8f3ec] text-green-900' => $statusFilter !== $value])>{{ number_format($counts[$value]) }}</span>
                    </button>
                @endforeach
            </div>
            <div class="flex flex-wrap gap-2 my-1.5">
                <label>
                    <span class="sr-only">Tapis kategori agensi</span>
                    <select wire:model.live="categoryFilter" class="h-10 pr-9 font-semibold {{ $input }}">
                        <option value="">Semua kategori</option>
                        @foreach ($categoryFilterOptions as $option)
                            <option value="{{ $option->code }}">{{ $option->name }}{{ $option->is_active ? '' : ' (Tidak Aktif)' }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="relative w-full sm:w-[300px]">
                    <span class="sr-only">Cari agensi</span>
                    <svg aria-hidden="true" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></svg>
                    <input type="search" wire:model.live.debounce.300ms="search" placeholder="Kod atau nama agensi" class="w-full h-10 pl-9 {{ $input }}">
                </label>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1000px] text-sm">
                <thead class="bg-[#f7faf8] text-xs text-slate-600 text-left">
                    <tr>
                        <th scope="col" class="px-[18px] py-2.5 font-extrabold w-[120px]">Kod</th>
                        <th scope="col" class="px-[18px] py-2.5 font-extrabold">Nama agensi</th>
                        <th scope="col" class="px-[18px] py-2.5 font-extrabold">Kategori</th>
                        <th scope="col" class="px-[18px] py-2.5 font-extrabold text-right">Pengguna</th>
                        <th scope="col" class="px-[18px] py-2.5 font-extrabold text-right">Permohonan</th>
                        <th scope="col" class="px-[18px] py-2.5 font-extrabold">Status</th>
                        <th scope="col" class="px-[18px] py-2.5 font-extrabold text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($agencies as $agency)
                        @php
                            $usage = $usageText($agency->users_count, $agency->applications_count);
                            $referenced = $agency->all_users_count + $agency->all_applications_count + $agency->all_projects_count > 0;
                        @endphp
                        <tr wire:key="agency-{{ $agency->uuid }}" class="border-t border-[#f0f4f2]">
                            <td class="px-[18px] py-3 whitespace-nowrap">
                                <span @class(['inline-block px-2.5 py-0.5 rounded-lg font-mono text-xs font-bold', 'bg-[#e8f3ec] text-green-900' => $agency->is_active, 'bg-slate-100 text-slate-500' => ! $agency->is_active])>{{ $agency->code }}</span>
                            </td>
                            <td @class(['px-[18px] py-3 font-extrabold', 'text-slate-900' => $agency->is_active, 'text-slate-500' => ! $agency->is_active])>{{ $agency->name }}</td>
                            <td class="px-[18px] py-3 text-slate-700">{{ $agency->agencyCategory?->name ?? ($agency->category ?: 'Tidak dinyatakan') }}</td>
                            <td @class(['px-[18px] py-3 text-right font-bold tabular-nums', 'text-slate-900' => $agency->users_count, 'text-slate-400' => ! $agency->users_count])>{{ number_format($agency->users_count) }}</td>
                            <td @class(['px-[18px] py-3 text-right font-bold tabular-nums', 'text-slate-900' => $agency->applications_count, 'text-slate-400' => ! $agency->applications_count])>{{ number_format($agency->applications_count) }}</td>
                            <td class="px-[18px] py-3">
                                <span @class(['inline-block px-2.5 py-0.5 rounded-full text-xs font-extrabold', 'bg-green-100 text-green-800' => $agency->is_active, 'bg-slate-200 text-slate-700' => ! $agency->is_active])>{{ $agency->is_active ? 'Aktif' : 'Tidak aktif' }}</span>
                            </td>
                            <td class="px-[18px] py-3 text-right whitespace-nowrap">
                                <span class="relative inline-flex gap-1.5" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
                                    <button type="button" wire:click="openModal({{ $agency->id }})" class="min-h-9 px-3 rounded-[10px] border border-[#bbd7c6] bg-white text-[13px] font-extrabold text-green-900 hover:bg-[#e8f3ec] {{ $focus }}">Kemaskini</button>
                                    <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-label="Tindakan lain bagi {{ $agency->code }}"
                                        class="w-9 h-9 rounded-[10px] border border-[#bbd7c6] bg-white text-green-900 hover:bg-[#e8f3ec] inline-flex items-center justify-center {{ $focus }}" x-bind:class="open && 'bg-[#e8f3ec]'">
                                        <svg aria-hidden="true" class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><circle cx="5" cy="12" r="2" /><circle cx="12" cy="12" r="2" /><circle cx="19" cy="12" r="2" /></svg>
                                    </button>
                                    <span x-cloak x-show="open" x-transition.opacity class="absolute z-20 top-11 right-0 w-[300px] p-1.5 bg-white border border-slate-200 rounded-xl shadow-lg flex flex-col text-left whitespace-normal" style="display: none">
                                        @if ($agency->is_active)
                                            <button type="button" x-on:click="open = false" wire:click="setStatus('{{ $agency->uuid }}', false)" class="{{ $menuItem }} hover:bg-red-50">
                                                <span class="block text-sm font-bold text-red-700">Nyahaktif agensi</span>
                                                <span class="block text-xs text-slate-500">{{ 'Tidak lagi boleh dipilih dalam profil pengguna dan permohonan baharu' . ($usage ? "; {$usage} sedia ada kekal" : '') }}</span>
                                            </button>
                                        @else
                                            <button type="button" x-on:click="open = false" wire:click="setStatus('{{ $agency->uuid }}', true)" class="{{ $menuItem }} hover:bg-emerald-50">
                                                <span class="block text-sm font-bold text-emerald-700">Aktifkan agensi</span>
                                                <span class="block text-xs text-slate-500">Boleh dipilih semula dalam profil dan permohonan</span>
                                            </button>
                                        @endif
                                        <button type="button" x-on:click="open = false" wire:click="confirmDelete('{{ $agency->uuid }}')" @disabled($referenced) class="{{ $menuItem }} enabled:hover:bg-red-50 disabled:cursor-not-allowed">
                                            <span @class(['block text-sm font-bold', 'text-slate-400' => $referenced, 'text-red-700' => ! $referenced])>Padam agensi</span>
                                            <span class="block text-xs text-slate-500">{{ $referenced ? ($usage ? "Masih dirujuk oleh {$usage}; nyahaktif sahaja" : 'Masih dirujuk oleh rekod yang dipadam; nyahaktif sahaja') : 'Tiada pengguna atau permohonan merujuk agensi ini' }}</span>
                                        </button>
                                    </span>
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-[18px] py-12 text-center text-slate-500">Tiada agensi sepadan dengan carian atau penapis.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($agencies->total() > 0)
            <div class="px-[18px] py-3 flex flex-wrap items-center justify-between gap-2.5 border-t border-[#edf2ef] text-[13px] text-slate-600">
                <span>Memaparkan <strong class="text-slate-900">{{ $agencies->firstItem() }}–{{ $agencies->lastItem() }}</strong> daripada <strong class="text-slate-900">{{ number_format($agencies->total()) }}</strong> agensi</span>
                @if ($agencies->hasPages())
                    <span class="flex gap-1.5">
                        <button type="button" wire:click="previousPage" @disabled($agencies->onFirstPage()) class="min-h-9 px-3 rounded-[10px] border border-[#bbd7c6] bg-white font-extrabold text-green-900 hover:bg-[#e8f3ec] disabled:bg-slate-50 disabled:text-slate-400 disabled:border-slate-200 disabled:cursor-not-allowed {{ $focus }}">‹ Sebelum</button>
                        <button type="button" wire:click="nextPage" @disabled(! $agencies->hasMorePages()) class="min-h-9 px-3 rounded-[10px] border border-[#bbd7c6] bg-white font-extrabold text-green-900 hover:bg-[#e8f3ec] disabled:bg-slate-50 disabled:text-slate-400 disabled:border-slate-200 disabled:cursor-not-allowed {{ $focus }}">Seterusnya ›</button>
                    </span>
                @endif
            </div>
        @endif
    </section>

    {{-- Modal Tambah / Kemaskini (di tengah) --}}
    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm" x-data x-on:keydown.escape.window="$wire.closeModal()">
            <div role="dialog" aria-modal="true" aria-labelledby="tajuk-agensi" class="bg-white rounded-2xl shadow-xl w-full max-w-[560px] max-h-[90vh] flex flex-col overflow-hidden">
                <div class="px-6 py-5 flex items-start justify-between gap-3 border-b border-[#edf2ef]">
                    <h2 id="tajuk-agensi" class="text-xl font-black text-slate-900">{{ $agencyId ? 'Kemaskini Agensi' : 'Tambah Agensi' }}</h2>
                    <button type="button" wire:click="closeModal" aria-label="Tutup" class="w-10 h-10 shrink-0 rounded-[10px] bg-slate-100 hover:bg-slate-200 text-slate-700 text-xl leading-none {{ $focus }}">×</button>
                </div>

                <div class="flex-1 overflow-y-auto px-6 py-5 space-y-[18px]">
                    <div>
                        <label for="agency-name" class="block text-[13px] font-bold text-slate-700">Nama agensi <span class="text-red-600" aria-hidden="true">*</span></label>
                        <input id="agency-name" type="text" wire:model="name" placeholder="cth. Jabatan Kerja Raya Negeri Sembilan" required class="mt-1.5 block w-full h-11 {{ $input }}">
                        @error('name') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <div class="grid grid-cols-1 sm:grid-cols-[170px_minmax(0,1fr)] gap-3">
                            <div>
                                <label for="agency-code" class="block text-[13px] font-bold text-slate-700">Kod agensi <span class="text-red-600" aria-hidden="true">*</span></label>
                                <input id="agency-code" type="text" wire:model="code" placeholder="cth. JKRNS" required class="mt-1.5 block w-full h-11 font-mono uppercase {{ $input }}">
                                @error('code') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="agency-category" class="block text-[13px] font-bold text-slate-700">Kategori agensi <span class="text-red-600" aria-hidden="true">*</span></label>
                                <select id="agency-category" wire:model="category" required class="mt-1.5 block w-full h-11 {{ $input }}">
                                    <option value="" disabled>Pilih kategori agensi</option>
                                    @foreach ($categoryOptions as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('category') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
                            </div>
                        </div>
                        <p class="mt-1.5 text-xs text-slate-500">Kod ditukar ke huruf besar secara automatik dan mesti unik. Senarai kategori ditetapkan oleh Superadmin.</p>
                    </div>

                    <label class="flex items-center justify-between gap-3 px-3.5 py-3 rounded-xl bg-[#f7faf8] border border-[#e2ece6] cursor-pointer">
                        <span>
                            <span class="block text-sm font-extrabold text-slate-900">Aktif</span>
                            <span class="block text-xs text-slate-500">Boleh dipilih dalam profil pengguna dan permohonan projek</span>
                        </span>
                        <span class="relative shrink-0">
                            <input type="checkbox" role="switch" wire:model.live="is_active" class="peer sr-only">
                            <span aria-hidden="true" class="block w-12 h-7 rounded-full bg-slate-300 transition peer-checked:bg-green-800 peer-focus-visible:ring-2 peer-focus-visible:ring-amber-400"></span>
                            <span aria-hidden="true" class="absolute top-[3px] left-[3px] w-[22px] h-[22px] rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
                        </span>
                    </label>

                    @if ($deactivating)
                        @php
                            $existing = collect([$deactivating->users_count ? $deactivating->users_count . ' pengguna' : null, $deactivating->applications_count ? $deactivating->applications_count . ' permohonan' : null])->filter()->implode(', ');
                        @endphp
                        <div role="note" class="flex gap-2.5 px-3.5 py-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-[13px] leading-relaxed">
                            <svg aria-hidden="true" class="w-[18px] h-[18px] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 2 21h20L12 3Z" /><path d="M12 10v4M12 17h.01" /></svg>
                            <span>{{ $deactivating->code . ' tidak lagi boleh dipilih dalam profil pengguna dan permohonan baharu.' . ($existing ? " Rekod sedia ada ({$existing}) kekal di bawah agensi ini." : '') }}</span>
                        </div>
                    @endif
                </div>

                <div class="px-6 py-4 flex justify-end gap-2.5 border-t border-[#edf2ef] bg-[#f9fbfa]">
                    <button type="button" wire:click="closeModal" class="min-h-11 px-[18px] rounded-xl border border-[#cfe0d6] bg-white text-sm font-extrabold text-slate-700 hover:bg-slate-50 {{ $focus }}">Batal</button>
                    <button type="button" wire:click="saveAgency" wire:loading.attr="disabled" wire:target="saveAgency" class="min-h-11 px-[22px] rounded-xl bg-green-800 hover:bg-green-900 disabled:opacity-60 text-white text-sm font-extrabold {{ $focus }}">Simpan</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Dialog padam --}}
    @if ($deleting)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm" wire:key="delete-{{ $deleting->uuid }}" x-data x-on:keydown.escape.window="$wire.cancelDelete()">
            <div role="dialog" aria-modal="true" aria-labelledby="tajuk-padam-agensi" class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
                <div class="px-[22px] py-5 flex items-start gap-3">
                    <span aria-hidden="true" class="w-10 h-10 shrink-0 rounded-full bg-red-100 text-red-700 flex items-center justify-center">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4h6v3" /></svg>
                    </span>
                    <div>
                        <h2 id="tajuk-padam-agensi" class="text-lg font-black text-slate-900">Padam agensi?</h2>
                        <p class="mt-1 text-sm leading-relaxed text-slate-600"><span class="font-bold text-slate-900">{{ $deleting->code }} · {{ $deleting->name }}</span> akan dipadam dan tidak lagi dipaparkan dalam senarai pilihan agensi.</p>
                    </div>
                </div>
                <div class="px-[22px] py-3.5 flex justify-end gap-2.5 bg-[#f9fbfa] border-t border-[#edf2ef]">
                    <button type="button" wire:click="cancelDelete" class="min-h-11 px-[18px] rounded-xl border border-[#cfe0d6] bg-white text-sm font-extrabold text-slate-700 hover:bg-slate-50 {{ $focus }}">Batal</button>
                    <button type="button" wire:click="deleteAgency('{{ $deleting->uuid }}')" wire:loading.attr="disabled" class="min-h-11 px-[18px] rounded-xl bg-red-700 hover:bg-red-800 disabled:opacity-60 text-white text-sm font-extrabold focus:outline-none focus-visible:ring-2 focus-visible:ring-red-400">Padam</button>
                </div>
            </div>
        </div>
    @endif
</div>
