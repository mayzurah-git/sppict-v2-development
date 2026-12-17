{{-- Selenggara Bilangan Mesyuarat (reka bentuk diluluskan 14/12/2026). Tema Urus Setia: hijau #0c2a1f dan amber. --}}
@php
    $focus = 'focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400';
    $tabs = ['' => 'Semua', 'active' => 'Aktif', 'inactive' => 'Tidak aktif'];
    $menuItem = 'px-3 py-2.5 rounded-lg text-left ' . $focus;
    $input = 'rounded-xl border-[#cfe0d6] text-sm focus:border-green-700 focus:ring-green-700/20';
    $switchTrack = 'block w-12 h-7 rounded-full bg-slate-300 transition peer-checked:bg-green-800 peer-focus-visible:ring-2 peer-focus-visible:ring-amber-400';
    $switchKnob = 'absolute top-[3px] left-[3px] w-[22px] h-[22px] rounded-full bg-white shadow transition peer-checked:translate-x-5';
    $canAddNext = $next <= 99;
    $warnings = [];
    if ($editing && $editing->meetings_count && $typed && $typed !== $editing->number && ! $duplicate) {
        $warnings[] = "{$editing->meetings_count} mesyuarat sedia ada akan dipaparkan sebagai Bil. {$typed} (bukan lagi Bil. {$editing->number}).";
    }
    if ($editing && $editing->is_active && ! $is_active) {
        $warnings[] = 'Bilangan ini tidak lagi boleh dipilih untuk mesyuarat baharu.' . ($editing->meetings_count ? " {$editing->meetings_count} mesyuarat sedia ada kekal." : '');
    }
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3.5">
        <div>
            <nav aria-label="Laluan" class="text-[13px] font-semibold text-slate-500">
                <a href="{{ route('dashboard') }}" class="text-green-900 hover:text-green-950">Papan Pemuka</a> <span aria-hidden="true">/</span> Mesyuarat <span aria-hidden="true">/</span> Selenggara Bilangan Mesyuarat
            </nav>
            <h1 class="mt-1.5 text-[26px] font-black tracking-tight text-slate-900">Bilangan Mesyuarat</h1>
            <p class="mt-1 text-sm text-slate-600">Bilangan yang boleh dipilih semasa mendaftar mesyuarat, dipaparkan sebagai "Bil. 1", "Bil. 2" dan seterusnya.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <nav aria-label="Selenggara mesyuarat" class="inline-flex gap-0.5 p-1 rounded-xl bg-[#e8f3ec] text-[13px] font-extrabold">
                <a href="{{ route('meetings.names') }}" class="px-3 py-2 rounded-[9px] text-green-900 hover:bg-white/60 {{ $focus }}">Nama</a>
                <a href="{{ route('meetings.numbers') }}" aria-current="page" class="px-3 py-2 rounded-[9px] bg-white text-[#0c2a1f] shadow-sm {{ $focus }}">Bilangan</a>
                <a href="{{ route('meetings.years') }}" class="px-3 py-2 rounded-[9px] text-green-900 hover:bg-white/60 {{ $focus }}">Tahun</a>
            </nav>
            <button type="button" wire:click="openModal" class="inline-flex items-center gap-2 min-h-11 px-[18px] rounded-xl bg-green-800 hover:bg-green-900 text-white text-sm font-extrabold transition {{ $focus }}">
                <svg aria-hidden="true" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 5v14M5 12h14" /></svg>Tambah Bilangan
            </button>
        </div>
    </div>

    @foreach (['message' => 'bg-emerald-50 border-emerald-200 text-emerald-800', 'error' => 'bg-red-50 border-red-200 text-red-800'] as $key => $class)
        @if (session()->has($key))
            <div role="{{ $key === 'message' ? 'status' : 'alert' }}" class="px-4 py-3 rounded-xl border text-sm font-semibold {{ $class }}">{{ session($key) }}</div>
        @endif
    @endforeach

    <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_320px] gap-[18px] items-start">
        <section aria-label="Senarai bilangan mesyuarat" class="bg-white rounded-2xl border border-slate-200 min-w-0">
            <div class="flex flex-wrap items-center justify-between gap-3 px-3.5 border-b border-[#edf2ef]">
                <div role="tablist" aria-label="Status bilangan mesyuarat" class="flex gap-1 overflow-x-auto">
                    @foreach ($tabs as $value => $tabLabel)
                        <button type="button" role="tab" aria-selected="{{ $statusFilter === $value ? 'true' : 'false' }}" wire:click="setStatusFilter('{{ $value }}')"
                            @class(['inline-flex items-center gap-2 min-h-12 px-3 border-b-[3px] text-sm font-extrabold whitespace-nowrap transition', $focus, 'border-green-800 text-[#0c2a1f]' => $statusFilter === $value, 'border-transparent text-slate-500 hover:text-slate-800' => $statusFilter !== $value])>
                            {{ $tabLabel }}
                            <span @class(['px-2 rounded-full text-xs tabular-nums', 'bg-green-800 text-white' => $statusFilter === $value, 'bg-[#e8f3ec] text-green-900' => $statusFilter !== $value])>{{ number_format($counts[$value]) }}</span>
                        </button>
                    @endforeach
                </div>
                <span class="py-1.5 text-[13px] text-slate-600">Disusun ikut bilangan</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-sm">
                    <thead class="bg-[#f7faf8] text-xs text-slate-600 text-left">
                        <tr>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold">Bilangan</th>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold">Mesyuarat didaftarkan</th>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold">Digunakan oleh</th>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold">Status</th>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold text-right">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($meetingNumbers as $meetingNumber)
                            @php
                                $used = $meetingNumber->meetings_count;
                                $locked = $meetingNumber->all_meetings_count > 0;
                                $last = $usage[$meetingNumber->id]['latest'] ?? null;
                                $names = $usage[$meetingNumber->id]['names'] ?? collect();
                            @endphp
                            <tr wire:key="meeting-number-{{ $meetingNumber->uuid }}" class="border-t border-[#f0f4f2]">
                                <td class="px-[18px] py-3">
                                    <span class="inline-flex items-center gap-2.5">
                                        <span aria-hidden="true" @class(['w-9 h-9 rounded-[10px] inline-flex items-center justify-center text-[15px] font-black tabular-nums', 'bg-[#e8f3ec] text-green-900' => $meetingNumber->is_active, 'bg-slate-100 text-slate-500' => ! $meetingNumber->is_active])>{{ $meetingNumber->number }}</span>
                                        <span @class(['font-extrabold', 'text-slate-900' => $meetingNumber->is_active, 'text-slate-500' => ! $meetingNumber->is_active])>{{ $meetingNumber->label() }}</span>
                                    </span>
                                </td>
                                <td class="px-[18px] py-3 leading-snug">
                                    <span @class(['block font-extrabold tabular-nums', 'text-slate-900' => $used, 'text-slate-400' => ! $used])>{{ $used ? number_format($used) . ' mesyuarat' : 'Tiada mesyuarat' }}</span>
                                    <span class="text-xs text-slate-500">{{ $last ? 'Terkini: ' . $last->meetingName?->code . ' ' . $last->seriesLabel() . ($last->meeting_date ? ' (' . $last->meeting_date->format('d/m/Y') . ')' : '') : 'Belum digunakan' }}</span>
                                </td>
                                <td class="px-[18px] py-3">
                                    @if ($names->isNotEmpty())
                                        <span class="inline-flex flex-wrap gap-1">
                                            @foreach ($names as $code)
                                                <span class="px-2 py-0.5 rounded-[7px] bg-[#e8f3ec] text-green-900 font-mono text-xs font-bold">{{ $code }}</span>
                                            @endforeach
                                        </span>
                                    @else
                                        <span class="text-[13px] text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="px-[18px] py-3">
                                    <span @class(['inline-block px-2.5 py-0.5 rounded-full text-xs font-extrabold', 'bg-green-100 text-green-800' => $meetingNumber->is_active, 'bg-slate-200 text-slate-700' => ! $meetingNumber->is_active])>{{ $meetingNumber->is_active ? 'Aktif' : 'Tidak aktif' }}</span>
                                </td>
                                <td class="px-[18px] py-3 text-right whitespace-nowrap">
                                    <span class="relative inline-flex gap-1.5" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
                                        <button type="button" wire:click="openModal('{{ $meetingNumber->uuid }}')" class="min-h-9 px-3 rounded-[10px] border border-[#bbd7c6] bg-white text-[13px] font-extrabold text-green-900 hover:bg-[#e8f3ec] {{ $focus }}">Kemaskini</button>
                                        <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-label="Tindakan lain bagi {{ $meetingNumber->label() }}"
                                            class="w-9 h-9 rounded-[10px] border border-[#bbd7c6] bg-white text-green-900 hover:bg-[#e8f3ec] inline-flex items-center justify-center {{ $focus }}" x-bind:class="open && 'bg-[#e8f3ec]'">
                                            <svg aria-hidden="true" class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><circle cx="5" cy="12" r="2" /><circle cx="12" cy="12" r="2" /><circle cx="19" cy="12" r="2" /></svg>
                                        </button>
                                        <span x-cloak x-show="open" x-transition.opacity class="absolute z-20 top-11 right-0 w-[290px] p-1.5 bg-white border border-slate-200 rounded-xl shadow-lg flex flex-col text-left whitespace-normal" style="display: none">
                                            @if ($meetingNumber->is_active)
                                                <button type="button" x-on:click="open = false" wire:click="setStatus('{{ $meetingNumber->uuid }}', false)" class="{{ $menuItem }} hover:bg-red-50">
                                                    <span class="block text-sm font-bold text-red-700">Nyahaktif bilangan</span>
                                                    <span class="block text-xs text-slate-500">{{ 'Tidak boleh dipilih untuk mesyuarat baharu' . ($used ? "; {$used} mesyuarat sedia ada kekal" : '') }}</span>
                                                </button>
                                            @else
                                                <button type="button" x-on:click="open = false" wire:click="setStatus('{{ $meetingNumber->uuid }}', true)" class="{{ $menuItem }} hover:bg-emerald-50">
                                                    <span class="block text-sm font-bold text-emerald-700">Aktifkan bilangan</span>
                                                    <span class="block text-xs text-slate-500">Boleh dipilih semula dalam borang Daftar Mesyuarat</span>
                                                </button>
                                            @endif
                                            <button type="button" x-on:click="open = false" wire:click="confirmDelete('{{ $meetingNumber->uuid }}')" @disabled($locked) class="{{ $menuItem }} enabled:hover:bg-red-50 disabled:cursor-not-allowed">
                                                <span @class(['block text-sm font-bold', 'text-slate-400' => $locked, 'text-red-700' => ! $locked])>Padam bilangan</span>
                                                <span class="block text-xs text-slate-500">{{ $locked ? ($used ? "Digunakan oleh {$used} mesyuarat; nyahaktif sahaja" : 'Masih dirujuk oleh mesyuarat yang dipadam; nyahaktif sahaja') : 'Belum digunakan oleh mana-mana mesyuarat' }}</span>
                                            </button>
                                        </span>
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-[18px] py-12 text-center text-slate-500">Tiada bilangan mesyuarat dalam tab ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($meetingNumbers->total() > 0)
                <div class="px-[18px] py-3 flex flex-wrap items-center justify-between gap-2.5 border-t border-[#edf2ef] text-[13px] text-slate-600">
                    <span>Memaparkan <strong class="text-slate-900">{{ $meetingNumbers->hasPages() ? $meetingNumbers->firstItem() . '–' . $meetingNumbers->lastItem() . ' daripada ' . number_format($meetingNumbers->total()) : number_format($meetingNumbers->total()) }}</strong> bilangan mesyuarat</span>
                    @if ($meetingNumbers->hasPages())
                        <span class="flex gap-1.5">
                            <button type="button" wire:click="previousPage" @disabled($meetingNumbers->onFirstPage()) class="min-h-9 px-3 rounded-[10px] border border-[#bbd7c6] bg-white font-extrabold text-green-900 hover:bg-[#e8f3ec] disabled:bg-slate-50 disabled:text-slate-400 disabled:border-slate-200 disabled:cursor-not-allowed {{ $focus }}">‹ Sebelum</button>
                            <button type="button" wire:click="nextPage" @disabled(! $meetingNumbers->hasMorePages()) class="min-h-9 px-3 rounded-[10px] border border-[#bbd7c6] bg-white font-extrabold text-green-900 hover:bg-[#e8f3ec] disabled:bg-slate-50 disabled:text-slate-400 disabled:border-slate-200 disabled:cursor-not-allowed {{ $focus }}">Seterusnya ›</button>
                        </span>
                    @endif
                </div>
            @endif
        </section>

        <aside class="space-y-[18px]">
            {{-- Bilangan seterusnya --}}
            <section aria-labelledby="tajuk-seterusnya" class="rounded-2xl bg-[#0c2a1f] text-white px-[18px] py-4 space-y-2.5">
                <h2 id="tajuk-seterusnya" class="text-[13px] font-extrabold text-[#a7c4b5]">Bilangan seterusnya</h2>
                @if ($canAddNext)
                    <p class="text-[34px] leading-none font-black tabular-nums">Bil. {{ $next }}</p>
                    <p class="text-xs leading-relaxed text-[#d1e7dc]">Diisi secara automatik apabila menambah bilangan baharu (bilangan tertinggi + 1, termasuk yang telah dipadam).</p>
                    <button type="button" wire:click="openModal" class="w-full min-h-10 rounded-[10px] bg-amber-400 hover:bg-amber-300 text-[#0c2a1f] text-sm font-extrabold focus:outline-none focus-visible:ring-2 focus-visible:ring-white">Tambah Bil. {{ $next }}</button>
                @else
                    <p class="text-sm leading-relaxed text-[#d1e7dc]">Bilangan maksimum (Bil. 99) telah dicapai.</p>
                @endif
            </section>

            {{-- Pratonton borang Daftar Mesyuarat --}}
            <section aria-labelledby="tajuk-pratonton" class="bg-white rounded-2xl border border-slate-200 px-[18px] py-4 space-y-3">
                <div>
                    <h2 id="tajuk-pratonton" class="text-[15px] font-black text-slate-900">Pratonton dalam borang</h2>
                    <p class="mt-1 text-xs text-slate-500">Pilihan "Bilangan" dalam borang Daftar Mesyuarat: aktif sahaja, ikut nombor.</p>
                </div>
                @if ($preview->isNotEmpty())
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($preview as $number)
                            <span class="min-w-[54px] px-2.5 py-2 rounded-[10px] border border-[#cfe0d6] text-center text-[13px] font-extrabold tabular-nums text-slate-900">Bil. {{ $number }}</span>
                        @endforeach
                    </div>
                @else
                    <p class="text-[13px] text-slate-500">Tiada bilangan aktif. Mesyuarat baharu tidak dapat didaftarkan.</p>
                @endif
                @if ($inactiveTotal)
                    <p class="text-xs text-slate-500">{{ $inactiveTotal }} bilangan tidak aktif tidak dipaparkan dalam borang.</p>
                @endif
            </section>
        </aside>
    </div>

    {{-- Modal Tambah / Kemaskini (di tengah) --}}
    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm" x-data x-on:keydown.escape.window="$wire.closeModal()">
            <div role="dialog" aria-modal="true" aria-labelledby="tajuk-bilangan-mesyuarat" class="bg-white rounded-2xl shadow-xl w-full max-w-[480px] max-h-[90vh] flex flex-col overflow-hidden">
                <div class="px-6 py-5 flex items-start justify-between gap-3 border-b border-[#edf2ef]">
                    <h2 id="tajuk-bilangan-mesyuarat" class="text-xl font-black text-slate-900">{{ $meetingNumberUuid ? 'Kemaskini Bilangan Mesyuarat' : 'Tambah Bilangan Mesyuarat' }}</h2>
                    <button type="button" wire:click="closeModal" aria-label="Tutup" class="w-10 h-10 shrink-0 rounded-[10px] bg-slate-100 hover:bg-slate-200 text-slate-700 text-xl leading-none {{ $focus }}">×</button>
                </div>

                <div class="flex-1 overflow-y-auto px-6 py-5 space-y-4">
                    <div>
                        <div class="grid grid-cols-[140px_minmax(0,1fr)] gap-3.5 items-end">
                            <div>
                                <label for="meeting-number" class="block text-[13px] font-bold text-slate-700">Bilangan <span class="text-red-600" aria-hidden="true">*</span></label>
                                <input id="meeting-number" type="number" min="1" max="99" wire:model.live.debounce.300ms="number" required aria-describedby="meeting-number-hint"
                                    aria-invalid="{{ $duplicate || $errors->has('number') ? 'true' : 'false' }}"
                                    @class(['mt-1.5 block w-full h-11 text-lg font-extrabold tabular-nums', $input, '!border-red-600' => $duplicate || $errors->has('number')])>
                            </div>
                            <div class="px-3 py-2.5 rounded-xl bg-[#f7faf8] border border-[#e2ece6]">
                                <span class="block text-xs font-bold text-slate-500">Dipaparkan sebagai</span>
                                <span class="block text-sm font-black text-slate-900">{{ $sample }}</span>
                            </div>
                        </div>
                        @error('number')
                            <span class="text-red-600 text-[13px] font-bold block mt-1.5">{{ $message }}</span>
                        @else
                            @if ($duplicate)
                                <span class="text-red-600 text-[13px] font-bold block mt-1.5">Bilangan Mesyuarat ini telah wujud.</span>
                            @endif
                        @enderror
                        <p id="meeting-number-hint" class="mt-1.5 text-xs text-slate-500">Nombor 1 hingga 99 dan mesti unik.</p>
                    </div>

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
            <div role="dialog" aria-modal="true" aria-labelledby="tajuk-padam-bilangan" class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
                <div class="px-[22px] py-5 flex items-start gap-3">
                    <span aria-hidden="true" class="w-10 h-10 shrink-0 rounded-full bg-red-100 text-red-700 flex items-center justify-center">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4h6v3" /></svg>
                    </span>
                    <div>
                        <h2 id="tajuk-padam-bilangan" class="text-lg font-black text-slate-900">Padam bilangan mesyuarat?</h2>
                        <p class="mt-1 text-sm leading-relaxed text-slate-600"><span class="font-bold text-slate-900">{{ $deleting->label() }}</span> akan dipadam dan tidak lagi dipaparkan dalam borang Daftar Mesyuarat. Nombor ini tidak akan dicadangkan semula sebagai bilangan seterusnya.</p>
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
