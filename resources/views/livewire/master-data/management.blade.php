{{-- Tetapan data induk Permohonan Projek (reka bentuk Kategori Permohonan diluluskan 14/12/2026; digunakan oleh keempat-empat
     halaman: Kategori Permohonan, Kategori Projek, Jenis Perolehan, Kaedah Perolehan). Tema Urus Setia: hijau #0c2a1f dan amber. --}}
@php
    $focus = 'focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400';
    $tabs = ['' => 'Semua', 'active' => 'Aktif', 'inactive' => 'Tidak aktif'];
    $menuItem = 'px-3 py-2.5 rounded-lg text-left ' . $focus;
    $input = 'rounded-xl border-[#cfe0d6] text-sm focus:border-green-700 focus:ring-green-700/20';
    $lower = mb_strtolower($label);
    $lockIcon = '<svg aria-hidden="true" class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="11" width="14" height="10" rx="2" /><path d="M8 11V7a4 4 0 0 1 8 0v4" /></svg>';
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3.5">
        <div>
            <nav aria-label="Laluan" class="text-[13px] font-semibold text-slate-500">
                <a href="{{ route('dashboard') }}" class="text-green-900 hover:text-green-950">Papan Pemuka</a> <span aria-hidden="true">/</span> Tetapan <span aria-hidden="true">/</span> {{ $label }}
            </nav>
            <h1 class="mt-1.5 text-[26px] font-black tracking-tight text-slate-900">{{ $label }}</h1>
            <p class="mt-1 text-sm text-slate-600">{{ $description }}</p>
        </div>
        <button type="button" wire:click="openModal" class="inline-flex items-center gap-2 min-h-11 px-[18px] rounded-xl bg-green-800 hover:bg-green-900 text-white text-sm font-extrabold transition {{ $focus }}">
            <svg aria-hidden="true" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 5v14M5 12h14" /></svg>Tambah {{ $label }}
        </button>
    </div>

    @foreach (['message' => 'bg-emerald-50 border-emerald-200 text-emerald-800', 'error' => 'bg-red-50 border-red-200 text-red-800'] as $key => $class)
        @if (session()->has($key))
            <div role="{{ $key === 'message' ? 'status' : 'alert' }}" class="px-4 py-3 rounded-xl border text-sm font-semibold {{ $class }}">{{ session($key) }}</div>
        @endif
    @endforeach

    <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_320px] gap-[18px] items-start">
        <section aria-label="Senarai {{ $lower }}" class="bg-white rounded-2xl border border-slate-200 min-w-0">
            <div class="flex flex-wrap items-center justify-between gap-3 px-3.5 border-b border-[#edf2ef]">
                <div role="tablist" aria-label="Status {{ $lower }}" class="flex gap-1 overflow-x-auto">
                    @foreach ($tabs as $value => $tabLabel)
                        <button type="button" role="tab" aria-selected="{{ $statusFilter === $value ? 'true' : 'false' }}" wire:click="setStatusFilter('{{ $value }}')"
                            @class(['inline-flex items-center gap-2 min-h-12 px-3 border-b-[3px] text-sm font-extrabold whitespace-nowrap transition', $focus, 'border-green-800 text-[#0c2a1f]' => $statusFilter === $value, 'border-transparent text-slate-500 hover:text-slate-800' => $statusFilter !== $value])>
                            {{ $tabLabel }}
                            <span @class(['px-2 rounded-full text-xs tabular-nums', 'bg-green-800 text-white' => $statusFilter === $value, 'bg-[#e8f3ec] text-green-900' => $statusFilter !== $value])>{{ number_format($counts[$value]) }}</span>
                        </button>
                    @endforeach
                </div>
                <label class="relative w-full sm:w-[260px] my-1.5">
                    <span class="sr-only">Cari {{ $lower }}</span>
                    <svg aria-hidden="true" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></svg>
                    <input type="search" wire:model.live.debounce.300ms="search" placeholder="Kod atau nama" class="w-full h-10 pl-9 {{ $input }}">
                </label>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[820px] text-sm">
                    <thead class="bg-[#f7faf8] text-xs text-slate-600 text-left">
                        <tr>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold w-[70px] text-center">Susunan</th>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold">Nama</th>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold">Kod</th>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold text-right">{{ $usageColumn }}</th>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold">Status</th>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold text-right">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($records as $record)
                            @php
                                $used = $usage[$record->uuid];
                                $locked = $inUse[$record->uuid];
                                $prefix = method_exists($record, 'prefix') ? $record->prefix() : null;
                            @endphp
                            <tr wire:key="master-data-{{ $record->uuid }}" class="border-t border-[#f0f4f2]">
                                <td class="px-[18px] py-3 text-center font-extrabold text-slate-500 tabular-nums whitespace-nowrap">{{ $record->sort_order }}@if ($prefix) <span class="text-slate-400">({{ $prefix }})</span>@endif</td>
                                <td @class(['px-[18px] py-3 font-extrabold', 'text-slate-900' => $record->is_active, 'text-slate-500' => ! $record->is_active])>{{ $record->name }}</td>
                                <td class="px-[18px] py-3 whitespace-nowrap">
                                    <span @class(['inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-lg font-mono text-xs font-bold', 'bg-[#e8f3ec] text-green-900' => $record->is_active, 'bg-slate-100 text-slate-500' => ! $record->is_active])>
                                        {{ $record->code }}
                                        @if ($locked)<span title="Kod dikunci" class="inline-flex">{!! $lockIcon !!}<span class="sr-only">(kod dikunci)</span></span>@endif
                                    </span>
                                </td>
                                <td @class(['px-[18px] py-3 text-right font-bold tabular-nums', 'text-slate-900' => $used, 'text-slate-400' => ! $used])>{{ number_format($used) }}</td>
                                <td class="px-[18px] py-3">
                                    <span @class(['inline-block px-2.5 py-0.5 rounded-full text-xs font-extrabold', 'bg-green-100 text-green-800' => $record->is_active, 'bg-slate-200 text-slate-700' => ! $record->is_active])>{{ $record->is_active ? 'Aktif' : 'Tidak aktif' }}</span>
                                </td>
                                <td class="px-[18px] py-3 text-right whitespace-nowrap">
                                    <span class="relative inline-flex gap-1.5" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
                                        <button type="button" wire:click="openModal('{{ $record->uuid }}')" class="min-h-9 px-3 rounded-[10px] border border-[#bbd7c6] bg-white text-[13px] font-extrabold text-green-900 hover:bg-[#e8f3ec] {{ $focus }}">Kemaskini</button>
                                        <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-label="Tindakan lain bagi {{ $record->name }}"
                                            class="w-9 h-9 rounded-[10px] border border-[#bbd7c6] bg-white text-green-900 hover:bg-[#e8f3ec] inline-flex items-center justify-center {{ $focus }}" x-bind:class="open && 'bg-[#e8f3ec]'">
                                            <svg aria-hidden="true" class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><circle cx="5" cy="12" r="2" /><circle cx="12" cy="12" r="2" /><circle cx="19" cy="12" r="2" /></svg>
                                        </button>
                                        <span x-cloak x-show="open" x-transition.opacity class="absolute z-20 top-11 right-0 w-[290px] p-1.5 bg-white border border-slate-200 rounded-xl shadow-lg flex flex-col text-left whitespace-normal" style="display: none">
                                            @if ($record->is_active)
                                                <button type="button" x-on:click="open = false" wire:click="setStatus('{{ $record->uuid }}', false)" class="{{ $menuItem }} hover:bg-red-50">
                                                    <span class="block text-sm font-bold text-red-700">Nyahaktif {{ $lower }}</span>
                                                    <span class="block text-xs text-slate-500">{{ 'Tidak lagi ditawarkan dalam permohonan baharu' . ($used ? "; {$used} {$usageNoun} sedia ada kekal" : '') }}</span>
                                                </button>
                                            @else
                                                <button type="button" x-on:click="open = false" wire:click="setStatus('{{ $record->uuid }}', true)" class="{{ $menuItem }} hover:bg-emerald-50">
                                                    <span class="block text-sm font-bold text-emerald-700">Aktifkan {{ $lower }}</span>
                                                    <span class="block text-xs text-slate-500">Ditawarkan semula dalam borang permohonan</span>
                                                </button>
                                            @endif
                                            <button type="button" x-on:click="open = false" wire:click="confirmDelete('{{ $record->uuid }}')" @disabled($locked) class="{{ $menuItem }} enabled:hover:bg-red-50 disabled:cursor-not-allowed">
                                                <span @class(['block text-sm font-bold', 'text-slate-400' => $locked, 'text-red-700' => ! $locked])>Padam {{ $lower }}</span>
                                                <span class="block text-xs text-slate-500">{{ $locked ? ($used ? "Digunakan oleh {$used} {$usageNoun}; nyahaktif sahaja" : 'Masih dirujuk oleh rekod yang dipadam; nyahaktif sahaja') : "Belum digunakan oleh mana-mana {$usageNoun}" }}</span>
                                            </button>
                                        </span>
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-[18px] py-12 text-center text-slate-500">Tiada {{ $lower }} sepadan dengan penapis.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($records->total() > 0)
                <div class="px-[18px] py-3 flex flex-wrap items-center justify-between gap-2.5 border-t border-[#edf2ef] text-[13px] text-slate-600">
                    <span>Memaparkan <strong class="text-slate-900">{{ $records->hasPages() ? $records->firstItem() . '–' . $records->lastItem() . ' daripada ' . number_format($records->total()) : number_format($records->total()) }}</strong> rekod</span>
                    <span class="flex flex-wrap items-center gap-3">
                        <span class="inline-flex items-center gap-1.5">{!! $lockIcon !!}Kod dikunci selepas digunakan oleh {{ $usageNoun }}</span>
                        @if ($records->hasPages())
                            <span class="flex gap-1.5">
                                <button type="button" wire:click="previousPage" @disabled($records->onFirstPage()) class="min-h-9 px-3 rounded-[10px] border border-[#bbd7c6] bg-white font-extrabold text-green-900 hover:bg-[#e8f3ec] disabled:bg-slate-50 disabled:text-slate-400 disabled:border-slate-200 disabled:cursor-not-allowed {{ $focus }}">‹ Sebelum</button>
                                <button type="button" wire:click="nextPage" @disabled(! $records->hasMorePages()) class="min-h-9 px-3 rounded-[10px] border border-[#bbd7c6] bg-white font-extrabold text-green-900 hover:bg-[#e8f3ec] disabled:bg-slate-50 disabled:text-slate-400 disabled:border-slate-200 disabled:cursor-not-allowed {{ $focus }}">Seterusnya ›</button>
                            </span>
                        @endif
                    </span>
                </div>
            @endif
        </section>

        {{-- Pratonton: pilihan yang dilihat pemohon dalam borang (aktif sahaja, ikut susunan) --}}
        <aside aria-labelledby="tajuk-pratonton" class="bg-white rounded-2xl border border-slate-200 px-[18px] py-4 space-y-3">
            <div>
                <h2 id="tajuk-pratonton" class="text-[15px] font-black text-slate-900">Pratonton dalam borang</h2>
                <p class="mt-1 text-xs text-slate-500">Pilihan yang dilihat pemohon: aktif sahaja, ikut susunan.</p>
            </div>
            <div class="border border-slate-200 rounded-xl overflow-hidden">
                <div class="px-3 py-2 bg-[#f7faf8] border-b border-[#edf2ef] text-xs font-bold text-slate-700">{{ $label }} <span class="text-red-600" aria-hidden="true">*</span></div>
                @if ($preview->isEmpty())
                    <p class="px-3 py-4 text-[13px] text-slate-500">Tiada pilihan aktif. Pemohon tidak dapat memilih {{ $lower }}.</p>
                @else
                    <ol class="p-1.5 space-y-0.5">
                        @foreach ($preview as $option)
                            @php
                                $marker = method_exists($option, 'prefix') && $option->prefix() ? $option->prefix() : $loop->iteration;
                            @endphp
                            <li class="flex items-center gap-2.5 px-2 py-2 rounded-lg text-[13px] font-semibold text-slate-900">
                                <span aria-hidden="true" class="w-[22px] h-[22px] shrink-0 rounded-full bg-[#e8f3ec] text-green-900 flex items-center justify-center text-[11px] font-extrabold">{{ $marker }}</span>{{ $option->name }}
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>
            @if ($inactiveTotal)
                <p class="text-xs text-slate-500">{{ $inactiveTotal }} {{ $lower }} tidak aktif tidak dipaparkan kepada pemohon.</p>
            @endif
        </aside>
    </div>

    {{-- Modal Tambah / Kemaskini (di tengah) --}}
    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm" x-data x-on:keydown.escape.window="$wire.closeModal()">
            <div role="dialog" aria-modal="true" aria-labelledby="tajuk-master-data" class="bg-white rounded-2xl shadow-xl w-full max-w-[540px] max-h-[90vh] flex flex-col overflow-hidden">
                <div class="px-6 py-5 flex items-start justify-between gap-3 border-b border-[#edf2ef]">
                    <h2 id="tajuk-master-data" class="text-xl font-black text-slate-900">{{ $recordUuid ? 'Kemaskini' : 'Tambah' }} {{ $label }}</h2>
                    <button type="button" wire:click="closeModal" aria-label="Tutup" class="w-10 h-10 shrink-0 rounded-[10px] bg-slate-100 hover:bg-slate-200 text-slate-700 text-xl leading-none {{ $focus }}">×</button>
                </div>

                <div class="flex-1 overflow-y-auto px-6 py-5 space-y-[18px]">
                    <div>
                        <label for="master-data-name" class="block text-[13px] font-bold text-slate-700">Nama <span class="text-red-600" aria-hidden="true">*</span></label>
                        <input id="master-data-name" type="text" wire:model="name" required class="mt-1.5 block w-full h-11 {{ $input }}">
                        @error('name') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <div class="grid grid-cols-[minmax(0,1fr)_120px] gap-3">
                            <div>
                                @if ($codeLocked)
                                    <span class="block text-[13px] font-bold text-slate-700">Kod</span>
                                    <span class="mt-1.5 flex items-center gap-2 h-11 px-3 rounded-xl border border-slate-200 bg-slate-50 font-mono text-sm text-slate-600 overflow-hidden">{!! $lockIcon !!}<span class="truncate">{{ $code }}</span></span>
                                @else
                                    <label for="master-data-code" class="block text-[13px] font-bold text-slate-700">Kod</label>
                                    <input id="master-data-code" type="text" wire:model="code" placeholder="{{ $recordUuid ? '' : 'dijana daripada nama' }}" class="mt-1.5 block w-full h-11 font-mono {{ $input }}">
                                    @error('code') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
                                @endif
                            </div>
                            <div>
                                <label for="master-data-order" class="block text-[13px] font-bold text-slate-700">Susunan <span class="text-red-600" aria-hidden="true">*</span></label>
                                <input id="master-data-order" type="number" min="0" wire:model="sort_order" required class="mt-1.5 block w-full h-11 tabular-nums {{ $input }}">
                            </div>
                        </div>
                        @error('sort_order') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
                        <p class="mt-1.5 text-xs text-slate-500">
                            {{ $codeLocked
                                ? ($editingUsage
                                    ? "Kod dikunci kerana pilihan ini digunakan oleh {$editingUsage} {$usageNoun}. Nama dan susunan masih boleh diubah."
                                    : 'Kod dikunci kerana pilihan ini dirujuk oleh rekod yang dipadam. Nama dan susunan masih boleh diubah.')
                                : ($recordUuid
                                    ? "Huruf kecil, nombor dan garis bawah (_) sahaja. Kod dikunci selepas digunakan oleh {$usageNoun}."
                                    : 'Biarkan kosong untuk dijana daripada nama. Huruf kecil, nombor dan garis bawah (_) sahaja.') }}
                        </p>
                        @if ($sortOrderHint)
                            <p class="mt-1 text-xs text-slate-500">{{ $sortOrderHint }}</p>
                        @endif
                    </div>

                    <label class="flex items-center justify-between gap-3 px-3.5 py-3 rounded-xl bg-[#f7faf8] border border-[#e2ece6] cursor-pointer">
                        <span>
                            <span class="block text-sm font-extrabold text-slate-900">Aktif</span>
                            <span class="block text-xs text-slate-500">Dipaparkan sebagai pilihan dalam borang Permohonan Projek</span>
                        </span>
                        <span class="relative shrink-0">
                            <input type="checkbox" role="switch" wire:model.live="is_active" class="peer sr-only">
                            <span aria-hidden="true" class="block w-12 h-7 rounded-full bg-slate-300 transition peer-checked:bg-green-800 peer-focus-visible:ring-2 peer-focus-visible:ring-amber-400"></span>
                            <span aria-hidden="true" class="absolute top-[3px] left-[3px] w-[22px] h-[22px] rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
                        </span>
                    </label>
                    @error('is_active') <span class="text-red-600 text-xs block">{{ $message }}</span> @enderror

                    @if ($deactivating)
                        <div role="note" class="flex gap-2.5 px-3.5 py-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-[13px] leading-relaxed">
                            <svg aria-hidden="true" class="w-[18px] h-[18px] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 2 21h20L12 3Z" /><path d="M12 10v4M12 17h.01" /></svg>
                            <span>{{ 'Pilihan ini tidak lagi ditawarkan dalam borang Permohonan Projek.' . ($editingUsage ? " {$editingUsage} {$usageNoun} sedia ada kekal dengan pilihan ini." : '') }}</span>
                        </div>
                    @endif
                </div>

                <div class="px-6 py-4 flex justify-end gap-2.5 border-t border-[#edf2ef] bg-[#f9fbfa]">
                    <button type="button" wire:click="closeModal" class="min-h-11 px-[18px] rounded-xl border border-[#cfe0d6] bg-white text-sm font-extrabold text-slate-700 hover:bg-slate-50 {{ $focus }}">Batal</button>
                    <button type="button" wire:click="save" wire:loading.attr="disabled" wire:target="save" class="min-h-11 px-[22px] rounded-xl bg-green-800 hover:bg-green-900 disabled:opacity-60 text-white text-sm font-extrabold {{ $focus }}">Simpan</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Dialog padam --}}
    @if ($deleting)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm" wire:key="delete-{{ $deleting->uuid }}" x-data x-on:keydown.escape.window="$wire.cancelDelete()">
            <div role="dialog" aria-modal="true" aria-labelledby="tajuk-padam-master-data" class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
                <div class="px-[22px] py-5 flex items-start gap-3">
                    <span aria-hidden="true" class="w-10 h-10 shrink-0 rounded-full bg-red-100 text-red-700 flex items-center justify-center">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4h6v3" /></svg>
                    </span>
                    <div>
                        <h2 id="tajuk-padam-master-data" class="text-lg font-black text-slate-900">Padam {{ $lower }}?</h2>
                        <p class="mt-1 text-sm leading-relaxed text-slate-600"><span class="font-bold text-slate-900">{{ $deleting->name }}</span> akan dipadam dan tidak lagi dipaparkan dalam borang Permohonan Projek.</p>
                    </div>
                </div>
                <div class="px-[22px] py-3.5 flex justify-end gap-2.5 bg-[#f9fbfa] border-t border-[#edf2ef]">
                    <button type="button" wire:click="cancelDelete" class="min-h-11 px-[18px] rounded-xl border border-[#cfe0d6] bg-white text-sm font-extrabold text-slate-700 hover:bg-slate-50 {{ $focus }}">Batal</button>
                    <button type="button" wire:click="delete('{{ $deleting->uuid }}')" wire:loading.attr="disabled" class="min-h-11 px-[18px] rounded-xl bg-red-700 hover:bg-red-800 disabled:opacity-60 text-white text-sm font-extrabold focus:outline-none focus-visible:ring-2 focus-visible:ring-red-400">Padam</button>
                </div>
            </div>
        </div>
    @endif
</div>
