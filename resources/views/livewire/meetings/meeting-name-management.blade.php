{{-- Selenggara Nama Mesyuarat (reka bentuk diluluskan 14/12/2026). Tema Urus Setia: hijau #0c2a1f dan amber. --}}
@php
    $focus = 'focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400';
    $tabs = ['' => 'Semua', 'active' => 'Aktif', 'inactive' => 'Tidak aktif'];
    $menuItem = 'px-3 py-2.5 rounded-lg text-left ' . $focus;
    $input = 'rounded-xl border-[#cfe0d6] text-sm focus:border-green-700 focus:ring-green-700/20';
    $switchTrack = 'block w-12 h-7 rounded-full bg-slate-300 transition peer-checked:bg-green-800 peer-focus-visible:ring-2 peer-focus-visible:ring-amber-400';
    $switchKnob = 'absolute top-[3px] left-[3px] w-[22px] h-[22px] rounded-full bg-white shadow transition peer-checked:translate-x-5';
    $warnings = [];
    if ($editing && $editing->is_active && ! $is_active) {
        $warnings[] = 'Nama ini tidak lagi boleh dipilih untuk mesyuarat baharu.' . ($editing->meetings_count ? " {$editing->meetings_count} mesyuarat sedia ada kekal." : '');
    }
    if ($editing && $editing->accepts_applications && ! $accepts_applications && $editing->meetings_count) {
        $warnings[] = "Mesyuarat {$editing->code} tidak lagi dianggap JTICT: tempoh permohonan yang sedang dibuka akan ditutup kepada pemohon.";
    }
    if ($editing && ! $editing->accepts_applications && $accepts_applications) {
        $warnings[] = "Mesyuarat {$editing->code} akan menerima permohonan projek. Hanya satu mesyuarat yang menerima permohonan boleh dibuka pada satu masa.";
    }
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3.5">
        <div>
            <nav aria-label="Laluan" class="text-[13px] font-semibold text-slate-500">
                <a href="{{ route('dashboard') }}" class="text-green-900 hover:text-green-950">Papan Pemuka</a> <span aria-hidden="true">/</span> Mesyuarat <span aria-hidden="true">/</span> Selenggara Nama Mesyuarat
            </nav>
            <h1 class="mt-1.5 text-[26px] font-black tracking-tight text-slate-900">Nama Mesyuarat</h1>
            <p class="mt-1 text-sm text-slate-600">Jawatankuasa yang boleh dipilih semasa mendaftar mesyuarat, dipaparkan mengikut susunan di bawah.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <nav aria-label="Selenggara mesyuarat" class="inline-flex gap-0.5 p-1 rounded-xl bg-[#e8f3ec] text-[13px] font-extrabold">
                <a href="{{ route('meetings.names') }}" aria-current="page" class="px-3 py-2 rounded-[9px] bg-white text-[#0c2a1f] shadow-sm {{ $focus }}">Nama</a>
                <a href="{{ route('meetings.numbers') }}" class="px-3 py-2 rounded-[9px] text-green-900 hover:bg-white/60 {{ $focus }}">Bilangan</a>
                <a href="{{ route('meetings.years') }}" class="px-3 py-2 rounded-[9px] text-green-900 hover:bg-white/60 {{ $focus }}">Tahun</a>
            </nav>
            <button type="button" wire:click="openModal" class="inline-flex items-center gap-2 min-h-11 px-[18px] rounded-xl bg-green-800 hover:bg-green-900 text-white text-sm font-extrabold transition {{ $focus }}">
                <svg aria-hidden="true" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 5v14M5 12h14" /></svg>Tambah Nama Mesyuarat
            </button>
        </div>
    </div>

    @foreach (['message' => 'bg-emerald-50 border-emerald-200 text-emerald-800', 'error' => 'bg-red-50 border-red-200 text-red-800'] as $key => $class)
        @if (session()->has($key))
            <div role="{{ $key === 'message' ? 'status' : 'alert' }}" class="px-4 py-3 rounded-xl border text-sm font-semibold {{ $class }}">{{ session($key) }}</div>
        @endif
    @endforeach

    <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_320px] gap-[18px] items-start">
        <section aria-label="Senarai nama mesyuarat" class="bg-white rounded-2xl border border-slate-200 min-w-0">
            <div class="flex flex-wrap items-center justify-between gap-3 px-3.5 border-b border-[#edf2ef]">
                <div role="tablist" aria-label="Status nama mesyuarat" class="flex gap-1 overflow-x-auto">
                    @foreach ($tabs as $value => $tabLabel)
                        <button type="button" role="tab" aria-selected="{{ $statusFilter === $value ? 'true' : 'false' }}" wire:click="setStatusFilter('{{ $value }}')"
                            @class(['inline-flex items-center gap-2 min-h-12 px-3 border-b-[3px] text-sm font-extrabold whitespace-nowrap transition', $focus, 'border-green-800 text-[#0c2a1f]' => $statusFilter === $value, 'border-transparent text-slate-500 hover:text-slate-800' => $statusFilter !== $value])>
                            {{ $tabLabel }}
                            <span @class(['px-2 rounded-full text-xs tabular-nums', 'bg-green-800 text-white' => $statusFilter === $value, 'bg-[#e8f3ec] text-green-900' => $statusFilter !== $value])>{{ number_format($counts[$value]) }}</span>
                        </button>
                    @endforeach
                </div>
                <label class="relative w-full sm:w-[240px] my-1.5">
                    <span class="sr-only">Cari nama mesyuarat</span>
                    <svg aria-hidden="true" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></svg>
                    <input type="search" wire:model.live.debounce.300ms="search" placeholder="Kod atau nama" class="w-full h-10 pl-9 {{ $input }}">
                </label>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[820px] text-sm">
                    <thead class="bg-[#f7faf8] text-xs text-slate-600 text-left">
                        <tr>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold w-[70px] text-center">Susunan</th>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold">Nama mesyuarat</th>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold">Permohonan projek</th>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold">Mesyuarat didaftarkan</th>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold">Status</th>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold text-right">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($meetingNames as $meetingName)
                            @php
                                $used = $meetingName->meetings_count;
                                $locked = $meetingName->all_meetings_count > 0;
                                $last = $latest[$meetingName->id] ?? null;
                            @endphp
                            <tr wire:key="meeting-name-{{ $meetingName->uuid }}" class="border-t border-[#f0f4f2]">
                                <td class="px-[18px] py-3 text-center font-extrabold text-slate-500 tabular-nums">{{ $meetingName->sort_order }}</td>
                                <td class="px-[18px] py-3">
                                    <span @class(['inline-block px-2 py-0.5 rounded-[7px] font-mono text-xs font-bold', 'bg-[#e8f3ec] text-green-900' => $meetingName->is_active, 'bg-slate-100 text-slate-500' => ! $meetingName->is_active])>{{ $meetingName->code }}</span>
                                    <span @class(['block mt-1 font-extrabold', 'text-slate-900' => $meetingName->is_active, 'text-slate-500' => ! $meetingName->is_active])>{{ $meetingName->name }}</span>
                                </td>
                                <td class="px-[18px] py-3">
                                    <span @class(['inline-block px-2.5 py-0.5 rounded-full text-xs font-extrabold', 'bg-amber-100 text-amber-900' => $meetingName->accepts_applications, 'bg-slate-100 text-slate-600' => ! $meetingName->accepts_applications])>{{ $meetingName->accepts_applications ? 'Terima permohonan' : 'Tidak menerima' }}</span>
                                </td>
                                <td class="px-[18px] py-3 leading-snug">
                                    <span @class(['block font-extrabold tabular-nums', 'text-slate-900' => $used, 'text-slate-400' => ! $used])>{{ $used ? number_format($used) . ' mesyuarat' : 'Tiada mesyuarat' }}</span>
                                    <span class="text-xs text-slate-500">{{ $last ? 'Terkini: ' . $last->seriesLabel() . ($last->meeting_date ? ' (' . $last->meeting_date->format('d/m/Y') . ')' : '') : 'Belum digunakan' }}</span>
                                </td>
                                <td class="px-[18px] py-3">
                                    <span @class(['inline-block px-2.5 py-0.5 rounded-full text-xs font-extrabold', 'bg-green-100 text-green-800' => $meetingName->is_active, 'bg-slate-200 text-slate-700' => ! $meetingName->is_active])>{{ $meetingName->is_active ? 'Aktif' : 'Tidak aktif' }}</span>
                                </td>
                                <td class="px-[18px] py-3 text-right whitespace-nowrap">
                                    <span class="relative inline-flex gap-1.5" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
                                        <button type="button" wire:click="openModal('{{ $meetingName->uuid }}')" class="min-h-9 px-3 rounded-[10px] border border-[#bbd7c6] bg-white text-[13px] font-extrabold text-green-900 hover:bg-[#e8f3ec] {{ $focus }}">Kemaskini</button>
                                        <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-label="Tindakan lain bagi {{ $meetingName->code }}"
                                            class="w-9 h-9 rounded-[10px] border border-[#bbd7c6] bg-white text-green-900 hover:bg-[#e8f3ec] inline-flex items-center justify-center {{ $focus }}" x-bind:class="open && 'bg-[#e8f3ec]'">
                                            <svg aria-hidden="true" class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><circle cx="5" cy="12" r="2" /><circle cx="12" cy="12" r="2" /><circle cx="19" cy="12" r="2" /></svg>
                                        </button>
                                        <span x-cloak x-show="open" x-transition.opacity class="absolute z-20 top-11 right-0 w-[290px] p-1.5 bg-white border border-slate-200 rounded-xl shadow-lg flex flex-col text-left whitespace-normal" style="display: none">
                                            @if ($meetingName->is_active)
                                                <button type="button" x-on:click="open = false" wire:click="setStatus('{{ $meetingName->uuid }}', false)" class="{{ $menuItem }} hover:bg-red-50">
                                                    <span class="block text-sm font-bold text-red-700">Nyahaktif nama mesyuarat</span>
                                                    <span class="block text-xs text-slate-500">{{ 'Tidak boleh dipilih untuk mesyuarat baharu' . ($used ? "; {$used} mesyuarat sedia ada kekal" : '') }}</span>
                                                </button>
                                            @else
                                                <button type="button" x-on:click="open = false" wire:click="setStatus('{{ $meetingName->uuid }}', true)" class="{{ $menuItem }} hover:bg-emerald-50">
                                                    <span class="block text-sm font-bold text-emerald-700">Aktifkan nama mesyuarat</span>
                                                    <span class="block text-xs text-slate-500">Boleh dipilih semula dalam borang Daftar Mesyuarat</span>
                                                </button>
                                            @endif
                                            <button type="button" x-on:click="open = false" wire:click="confirmDelete('{{ $meetingName->uuid }}')" @disabled($locked) class="{{ $menuItem }} enabled:hover:bg-red-50 disabled:cursor-not-allowed">
                                                <span @class(['block text-sm font-bold', 'text-slate-400' => $locked, 'text-red-700' => ! $locked])>Padam nama mesyuarat</span>
                                                <span class="block text-xs text-slate-500">{{ $locked ? ($used ? "Digunakan oleh {$used} mesyuarat; nyahaktif sahaja" : 'Masih dirujuk oleh mesyuarat yang dipadam; nyahaktif sahaja') : 'Belum digunakan oleh mana-mana mesyuarat' }}</span>
                                            </button>
                                        </span>
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-[18px] py-12 text-center text-slate-500">Tiada nama mesyuarat sepadan dengan penapis.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($meetingNames->total() > 0)
                <div class="px-[18px] py-3 flex flex-wrap items-center justify-between gap-2.5 border-t border-[#edf2ef] text-[13px] text-slate-600">
                    <span>Memaparkan <strong class="text-slate-900">{{ $meetingNames->hasPages() ? $meetingNames->firstItem() . '–' . $meetingNames->lastItem() . ' daripada ' . number_format($meetingNames->total()) : number_format($meetingNames->total()) }}</strong> nama mesyuarat</span>
                    @if ($meetingNames->hasPages())
                        <span class="flex gap-1.5">
                            <button type="button" wire:click="previousPage" @disabled($meetingNames->onFirstPage()) class="min-h-9 px-3 rounded-[10px] border border-[#bbd7c6] bg-white font-extrabold text-green-900 hover:bg-[#e8f3ec] disabled:bg-slate-50 disabled:text-slate-400 disabled:border-slate-200 disabled:cursor-not-allowed {{ $focus }}">‹ Sebelum</button>
                            <button type="button" wire:click="nextPage" @disabled(! $meetingNames->hasMorePages()) class="min-h-9 px-3 rounded-[10px] border border-[#bbd7c6] bg-white font-extrabold text-green-900 hover:bg-[#e8f3ec] disabled:bg-slate-50 disabled:text-slate-400 disabled:border-slate-200 disabled:cursor-not-allowed {{ $focus }}">Seterusnya ›</button>
                        </span>
                    @endif
                </div>
            @endif
        </section>

        {{-- Pratonton borang Daftar Mesyuarat --}}
        <aside aria-labelledby="tajuk-pratonton" class="bg-white rounded-2xl border border-slate-200 px-[18px] py-4 space-y-3">
            <div>
                <h2 id="tajuk-pratonton" class="text-[15px] font-black text-slate-900">Pratonton dalam borang</h2>
                <p class="mt-1 text-xs text-slate-500">Pilihan dalam borang Daftar Mesyuarat: aktif sahaja, ikut susunan.</p>
            </div>
            @forelse ($preview as $option)
                <div class="flex gap-2.5 items-start px-3 py-2.5 rounded-xl border border-[#cfe0d6]">
                    <span aria-hidden="true" class="w-4 h-4 mt-0.5 shrink-0 rounded-full border-2 border-slate-400"></span>
                    <span class="min-w-0">
                        <span class="block text-[13px] font-black text-slate-900">{{ $option->code }}</span>
                        <span class="block text-xs text-slate-600">{{ $option->name }}</span>
                        <span @class(['inline-block mt-1 px-[7px] py-px rounded-md text-[11px] font-extrabold', 'bg-[#e8f3ec] text-green-900' => $option->accepts_applications, 'bg-slate-100 text-slate-600' => ! $option->accepts_applications])>{{ $option->accepts_applications ? 'Terima permohonan projek' : 'Tidak menerima permohonan' }}</span>
                    </span>
                </div>
            @empty
                <p class="text-[13px] text-slate-500">Tiada nama mesyuarat aktif. Mesyuarat baharu tidak dapat didaftarkan.</p>
            @endforelse
            @if ($inactiveTotal)
                <p class="text-xs text-slate-500">{{ $inactiveTotal }} nama mesyuarat tidak aktif tidak dipaparkan dalam borang.</p>
            @endif
        </aside>
    </div>

    {{-- Modal Tambah / Kemaskini (di tengah) --}}
    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm" x-data x-on:keydown.escape.window="$wire.closeModal()">
            <div role="dialog" aria-modal="true" aria-labelledby="tajuk-nama-mesyuarat" class="bg-white rounded-2xl shadow-xl w-full max-w-[560px] max-h-[90vh] flex flex-col overflow-hidden">
                <div class="px-6 py-5 flex items-start justify-between gap-3 border-b border-[#edf2ef]">
                    <h2 id="tajuk-nama-mesyuarat" class="text-xl font-black text-slate-900">{{ $meetingNameUuid ? 'Kemaskini Nama Mesyuarat' : 'Tambah Nama Mesyuarat' }}</h2>
                    <button type="button" wire:click="closeModal" aria-label="Tutup" class="w-10 h-10 shrink-0 rounded-[10px] bg-slate-100 hover:bg-slate-200 text-slate-700 text-xl leading-none {{ $focus }}">×</button>
                </div>

                <div class="flex-1 overflow-y-auto px-6 py-5 space-y-[18px]">
                    <div class="grid grid-cols-[minmax(0,1fr)_110px] gap-3">
                        <div>
                            <label for="meeting-name-code" class="block text-[13px] font-bold text-slate-700">Kod <span class="text-red-600" aria-hidden="true">*</span></label>
                            <input id="meeting-name-code" type="text" wire:model="code" placeholder="cth. JTICTNS" required class="mt-1.5 block w-full h-11 font-mono uppercase {{ $input }}">
                            @error('code') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label for="meeting-name-order" class="block text-[13px] font-bold text-slate-700">Susunan <span class="text-red-600" aria-hidden="true">*</span></label>
                            <input id="meeting-name-order" type="number" min="0" wire:model="sort_order" required class="mt-1.5 block w-full h-11 tabular-nums {{ $input }}">
                            @error('sort_order') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <div>
                        <label for="meeting-name-name" class="block text-[13px] font-bold text-slate-700">Nama penuh <span class="text-red-600" aria-hidden="true">*</span></label>
                        <input id="meeting-name-name" type="text" wire:model="name" placeholder="cth. Jawatankuasa Teknikal ICT Negeri Sembilan" required class="mt-1.5 block w-full h-11 {{ $input }}">
                        @error('name') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
                        <p class="mt-1.5 text-xs text-slate-500">Kod ditukar ke huruf besar secara automatik dan mesti unik; ia dipaparkan dalam label mesyuarat, cth. "JTICTNS Bil. 1/2027".</p>
                    </div>

                    <div class="space-y-2.5">
                        <label @class(['flex items-center justify-between gap-3 px-3.5 py-3 rounded-xl border cursor-pointer', 'bg-amber-50 border-amber-200' => $accepts_applications, 'bg-[#f7faf8] border-[#e2ece6]' => ! $accepts_applications])>
                            <span>
                                <span class="block text-sm font-extrabold text-slate-900">Terima permohonan projek</span>
                                <span class="block text-xs text-slate-500">Mesyuarat ini mempunyai tempoh permohonan dan dipilih oleh pemohon (cth. JTICT).</span>
                            </span>
                            <span class="relative shrink-0">
                                <input type="checkbox" role="switch" wire:model.live="accepts_applications" class="peer sr-only">
                                <span aria-hidden="true" class="{{ $switchTrack }}"></span>
                                <span aria-hidden="true" class="{{ $switchKnob }}"></span>
                            </span>
                        </label>
                        <label class="flex items-center justify-between gap-3 px-3.5 py-3 rounded-xl bg-[#f7faf8] border border-[#e2ece6] cursor-pointer">
                            <span>
                                <span class="block text-sm font-extrabold text-slate-900">Aktif</span>
                                <span class="block text-xs text-slate-500">Boleh dipilih semasa mendaftar mesyuarat baharu</span>
                            </span>
                            <span class="relative shrink-0">
                                <input type="checkbox" role="switch" wire:model.live="is_active" class="peer sr-only">
                                <span aria-hidden="true" class="{{ $switchTrack }}"></span>
                                <span aria-hidden="true" class="{{ $switchKnob }}"></span>
                            </span>
                        </label>
                    </div>

                    @if ($warnings)
                        <div role="note" class="flex gap-2.5 px-3.5 py-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-[13px] leading-relaxed">
                            <svg aria-hidden="true" class="w-[18px] h-[18px] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 2 21h20L12 3Z" /><path d="M12 10v4M12 17h.01" /></svg>
                            <span>{{ implode(' ', $warnings) }}</span>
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
            <div role="dialog" aria-modal="true" aria-labelledby="tajuk-padam-nama" class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
                <div class="px-[22px] py-5 flex items-start gap-3">
                    <span aria-hidden="true" class="w-10 h-10 shrink-0 rounded-full bg-red-100 text-red-700 flex items-center justify-center">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4h6v3" /></svg>
                    </span>
                    <div>
                        <h2 id="tajuk-padam-nama" class="text-lg font-black text-slate-900">Padam nama mesyuarat?</h2>
                        <p class="mt-1 text-sm leading-relaxed text-slate-600"><span class="font-bold text-slate-900">{{ $deleting->code }} · {{ $deleting->name }}</span> akan dipadam dan tidak lagi dipaparkan dalam borang Daftar Mesyuarat.</p>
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
