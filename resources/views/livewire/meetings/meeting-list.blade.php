{{-- Senarai Mesyuarat (reka bentuk diluluskan 14/12/2026). Tema Urus Setia: hijau #0c2a1f dan amber. --}}
@php
    $focus = 'focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400';
    $tabs = ['' => 'Semua', '1' => 'Aktif', '0' => 'Tidak aktif'];
    $input = 'h-10 rounded-xl border-[#cfe0d6] text-sm focus:border-green-700 focus:ring-green-700/20';
    $filtered = $search !== '' || $meetingNameId !== '' || $meetingYearId !== '';
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3.5">
        <div>
            <nav aria-label="Laluan" class="text-[13px] font-semibold text-slate-500">
                <a href="{{ route('dashboard') }}" class="text-green-900 hover:text-green-950">Papan Pemuka</a> <span aria-hidden="true">/</span> Mesyuarat <span aria-hidden="true">/</span> Senarai Mesyuarat
            </nav>
            <h1 class="mt-1.5 text-[26px] font-black tracking-tight text-slate-900">Senarai Mesyuarat</h1>
            <p class="mt-1 text-sm text-slate-600">Mesyuarat JTICT dan JPICT yang didaftarkan oleh Urus Setia, terkini di atas.</p>
        </div>
        <a href="{{ route('meetings.create') }}" class="inline-flex items-center gap-2 min-h-11 px-[18px] rounded-xl bg-green-800 hover:bg-green-900 text-white text-sm font-extrabold transition {{ $focus }}">
            <svg aria-hidden="true" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 5v14M5 12h14" /></svg>Daftar Mesyuarat
        </a>
    </div>

    @foreach (['message' => 'bg-emerald-50 border-emerald-200 text-emerald-800', 'error' => 'bg-red-50 border-red-200 text-red-800'] as $key => $class)
        @if (session()->has($key))
            <div role="{{ $key === 'message' ? 'status' : 'alert' }}" class="px-4 py-3 rounded-xl border text-sm font-semibold {{ $class }}">{{ session($key) }}</div>
        @endif
    @endforeach

    {{-- Jalur: tempoh permohonan JTICT semasa --}}
    @if ($current)
        @php
            $open = $current['meeting'];
        @endphp
        <section aria-label="Tempoh permohonan JTICT semasa" class="flex flex-wrap items-center gap-[18px] px-5 py-4 rounded-2xl bg-[#0c2a1f] text-white">
            <span class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-amber-400 text-[#0c2a1f] text-xs font-black"><span aria-hidden="true" class="w-2 h-2 rounded-full bg-[#0c2a1f]"></span>Permohonan dibuka</span>
            <div class="min-w-[260px]">
                <p class="text-[17px] font-black">{{ $open->label() }}</p>
                <p class="text-[13px] text-[#a7c4b5]">Mesyuarat {{ $open->meeting_date?->format('d/m/Y') ?? '-' }}, {{ $open->meetingTimeLabel() }} · {{ $open->venue ?? '-' }}</p>
            </div>
            <div class="flex-[1_1_280px] space-y-1.5">
                <p class="flex justify-between text-[13px] font-bold tabular-nums">
                    <span>{{ $open->submission_opens_at->format('d/m/Y') }} – {{ $open->submission_closes_at->format('d/m/Y') }}</span>
                    <span class="text-amber-400">{{ $current['daysLeft'] > 0 ? $current['daysLeft'] . ' hari lagi' : 'Hari terakhir' }}</span>
                </p>
                <div aria-hidden="true" class="h-2 rounded-full bg-white/15 overflow-hidden"><div class="h-full rounded-full bg-amber-400" style="width: {{ $current['percent'] }}%"></div></div>
            </div>
            <div class="text-right">
                <p class="text-2xl font-black tabular-nums leading-none">{{ number_format($current['applications']) }}</p>
                <p class="text-xs text-[#a7c4b5]">permohonan diterima</p>
            </div>
        </section>
    @endif

    <section aria-label="Senarai mesyuarat" class="bg-white rounded-2xl border border-slate-200">
        <div class="flex flex-wrap items-center justify-between gap-3 px-3.5 border-b border-[#edf2ef]">
            <div role="tablist" aria-label="Status mesyuarat" class="flex gap-1 overflow-x-auto">
                @foreach ($tabs as $value => $tabLabel)
                    <button type="button" role="tab" aria-selected="{{ $status === (string) $value ? 'true' : 'false' }}" wire:click="setStatusFilter('{{ $value }}')"
                        @class(['inline-flex items-center gap-2 min-h-12 px-3 border-b-[3px] text-sm font-extrabold whitespace-nowrap transition', $focus, 'border-green-800 text-[#0c2a1f]' => $status === (string) $value, 'border-transparent text-slate-500 hover:text-slate-800' => $status !== (string) $value])>
                        {{ $tabLabel }}
                        <span @class(['px-2 rounded-full text-xs tabular-nums', 'bg-green-800 text-white' => $status === (string) $value, 'bg-[#e8f3ec] text-green-900' => $status !== (string) $value])>{{ number_format($counts[$value]) }}</span>
                    </button>
                @endforeach
            </div>
            <div class="flex flex-wrap items-center gap-2 my-1.5">
                <label>
                    <span class="sr-only">Tapis nama mesyuarat</span>
                    <select wire:model.live="meetingNameId" class="pr-9 font-semibold {{ $input }}">
                        <option value="">Semua mesyuarat</option>
                        @foreach ($meetingNames as $meetingName)
                            <option value="{{ $meetingName->id }}">{{ $meetingName->code }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span class="sr-only">Tapis tahun</span>
                    <select wire:model.live="meetingYearId" class="pr-9 font-semibold {{ $input }}">
                        <option value="">Semua tahun</option>
                        @foreach ($meetingYears as $meetingYear)
                            <option value="{{ $meetingYear->id }}">{{ $meetingYear->year }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="relative w-full sm:w-[220px]">
                    <span class="sr-only">Cari tempat</span>
                    <svg aria-hidden="true" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></svg>
                    <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari tempat" class="w-full pl-9 {{ $input }}">
                </label>
                @if ($filtered)
                    <button type="button" wire:click="resetFilters" class="min-h-10 px-2.5 rounded-[10px] text-[13px] font-extrabold text-green-900 underline hover:text-green-950 {{ $focus }}">Set semula</button>
                @endif
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1120px] text-sm">
                <thead class="bg-[#f7faf8] text-xs text-slate-600 text-left">
                    <tr>
                        <th scope="col" class="px-[18px] py-2.5 font-extrabold">Mesyuarat</th>
                        <th scope="col" class="px-[18px] py-2.5 font-extrabold">Tarikh &amp; masa</th>
                        <th scope="col" class="px-[18px] py-2.5 font-extrabold">Tempat</th>
                        <th scope="col" class="px-[18px] py-2.5 font-extrabold">Tempoh permohonan</th>
                        <th scope="col" class="px-[18px] py-2.5 font-extrabold text-right">Permohonan</th>
                        <th scope="col" class="px-[18px] py-2.5 font-extrabold">Minit</th>
                        <th scope="col" class="px-[18px] py-2.5 font-extrabold">Status</th>
                        <th scope="col" class="px-[18px] py-2.5 font-extrabold text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($meetings as $meeting)
                        @php
                            $isJtict = $meeting->isJtict();
                            $hasWindow = $isJtict && $meeting->submission_opens_at && $meeting->submission_closes_at;
                            $isOpen = $meeting->isAcceptingApplicationsToday();
                            $notYetOpen = $hasWindow && ! $isOpen && $meeting->submission_opens_at->gt(today());
                            $when = match (true) {
                                $meeting->meeting_date === null => null,
                                $meeting->meeting_date->isToday() => ['Hari ini', 'text-amber-700'],
                                $meeting->meeting_date->gt(today()) => ['Akan datang', 'text-amber-700'],
                                default => ['Telah berlangsung', 'text-slate-500'],
                            };
                            $locked = isset($linked[$meeting->id]);
                            $count = $meeting->applications_count;
                        @endphp
                        <tr wire:key="meeting-{{ $meeting->uuid }}" @class(['border-t border-[#f0f4f2]', 'bg-amber-50' => $isOpen])>
                            <td class="px-[18px] py-3">
                                <span class="flex flex-wrap items-center gap-2">
                                    <span @class(['font-black', 'text-slate-900' => $meeting->is_active, 'text-slate-500' => ! $meeting->is_active])>{{ $meeting->label() }}</span>
                                    <span @class(['px-[7px] py-px rounded-md text-[11px] font-extrabold', 'bg-[#e8f3ec] text-green-900' => $isJtict, 'bg-slate-100 text-slate-600' => ! $isJtict])>{{ $isJtict ? 'Terima permohonan' : 'Pemandu' }}</span>
                                </span>
                                <span class="block mt-0.5 text-xs text-slate-500">{{ $meeting->meetingName?->name }}</span>
                            </td>
                            <td class="px-[18px] py-3 whitespace-nowrap">
                                <span class="block font-bold tabular-nums">{{ $meeting->meeting_date?->format('d/m/Y') ?? '-' }}</span>
                                <span class="text-xs text-slate-500">{{ $meeting->meetingTimeLabel() }}@if ($when) · <span class="font-bold {{ $when[1] }}">{{ $when[0] }}</span>@endif</span>
                            </td>
                            <td class="px-[18px] py-3 text-slate-700 max-w-[220px]">{{ $meeting->venue ?? '-' }}</td>
                            <td class="px-[18px] py-3 whitespace-nowrap">
                                @if ($hasWindow)
                                    <span class="block text-[13px] tabular-nums text-slate-700">{{ $meeting->submission_opens_at->format('d/m/Y') }} – {{ $meeting->submission_closes_at->format('d/m/Y') }}</span>
                                    <span @class(['inline-block mt-[3px] px-2 py-px rounded-full text-[11px] font-extrabold', 'bg-amber-200 text-amber-900' => $isOpen, 'bg-slate-100 text-slate-500' => ! $isOpen])>{{ $isOpen ? 'Dibuka' : ($notYetOpen ? 'Belum dibuka' : 'Ditutup') }}</span>
                                @elseif ($isJtict)
                                    <span class="text-[13px] text-slate-400">Belum ditetapkan</span>
                                @else
                                    <span class="text-[13px] text-slate-400">Tidak menerima permohonan</span>
                                @endif
                            </td>
                            <td @class(['px-[18px] py-3 text-right font-bold tabular-nums', 'text-slate-900' => $isJtict && $count, 'text-slate-400' => ! ($isJtict && $count)])>{{ $isJtict ? number_format($count) : '–' }}</td>
                            <td class="px-[18px] py-3 whitespace-nowrap">
                                @if ($meeting->hasMinutes())
                                    <a href="{{ route('meetings.minutes', $meeting->uuid) }}" target="_blank" class="inline-flex items-center gap-1.5 text-[13px] font-extrabold text-green-900 hover:text-green-950 {{ $focus }}">
                                        <svg aria-hidden="true" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z" /><path d="M14 3v5h5" /></svg>Lihat minit
                                    </a>
                                @else
                                    <span class="text-[13px] text-slate-400">Belum dimuat naik</span>
                                @endif
                            </td>
                            <td class="px-[18px] py-3">
                                <span @class(['inline-block px-2.5 py-0.5 rounded-full text-xs font-extrabold', 'bg-green-100 text-green-800' => $meeting->is_active, 'bg-slate-200 text-slate-700' => ! $meeting->is_active])>{{ $meeting->is_active ? 'Aktif' : 'Tidak aktif' }}</span>
                            </td>
                            <td class="px-[18px] py-3 text-right whitespace-nowrap">
                                <span class="relative inline-flex gap-1.5" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
                                    <a href="{{ route('meetings.edit', $meeting->uuid) }}" class="inline-flex items-center min-h-9 px-3 rounded-[10px] border border-[#bbd7c6] bg-white text-[13px] font-extrabold text-green-900 hover:bg-[#e8f3ec] {{ $focus }}">Kemaskini</a>
                                    <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-label="Tindakan lain bagi {{ $meeting->label() }}"
                                        class="w-9 h-9 rounded-[10px] border border-[#bbd7c6] bg-white text-green-900 hover:bg-[#e8f3ec] inline-flex items-center justify-center {{ $focus }}" x-bind:class="open && 'bg-[#e8f3ec]'">
                                        <svg aria-hidden="true" class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><circle cx="5" cy="12" r="2" /><circle cx="12" cy="12" r="2" /><circle cx="19" cy="12" r="2" /></svg>
                                    </button>
                                    <span x-cloak x-show="open" x-transition.opacity class="absolute z-20 top-11 right-0 w-[300px] p-1.5 bg-white border border-slate-200 rounded-xl shadow-lg flex flex-col text-left whitespace-normal" style="display: none">
                                        <button type="button" x-on:click="open = false" wire:click="confirmDelete('{{ $meeting->uuid }}')" @disabled($locked) class="px-3 py-2.5 rounded-lg text-left enabled:hover:bg-red-50 disabled:cursor-not-allowed {{ $focus }}">
                                            <span @class(['block text-sm font-bold', 'text-slate-400' => $locked, 'text-red-700' => ! $locked])>Padam mesyuarat</span>
                                            <span class="block text-xs text-slate-500">{{ $locked ? ($count ? "Mempunyai {$count} permohonan projek; tetapkan Tidak Aktif dalam Kemaskini" : 'Mempunyai permohonan projek; tetapkan Tidak Aktif dalam Kemaskini') : 'Tiada permohonan projek dikaitkan' }}</span>
                                        </button>
                                    </span>
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-[18px] py-12 text-center text-slate-500">Tiada mesyuarat sepadan dengan carian atau penapis.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-[18px] py-3 flex flex-wrap items-center justify-between gap-2.5 border-t border-[#edf2ef] text-[13px] text-slate-600">
            <span>Memaparkan <strong class="text-slate-900">{{ $meetings->total() ? ($meetings->hasPages() ? $meetings->firstItem() . '–' . $meetings->lastItem() . ' daripada ' . number_format($meetings->total()) : number_format($meetings->total())) : 0 }}</strong> mesyuarat</span>
            <span class="flex flex-wrap items-center gap-3">
                <span>Tetapan nama, bilangan dan tahun: <a href="{{ route('meetings.names') }}" class="font-bold text-green-900 hover:text-green-950 {{ $focus }}">Selenggara Mesyuarat</a></span>
                @if ($meetings->hasPages())
                    <span class="flex gap-1.5">
                        <button type="button" wire:click="previousPage" @disabled($meetings->onFirstPage()) class="min-h-9 px-3 rounded-[10px] border border-[#bbd7c6] bg-white font-extrabold text-green-900 hover:bg-[#e8f3ec] disabled:bg-slate-50 disabled:text-slate-400 disabled:border-slate-200 disabled:cursor-not-allowed {{ $focus }}">‹ Sebelum</button>
                        <button type="button" wire:click="nextPage" @disabled(! $meetings->hasMorePages()) class="min-h-9 px-3 rounded-[10px] border border-[#bbd7c6] bg-white font-extrabold text-green-900 hover:bg-[#e8f3ec] disabled:bg-slate-50 disabled:text-slate-400 disabled:border-slate-200 disabled:cursor-not-allowed {{ $focus }}">Seterusnya ›</button>
                    </span>
                @endif
            </span>
        </div>
    </section>

    {{-- Dialog padam --}}
    @if ($deleting)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm" wire:key="delete-{{ $deleting->uuid }}" x-data x-on:keydown.escape.window="$wire.cancelDelete()">
            <div role="dialog" aria-modal="true" aria-labelledby="tajuk-padam-mesyuarat" class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
                <div class="px-[22px] py-5 flex items-start gap-3">
                    <span aria-hidden="true" class="w-10 h-10 shrink-0 rounded-full bg-red-100 text-red-700 flex items-center justify-center">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4h6v3" /></svg>
                    </span>
                    <div>
                        <h2 id="tajuk-padam-mesyuarat" class="text-lg font-black text-slate-900">Padam mesyuarat?</h2>
                        <p class="mt-1 text-sm leading-relaxed text-slate-600"><span class="font-bold text-slate-900">{{ $deleting->label() }}</span>{{ $deleting->meeting_date ? ' (' . $deleting->meeting_date->format('d/m/Y') . ')' : '' }} akan dipadam dan tidak lagi dipaparkan dalam senarai ini.</p>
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
