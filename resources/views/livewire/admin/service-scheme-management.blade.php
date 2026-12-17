{{-- Skim Perkhidmatan (reka bentuk diluluskan 24/11/2026). Tema Superadmin: indigo; modal di tengah. --}}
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
                    <a href="{{ route('dashboard') }}" class="text-indigo-800 hover:text-indigo-950">Papan Pemuka</a> <span aria-hidden="true">/</span> Data Induk <span aria-hidden="true">/</span> Skim Perkhidmatan
                </nav>
                <h1 class="mt-1.5 text-[26px] font-black tracking-tight text-slate-900">Skim Perkhidmatan</h1>
                <p class="mt-1 text-sm text-slate-600">Skim perkhidmatan rasmi. Setiap Jawatan dipautkan kepada satu skim.</p>
            </div>
            <button type="button" wire:click="openModal" class="inline-flex items-center gap-2 min-h-11 px-[18px] rounded-xl bg-indigo-900 hover:bg-indigo-950 text-white text-sm font-extrabold transition {{ $focus }}">
                <svg aria-hidden="true" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 5v14M5 12h14" /></svg>Tambah Skim
            </button>
        </div>

        @foreach (['message' => 'bg-emerald-50 border-emerald-200 text-emerald-800', 'error' => 'bg-red-50 border-red-200 text-red-800'] as $key => $class)
            @if (session()->has($key))
                <div role="{{ $key === 'message' ? 'status' : 'alert' }}" class="px-4 py-3 rounded-xl border text-sm font-semibold {{ $class }}">{{ session($key) }}</div>
            @endif
        @endforeach

        <section aria-label="Senarai skim perkhidmatan" class="bg-white rounded-2xl border border-indigo-100">
            <div class="flex flex-wrap items-center justify-between gap-3 px-3.5 border-b border-indigo-50">
                <div role="tablist" aria-label="Status skim" class="flex gap-1 overflow-x-auto">
                    @foreach ($tabs as $value => $label)
                        <button type="button" role="tab" aria-selected="{{ $statusFilter === $value ? 'true' : 'false' }}" wire:click="setStatusFilter('{{ $value }}')"
                            @class(['inline-flex items-center gap-2 min-h-12 px-3 border-b-[3px] text-sm font-extrabold whitespace-nowrap transition', $focus, 'border-indigo-900 text-indigo-950' => $statusFilter === $value, 'border-transparent text-slate-500 hover:text-slate-800' => $statusFilter !== $value])>
                            {{ $label }}
                            <span @class(['px-2 rounded-full text-xs tabular-nums', 'bg-indigo-900 text-white' => $statusFilter === $value, 'bg-indigo-50 text-indigo-800' => $statusFilter !== $value])>{{ number_format($counts[$value]) }}</span>
                        </button>
                    @endforeach
                </div>
                <label class="relative flex-[0_1_340px] my-1.5">
                    <span class="sr-only">Cari skim</span>
                    <svg aria-hidden="true" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></svg>
                    <input type="search" wire:model.live.debounce.300ms="search" placeholder="Kod atau nama skim" class="w-full h-10 pl-9 rounded-xl border-indigo-200 text-sm focus:border-indigo-700 focus:ring-indigo-700/20">
                </label>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] text-sm">
                    <thead class="bg-indigo-50/40 text-xs text-slate-600 text-left">
                        <tr>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold w-[90px]">Kod</th>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold">Skim perkhidmatan</th>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold">Jawatan berkaitan</th>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold">Status</th>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold text-right">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($schemes as $scheme)
                            @php
                                $titles = $scheme->positions->pluck('title');
                                $inUse = $scheme->all_positions_count > 0;
                            @endphp
                            <tr wire:key="scheme-{{ $scheme->uuid }}" class="border-t border-indigo-50/80">
                                <td class="px-[18px] py-3">
                                    <span @class(['inline-block min-w-9 px-2.5 py-1 rounded-[10px] text-sm font-black text-center', 'bg-indigo-50 text-indigo-900' => $scheme->is_active, 'bg-slate-100 text-slate-500' => ! $scheme->is_active])>{{ $scheme->code }}</span>
                                </td>
                                <td class="px-[18px] py-3 leading-snug">
                                    <span class="block font-extrabold text-slate-900">{{ $scheme->name }}</span>
                                    @if (filled($scheme->description))<span class="text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($scheme->description, 90) }}</span>@endif
                                </td>
                                <td class="px-[18px] py-3 leading-snug">
                                    <span class="block font-extrabold tabular-nums">{{ $scheme->positions_count ? $scheme->positions_count . ' jawatan' : 'Tiada jawatan' }}</span>
                                    <span class="text-xs text-slate-500">{{ $titles->isEmpty() ? 'Belum dipautkan' : $titles->take(2)->implode(', ') . ($titles->count() > 2 ? ' +' . ($titles->count() - 2) . ' lagi' : '') }}</span>
                                </td>
                                <td class="px-[18px] py-3">
                                    <span @class(['inline-block px-2.5 py-0.5 rounded-full text-xs font-extrabold', 'bg-green-100 text-green-800' => $scheme->is_active, 'bg-slate-200 text-slate-700' => ! $scheme->is_active])>{{ $scheme->is_active ? 'Aktif' : 'Tidak Aktif' }}</span>
                                </td>
                                <td class="px-[18px] py-3 text-right whitespace-nowrap">
                                    <span class="relative inline-flex gap-1.5" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
                                        <button type="button" wire:click="openModal('{{ $scheme->uuid }}')" class="min-h-9 px-3 rounded-[10px] border border-indigo-200 bg-white text-[13px] font-extrabold text-indigo-800 hover:bg-indigo-50 {{ $focus }}">Kemaskini</button>
                                        <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-label="Tindakan lain bagi {{ $scheme->name }}"
                                            class="w-9 h-9 rounded-[10px] border border-indigo-200 bg-white text-indigo-800 hover:bg-indigo-50 inline-flex items-center justify-center {{ $focus }}" x-bind:class="open && 'bg-indigo-50'">
                                            <svg aria-hidden="true" class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><circle cx="5" cy="12" r="2" /><circle cx="12" cy="12" r="2" /><circle cx="19" cy="12" r="2" /></svg>
                                        </button>
                                        <span x-cloak x-show="open" x-transition.opacity class="absolute z-20 top-11 right-0 w-[260px] p-1.5 bg-white border border-indigo-100 rounded-xl shadow-lg flex flex-col text-left whitespace-normal" style="display: none">
                                            @if ($scheme->is_active)
                                                <button type="button" x-on:click="open = false" wire:click="setStatus('{{ $scheme->uuid }}', false)" class="{{ $menuItem }} hover:bg-red-50">
                                                    <span class="block text-sm font-bold text-red-700">Nyahaktif skim</span>
                                                    <span class="block text-xs text-slate-500">{{ $scheme->active_positions_count ? "{$scheme->active_positions_count} jawatan aktif tidak lagi boleh dipilih semasa pendaftaran" : 'Tiada jawatan aktif terjejas' }}</span>
                                                </button>
                                            @else
                                                <button type="button" x-on:click="open = false" wire:click="setStatus('{{ $scheme->uuid }}', true)" class="{{ $menuItem }} hover:bg-emerald-50">
                                                    <span class="block text-sm font-bold text-emerald-700">Aktifkan skim</span>
                                                    <span class="block text-xs text-slate-500">Jawatan di bawah skim ini boleh diaktifkan semula</span>
                                                </button>
                                            @endif
                                            <button type="button" x-on:click="open = false" wire:click="confirmDelete('{{ $scheme->uuid }}')" @disabled($inUse) class="{{ $menuItem }} enabled:hover:bg-red-50 disabled:cursor-not-allowed">
                                                <span @class(['block text-sm font-bold', 'text-slate-400' => $inUse, 'text-red-700' => ! $inUse])>Padam skim</span>
                                                <span class="block text-xs text-slate-500">{{ $inUse ? "Masih mempunyai {$scheme->all_positions_count} jawatan berkaitan; nyahaktif sahaja" : 'Soft delete; tiada jawatan berkaitan' }}</span>
                                            </button>
                                        </span>
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-[18px] py-12 text-center text-slate-500">Tiada skim perkhidmatan sepadan dengan penapis.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($schemes->total() > 0)
                <div class="px-[18px] py-3 flex flex-wrap items-center justify-between gap-2.5 border-t border-indigo-50 text-[13px] text-slate-600">
                    <span>Memaparkan <strong class="text-slate-900">{{ $schemes->firstItem() }}–{{ $schemes->lastItem() }}</strong> daripada <strong class="text-slate-900">{{ number_format($schemes->total()) }}</strong> skim</span>
                    @if ($schemes->hasPages())
                        <span class="flex gap-1.5">
                            <button type="button" wire:click="previousPage" @disabled($schemes->onFirstPage()) class="min-h-9 px-3 rounded-[10px] border border-indigo-200 bg-white font-extrabold text-indigo-800 hover:bg-indigo-50 disabled:bg-indigo-50/40 disabled:text-slate-400 disabled:border-indigo-100 disabled:cursor-not-allowed {{ $focus }}">← Sebelum</button>
                            <button type="button" wire:click="nextPage" @disabled(! $schemes->hasMorePages()) class="min-h-9 px-3 rounded-[10px] border border-indigo-200 bg-white font-extrabold text-indigo-800 hover:bg-indigo-50 disabled:bg-indigo-50/40 disabled:text-slate-400 disabled:border-indigo-100 disabled:cursor-not-allowed {{ $focus }}">Seterusnya →</button>
                        </span>
                    @endif
                </div>
            @endif
        </section>
    </div>

    {{-- Modal Tambah / Kemaskini (di tengah) --}}
    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm" x-data x-on:keydown.escape.window="$wire.closeModal()">
            <div role="dialog" aria-modal="true" aria-labelledby="tajuk-skim" class="bg-white rounded-2xl shadow-xl w-full max-w-[520px] max-h-[90vh] flex flex-col overflow-hidden">
                <div class="px-6 py-5 flex items-start justify-between gap-3 border-b border-indigo-50">
                    <h2 id="tajuk-skim" class="text-xl font-black text-slate-900">{{ $serviceSchemeUuid ? 'Kemaskini Skim Perkhidmatan' : 'Tambah Skim Perkhidmatan' }}</h2>
                    <button type="button" wire:click="closeModal" aria-label="Tutup" class="w-10 h-10 shrink-0 rounded-[10px] bg-slate-100 hover:bg-slate-200 text-slate-700 text-xl leading-none {{ $focus }}">×</button>
                </div>

                <div class="flex-1 overflow-y-auto px-6 py-5 space-y-[18px]">
                    <div>
                        <div class="grid grid-cols-[140px_minmax(0,1fr)] gap-3">
                            <div>
                                <x-form.input label="Kod" wire:model="code" placeholder="cth. FA" class="uppercase font-black tracking-wide" required />
                                @error('code') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <x-form.input label="Nama Skim" wire:model="name" placeholder="cth. Teknologi Maklumat" required />
                                @error('name') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
                            </div>
                        </div>
                        <p class="mt-1.5 text-xs text-slate-500">Kod ditukar kepada huruf besar secara automatik dan mesti unik.</p>
                    </div>

                    <div>
                        <label for="scheme-description" class="block text-[13px] font-bold text-slate-700">Penerangan</label>
                        <textarea id="scheme-description" wire:model="description" rows="3" class="mt-1.5 block w-full rounded-xl border-indigo-200 text-sm focus:border-indigo-700 focus:ring-indigo-700/20"></textarea>
                        @error('description') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
                    </div>

                    <label class="flex items-center justify-between gap-3 px-3.5 py-3 rounded-xl bg-indigo-50/40 border border-indigo-100 cursor-pointer">
                        <span>
                            <span class="block text-sm font-extrabold text-slate-900">Aktif</span>
                            <span class="block text-xs text-slate-500">Jawatan di bawah skim ini boleh dipilih semasa pendaftaran</span>
                        </span>
                        <span class="relative shrink-0">
                            <input type="checkbox" role="switch" wire:model.live="is_active" class="peer sr-only">
                            <span aria-hidden="true" class="block w-12 h-7 rounded-full bg-slate-300 transition peer-checked:bg-indigo-900 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-300"></span>
                            <span aria-hidden="true" class="absolute top-[3px] left-[3px] w-[22px] h-[22px] rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
                        </span>
                    </label>
                    @error('is_active') <span class="text-red-600 text-xs block">{{ $message }}</span> @enderror

                    @if ($affectedPositions > 0)
                        <div role="note" class="flex gap-2.5 px-3.5 py-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-[13px] leading-relaxed">
                            <svg aria-hidden="true" class="w-[18px] h-[18px] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 2 21h20L12 3Z" /><path d="M12 10v4M12 17h.01" /></svg>
                            <span>Menyahaktifkan skim ini menyebabkan {{ $affectedPositions }} jawatan aktif tidak lagi boleh dipilih semasa pendaftaran dan kemas kini pengguna.</span>
                        </div>
                    @endif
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
            <div role="dialog" aria-modal="true" aria-labelledby="tajuk-padam-skim" class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
                <div class="px-[22px] py-5 flex items-start gap-3">
                    <span aria-hidden="true" class="w-10 h-10 shrink-0 rounded-full bg-red-100 text-red-700 flex items-center justify-center">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4h6v3" /></svg>
                    </span>
                    <div>
                        <h2 id="tajuk-padam-skim" class="text-lg font-black text-slate-900">Padam skim perkhidmatan?</h2>
                        <p class="mt-1 text-sm leading-relaxed text-slate-600"><span class="font-bold text-slate-900">{{ $deleting->code }} — {{ $deleting->name }}</span> akan dipadam (soft delete) dan tidak lagi dipaparkan dalam senarai pilihan Jawatan.</p>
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
