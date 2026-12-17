{{-- Keputusan Pra JTICT (reka bentuk diluluskan 15/12/2026). Tema Urus Setia: hijau #0c2a1f dan amber. --}}
@php
    $focus = 'focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400';
    $input = 'h-10 rounded-xl border-[#cfe0d6] text-sm focus:border-green-700 focus:ring-green-700/20';
    $cols = min($tiles->count(), 3);
    [$listTitle, $listHint] = $selectedTile
        ? [$selectedTile['meeting']->label(), $selectedTile['blocker'] ? 'Mesyuarat tidak sah untuk Diterima: pilih Ditolak dengan Pindaan atau Ditolak.' : 'Permohonan untuk mesyuarat ini boleh Diterima.']
        : ['Menunggu keputusan Pra JTICT', 'Rekod keputusan di halaman permohonan selepas meneliti maklumat dan dokumen.'];
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-[18px]">
    <div class="flex flex-wrap items-end justify-between gap-3.5">
        <div>
            <nav aria-label="Laluan" class="text-[13px] font-semibold text-slate-500">
                <a href="{{ route('dashboard') }}" class="text-green-900 hover:text-green-950">Papan Pemuka</a> <span aria-hidden="true">/</span> Permohonan <span aria-hidden="true">/</span> Keputusan Pra JTICT
            </nav>
            <h1 class="mt-1.5 text-[26px] font-black tracking-tight text-slate-900">Keputusan Pra JTICT</h1>
            <p class="mt-1 text-sm text-slate-600">Permohonan yang telah disahkan Lengkap dan menunggu keputusan Pra JTICT, mengikut Mesyuarat JTICT sasaran.</p>
        </div>
        <a href="{{ route('applications.all') }}" class="inline-flex items-center min-h-10 px-3.5 rounded-xl border border-[#bbd7c6] bg-white text-green-900 text-[13px] font-extrabold hover:bg-[#e8f3ec] transition {{ $focus }}">Senarai Permohonan</a>
    </div>

    {{-- Kad mengikut Mesyuarat JTICT sasaran --}}
    <section aria-labelledby="tajuk-mesyuarat" class="bg-white rounded-2xl border border-slate-200 px-4 py-3.5 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2.5">
            <h2 id="tajuk-mesyuarat" class="text-[15px] font-black text-slate-900">Mengikut Mesyuarat JTICT sasaran</h2>
            <span class="flex flex-wrap gap-3.5 text-xs text-slate-600">
                <span class="inline-flex items-center gap-1.5"><span aria-hidden="true" class="w-2.5 h-2.5 rounded-[3px] bg-green-600"></span>Diterima dibenarkan</span>
                <span class="inline-flex items-center gap-1.5"><span aria-hidden="true" class="w-2.5 h-2.5 rounded-[3px] bg-amber-500"></span>Mesyuarat tidak sah untuk Diterima</span>
            </span>
        </div>
        <div role="tablist" aria-label="Mesyuarat JTICT" @class([
            'grid grid-cols-1 sm:grid-cols-2 gap-2',
            'lg:grid-cols-[0.8fr_minmax(0,1fr)]' => $cols === 1,
            'lg:grid-cols-[0.8fr_repeat(2,minmax(0,1fr))]' => $cols === 2,
            'lg:grid-cols-[0.8fr_repeat(3,minmax(0,1fr))]' => $cols >= 3,
        ])>
            @php $allSelected = $meeting === ''; @endphp
            <button type="button" role="tab" aria-selected="{{ $allSelected ? 'true' : 'false' }}" wire:click="setMeeting('')"
                @class(['relative flex flex-col gap-1 pl-3.5 pr-3 py-2.5 rounded-xl border text-left overflow-hidden transition', $focus, 'border-green-800 bg-[#e8f3ec]' => $allSelected, 'border-slate-200 bg-white hover:border-slate-300' => ! $allSelected])>
                <span aria-hidden="true" class="absolute inset-y-0 left-0 w-1 bg-slate-300"></span>
                <span class="text-xs font-extrabold text-slate-600 leading-tight">Semua menunggu</span>
                <span class="flex items-baseline gap-1.5"><span class="text-2xl font-black tabular-nums text-slate-900">{{ number_format($total) }}</span><span class="text-xs text-slate-500">permohonan</span></span>
                <span class="text-[11px] leading-snug text-slate-500">{{ $blockedTotal ? $blockedTotal . ' permohonan tidak boleh Diterima' : 'Semua mesyuarat sah untuk Diterima' }}</span>
            </button>
            @foreach ($tiles as $tile)
                @php $selected = $meeting === $tile['id']; @endphp
                <button type="button" role="tab" aria-selected="{{ $selected ? 'true' : 'false' }}" wire:click="setMeeting('{{ $tile['id'] }}')" wire:key="mesyuarat-{{ $tile['id'] }}"
                    @class(['relative flex flex-col gap-1 pl-3.5 pr-3 py-2.5 rounded-xl border text-left overflow-hidden transition', $focus, 'border-green-800 bg-[#e8f3ec]' => $selected, 'border-slate-200 bg-white hover:border-slate-300' => ! $selected])>
                    <span aria-hidden="true" @class(['absolute inset-y-0 left-0 w-1', 'bg-green-600' => ! $tile['blocker'], 'bg-amber-500' => $tile['blocker']])></span>
                    <span class="text-xs font-extrabold text-slate-600 leading-tight">{{ $tile['meeting']->label() }} · {{ $tile['meeting']->meeting_date?->format('d/m/Y') ?? '-' }}</span>
                    <span class="flex items-baseline gap-1.5"><span class="text-2xl font-black tabular-nums text-slate-900">{{ number_format($tile['count']) }}</span><span class="text-xs text-slate-500">permohonan</span></span>
                    @if ($tile['blocker'])
                        <span class="text-[11px] leading-snug font-bold text-amber-800">{{ $tile['blocker'] }} Diterima tidak dibenarkan.</span>
                    @else
                        <span class="text-[11px] leading-snug text-slate-500">{{ $tile['daysUntil'] === 0 ? 'Hari ini' : 'Dalam ' . $tile['daysUntil'] . ' hari' }} · dibuka</span>
                    @endif
                </button>
            @endforeach
        </div>
    </section>

    <div role="note" class="flex gap-2.5 px-3.5 py-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-[13px] leading-normal">
        <span aria-hidden="true" class="shrink-0 w-5 h-5 rounded-full bg-amber-600 text-white flex items-center justify-center text-xs font-black">!</span>
        <span><strong>Diterima</strong> hanya dibenarkan jika Mesyuarat JTICT permohonan aktif dan belum berlangsung. Jika tidak, gunakan <strong>Ditolak dengan Pindaan</strong> (pemohon menghantar semula ke mesyuarat yang dibuka) atau <strong>Ditolak</strong>.</span>
    </div>

    <section aria-labelledby="tajuk-senarai" class="bg-white rounded-2xl border border-slate-200 min-w-0">
        <div class="px-3.5 py-3 border-b border-[#edf2ef]">
            <h2 id="tajuk-senarai" class="text-base font-black text-slate-900">{{ $listTitle }}
                <span class="ml-1 px-2 py-px rounded-full bg-[#e8f3ec] text-green-900 text-xs tabular-nums">{{ number_format($applications->total()) }}</span>
            </h2>
            <p class="text-xs text-slate-500">{{ $listHint }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 px-3.5 py-3 border-b border-[#edf2ef]">
            <label class="relative flex-[1_1_260px]">
                <span class="sr-only">Cari permohonan</span>
                <svg aria-hidden="true" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></svg>
                <input id="carian-pra-jtict" type="search" wire:model.live.debounce.300ms="search" placeholder="No. rujukan atau nama projek" class="w-full pl-9 {{ $input }}">
            </label>
            <label class="flex-[0_1_280px] flex items-center gap-2 text-[13px] font-bold text-slate-700">
                <span class="whitespace-nowrap">Jabatan/Agensi</span>
                <select wire:model.live="agency" class="flex-1 min-w-0 {{ $input }}">
                    <option value="">Semua Jabatan/Agensi</option>
                    @foreach ($agencies as $option)
                        <option value="{{ $option->id }}">{{ $option->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex items-center gap-2 text-[13px] font-bold text-slate-700">
                <span>Susun</span>
                <select wire:model.live="sort" class="w-[210px] {{ $input }}">
                    <option value="old">Paling lama menunggu</option>
                    <option value="new">Terkini disahkan Lengkap</option>
                </select>
            </label>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[980px] text-sm">
                <thead class="bg-[#f7faf8] text-xs text-slate-600 text-left">
                    <tr>
                        <th scope="col" class="px-4 py-2.5 font-extrabold">Permohonan</th>
                        <th scope="col" class="px-4 py-2.5 font-extrabold text-right">Anggaran kos (RM)</th>
                        <th scope="col" class="px-4 py-2.5 font-extrabold">Disahkan Lengkap</th>
                        <th scope="col" class="px-4 py-2.5 font-extrabold">Mesyuarat JTICT</th>
                        <th scope="col" class="px-4 py-2.5"><span class="sr-only">Tindakan</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($applications as $app)
                        @php
                            $completed = $app->latestCompleteReview?->created_at;
                            $days = $completed ? (int) $completed->copy()->startOfDay()->diffInDays(today()) : null;
                            $category = $app->applicationCategoryMaster?->name ?? $app->application_category;
                            // PP4.3A (PP42B-01): Diterima hanya bagi mesyuarat Aktif yang belum berlalu
                            $blocker = $app->preJtictAcceptanceBlocker();
                        @endphp
                        <tr wire:key="pre-jtict-{{ $app->id }}" class="border-t border-[#f0f4f2] align-top">
                            <td class="px-4 py-3 max-w-[420px]">
                                <span class="flex flex-wrap items-center gap-1.5">
                                    <span class="text-xs font-extrabold text-slate-500 tabular-nums">{{ $app->reference_number }}</span>
                                    @if ($app->agency)
                                        <span class="px-[7px] py-px rounded-md bg-slate-100 text-slate-700 text-[11px] font-extrabold" title="{{ $app->agency->name }}">{{ $app->agency->code }}</span>
                                    @endif
                                    @if ($category)
                                        <span class="text-xs text-slate-500">{{ $category }}</span>
                                    @endif
                                </span>
                                <span class="block mt-0.5 font-extrabold text-slate-900 leading-snug break-words">{{ $app->title }}</span>
                                <span class="block mt-0.5 text-xs text-slate-500">Pemohon: {{ $app->applicant?->name ?? '-' }}</span>
                                {{-- Kitaran pindaan: keputusan terdahulu Ditolak dengan Pindaan --}}
                                @if ($app->latestPreJtictDecision)
                                    <span class="inline-block mt-1 px-[7px] py-px rounded-md bg-orange-100 text-orange-800 text-[11px] font-extrabold">Dihantar semula selepas Pindaan Pra JTICT</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right font-bold tabular-nums whitespace-nowrap">{{ number_format((float) $app->estimated_cost, 2) }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if ($completed)
                                    <span @class(['block font-extrabold tabular-nums', 'text-amber-700' => $days >= \App\Livewire\PreJtictList::AGING_DAYS, 'text-slate-900' => $days < \App\Livewire\PreJtictList::AGING_DAYS])>{{ $days }} hari</span>
                                    <span class="text-xs text-slate-500 tabular-nums">sejak {{ $completed->format('d/m/Y') }}</span>
                                @else
                                    <span class="text-[13px] text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="block text-[13px] font-extrabold text-slate-900">{{ $app->jtictMeeting?->label() ?? '-' }}</span>
                                @if ($app->jtictMeeting?->meeting_date)
                                    <span class="block text-xs text-slate-500 tabular-nums">Tarikh mesyuarat {{ $app->jtictMeeting->meeting_date->format('d/m/Y') }}</span>
                                @endif
                                @if ($blocker)
                                    <span class="inline-block mt-1 px-[7px] py-0.5 rounded-md bg-amber-100 text-amber-900 text-[11px] font-extrabold">! Mesyuarat tidak sah untuk Diterima: {{ $blocker }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('application.view', $app->uuid) }}" aria-label="Rekod keputusan {{ $app->reference_number }}" class="inline-flex items-center min-h-9 px-3 rounded-[10px] bg-green-800 hover:bg-green-900 text-white text-[13px] font-extrabold {{ $focus }}">Rekod keputusan</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-12 text-center text-slate-500">Tiada permohonan yang menunggu keputusan Pra JTICT.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-4 py-3 flex flex-wrap items-center justify-between gap-2.5 border-t border-[#edf2ef] text-[13px] text-slate-600">
            <span>Memaparkan <strong class="text-slate-900">{{ $applications->hasPages() ? $applications->firstItem() . '–' . $applications->lastItem() . ' daripada ' . number_format($applications->total()) : number_format($applications->total()) }}</strong> permohonan</span>
            @if ($applications->hasPages())
                <span class="flex gap-1.5">
                    <button type="button" wire:click="previousPage" @disabled($applications->onFirstPage()) class="min-h-9 px-3 rounded-[10px] border border-[#bbd7c6] bg-white font-extrabold text-green-900 hover:bg-[#e8f3ec] disabled:bg-slate-50 disabled:text-slate-400 disabled:border-slate-200 disabled:cursor-not-allowed {{ $focus }}">‹ Sebelum</button>
                    <button type="button" wire:click="nextPage" @disabled(! $applications->hasMorePages()) class="min-h-9 px-3 rounded-[10px] border border-[#bbd7c6] bg-white font-extrabold text-green-900 hover:bg-[#e8f3ec] disabled:bg-slate-50 disabled:text-slate-400 disabled:border-slate-200 disabled:cursor-not-allowed {{ $focus }}">Seterusnya ›</button>
                </span>
            @endif
        </div>
    </section>

    {{-- Rekod lama / tidak konsisten: tidak diproses secara automatik; perlu keputusan pentadbir sistem. --}}
    @if ($manual->isNotEmpty())
        <section aria-labelledby="tajuk-manual" class="bg-white rounded-2xl border border-amber-200 overflow-hidden">
            <div class="px-4 py-3 bg-amber-50 border-b border-amber-200">
                <h2 id="tajuk-manual" class="text-[15px] font-black text-amber-900">Perlu semakan manual · {{ $manual->count() }}</h2>
                <p class="mt-0.5 text-xs text-amber-800">Rekod Lengkap ini tidak dapat diputuskan melalui sistem sehingga disemak oleh pentadbir sistem.</p>
            </div>
            <ul>
                @foreach ($manual as $app)
                    <li wire:key="manual-{{ $app->id }}" class="flex flex-wrap items-center justify-between gap-2.5 px-4 py-2.5 border-t border-amber-100 first:border-t-0">
                        <span class="min-w-0 space-y-0.5">
                            <span class="block text-[13px]"><strong class="tabular-nums">{{ $app->reference_number }}</strong> — {{ $app->title }}
                                <span class="px-1.5 py-px rounded-md bg-slate-100 text-slate-700 text-[11px] font-extrabold">{{ $app->agency?->code ?? '-' }}</span>
                            </span>
                            <span class="block text-xs font-bold text-amber-800">Sebab: {{ $app->manual_reason }}</span>
                        </span>
                        <a href="{{ route('application.view', $app->uuid) }}" class="inline-flex items-center min-h-8 px-2.5 rounded-[10px] border border-amber-300 bg-white text-amber-900 text-xs font-extrabold hover:bg-amber-50 {{ $focus }}">Papar</a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
