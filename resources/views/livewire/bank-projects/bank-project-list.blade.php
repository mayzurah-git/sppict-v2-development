{{-- Bank Projek (reka bentuk diluluskan 14/12/2026). Susun atur sama bagi semua peranan; warna ikut peranan:
     Urus Setia hijau, Pengurusan arang/amber, Pengguna Biasa biru langit. Ungu hanya untuk cip "SPPICT v1". --}}
@php
    $user = auth()->user();
    $role = $user->hasRole('pentadbir_urus_setia') ? 'urus_setia' : ($user->hasRole('pengguna_biasa') ? 'pengguna' : 'pengurusan');
    $theme = [
        'urus_setia' => [
            'link' => 'text-green-900 hover:text-green-950', 'tabOn' => 'border-green-800 text-[#0c2a1f]', 'countOn' => 'bg-green-800 text-white',
            'countOff' => 'bg-[#e8f3ec] text-green-900', 'line' => 'border-[#edf2ef]', 'head' => 'bg-[#f7faf8]', 'input' => 'border-[#cfe0d6] focus:border-green-700 focus:ring-green-700/20',
            'button' => 'border-[#bbd7c6] text-green-900 hover:bg-[#e8f3ec]', 'solid' => 'bg-green-800 hover:bg-green-900 text-white', 'tileOn' => 'border-green-800 bg-[#e8f3ec]',
            'bar' => 'bg-[#14532d]', 'panel' => 'bg-[#f7faf8] border-[#e2ece6]', 'chip' => 'bg-[#e8f3ec] text-green-900', 'pressed' => 'bg-[#e8f3ec]',
        ],
        'pengurusan' => [
            'link' => 'text-slate-800 hover:text-slate-950', 'tabOn' => 'border-slate-800 text-slate-900', 'countOn' => 'bg-slate-800 text-white',
            'countOff' => 'bg-slate-100 text-slate-800', 'line' => 'border-slate-100', 'head' => 'bg-slate-50', 'input' => 'border-slate-300 focus:border-slate-700 focus:ring-slate-700/20',
            'button' => 'border-slate-300 text-slate-800 hover:bg-slate-100', 'solid' => 'bg-slate-800 hover:bg-slate-900 text-white', 'tileOn' => 'border-slate-800 bg-slate-100',
            'bar' => 'bg-slate-800', 'panel' => 'bg-slate-50 border-slate-200', 'chip' => 'bg-slate-100 text-slate-800', 'pressed' => 'bg-slate-100',
        ],
        'pengguna' => [
            'link' => 'text-sky-800 hover:text-sky-900', 'tabOn' => 'border-sky-700 text-sky-900', 'countOn' => 'bg-sky-700 text-white',
            'countOff' => 'bg-sky-50 text-sky-800', 'line' => 'border-sky-100', 'head' => 'bg-sky-50/60', 'input' => 'border-sky-200 focus:border-sky-700 focus:ring-sky-700/20',
            'button' => 'border-sky-200 text-sky-800 hover:bg-sky-50', 'solid' => 'bg-sky-700 hover:bg-sky-800 text-white', 'tileOn' => 'border-sky-700 bg-sky-50',
            'bar' => 'bg-sky-800', 'panel' => 'bg-sky-50/60 border-sky-100', 'chip' => 'bg-sky-50 text-sky-800', 'pressed' => 'bg-sky-50',
        ],
    ][$role];
    $focus = 'focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400';
    $money = fn (float $value) => $value >= 1000000 ? 'RM ' . number_format($value / 1000000, 1) . ' j' : 'RM ' . number_format($value, 2);
    $decisionTabs = ['' => 'Semua'] + \App\Services\BankProjectQueryService::DECISIONS;
    $decisionChip = [
        'approved' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
        'not_approved' => 'bg-red-50 text-red-800 ring-red-200',
        'review' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'cancelled' => 'bg-slate-100 text-slate-700 ring-slate-300',
        'no_decision' => 'bg-slate-50 text-slate-600 ring-slate-200',
    ];
    $projectChip = [
        'IN_PROGRESS' => 'bg-blue-100 text-blue-900',
        'PENDING_CLOSURE' => 'bg-amber-100 text-amber-900',
        'COMPLETED' => 'bg-green-100 text-green-800',
        'CLOSED' => 'bg-slate-200 text-slate-700',
        'HISTORICAL' => 'bg-purple-50 text-purple-800',
        'NOT_STARTED' => 'bg-slate-100 text-slate-700',
    ];
    $tiles = [
        ['label' => 'Rekod SPPICT v1', 'value' => number_format($summary['total']), 'hint' => $hasFilters ? 'Mengikut penapis semasa' : 'Permohonan dipindahkan, semua tahun', 'project' => null],
        ['label' => 'Jumlah kos dipohon', 'value' => $money($summary['cost']), 'hint' => 'Jumlah kos semua rekod dipaparkan', 'project' => null],
        ['label' => 'Projek dalam pelaksanaan', 'value' => number_format($summary['in_progress']), 'hint' => 'Klik untuk tapis status projek', 'project' => \App\Enums\ProjectStatus::InProgress->value],
        ['label' => 'Lulus, belum dipantau', 'value' => number_format($summary['not_monitored']), 'hint' => 'Klik untuk tapis: perlu Pegawai Utama v2', 'project' => \App\Services\BankProjectQueryService::NOT_MONITORED],
    ];
    $advancedCount = collect([$procurement, $project, $cost_min, $cost_max])->filter(fn ($value) => $value !== '')->count();
    $chips = array_filter([
        'search' => $search !== '' ? 'Carian: "' . $search . '"' : null,
        'year' => $year !== '' ? 'Tahun: ' . $year : null,
        'agency' => $agency !== '' ? 'Agensi: ' . ($agencies->firstWhere('id', (int) $agency)?->name ?? $agency) : null,
        'procurement' => $procurement !== '' ? 'Perolehan: ' . ($procurement === 'none' ? 'Tidak dinyatakan' : ($procurementTypes->firstWhere('id', (int) $procurement)?->name ?? $procurement)) : null,
        'project' => $project !== '' ? 'Status projek: ' . ($projectOptions[$project] ?? $project) : null,
        'cost_min' => $cost_min !== '' ? 'Kos min: RM ' . $cost_min : null,
        'cost_max' => $cost_max !== '' ? 'Kos maks: RM ' . $cost_max : null,
    ]);
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-[18px]">
    <div class="flex flex-wrap items-end justify-between gap-3.5">
        <div>
            <nav aria-label="Laluan" class="text-[13px] font-semibold text-slate-500">
                <a href="{{ route('dashboard') }}" class="{{ $theme['link'] }}">Papan Pemuka</a> <span aria-hidden="true">/</span> Projek <span aria-hidden="true">/</span> Bank Projek
            </nav>
            <h1 class="mt-1.5 flex items-center gap-2.5 text-[26px] font-black tracking-tight text-slate-900">
                Bank Projek <span class="px-2 py-0.5 rounded-lg bg-purple-100 text-purple-800 text-[13px] font-extrabold tracking-normal">SPPICT v1</span>
            </h1>
            <p class="mt-1 text-sm text-slate-600">
                Rekod permohonan dan projek yang dipindahkan daripada SPPICT v1, {{ $allAgencies ? 'semua Jabatan/Agensi' : 'Jabatan/Agensi anda sahaja' }}. Baca sahaja.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('projects.index') }}" class="inline-flex items-center min-h-11 px-3.5 rounded-xl text-sm font-extrabold {{ $theme['link'] }} {{ $focus }}">Pemantauan Projek →</a>
            <a href="{{ route('bank-projects.export', array_filter($this->filters(), fn ($value) => $value !== '')) }}" class="inline-flex items-center gap-2 min-h-11 px-4 rounded-xl border bg-white text-sm font-extrabold {{ $theme['button'] }} {{ $focus }}">
                <svg aria-hidden="true" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v11M7 10l5 5 5-5M5 20h14" /></svg>Eksport Excel
            </a>
        </div>
    </div>

    {{-- Kad ringkasan (mengikut penapis semasa) --}}
    <section aria-label="Ringkasan Bank Projek" class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        @foreach ($tiles as $tile)
            @if ($tile['project'])
                @php
                    $selected = $project === $tile['project'];
                @endphp
                <button type="button" wire:click="toggleProject('{{ $tile['project'] }}')" aria-pressed="{{ $selected ? 'true' : 'false' }}"
                    @class(['flex flex-col gap-1 px-4 py-3.5 rounded-[14px] border text-left transition', $focus, $theme['tileOn'] => $selected, 'border-slate-200 bg-white hover:border-slate-300' => ! $selected])>
            @else
                <div class="flex flex-col gap-1 px-4 py-3.5 rounded-[14px] border border-slate-200 bg-white">
            @endif
                <span class="text-[13px] font-extrabold text-slate-700">{{ $tile['label'] }}</span>
                <span class="text-[26px] leading-tight font-black tabular-nums text-slate-900">{{ $tile['value'] }}</span>
                <span class="text-xs text-slate-500">{{ $tile['hint'] }}</span>
            @if ($tile['project'])
                </button>
            @else
                </div>
            @endif
        @endforeach
    </section>

    <section aria-labelledby="bahagian-bank-projek" class="bg-white rounded-2xl border border-slate-200 min-w-0">
        <h2 id="bahagian-bank-projek" class="sr-only">Rekod SPPICT v1</h2>
        <div class="px-3.5 border-b {{ $theme['line'] }}">
            <div role="tablist" aria-label="Keputusan" class="flex gap-0.5 overflow-x-auto">
                @foreach ($decisionTabs as $value => $label)
                    <button type="button" role="tab" aria-selected="{{ $decision === $value ? 'true' : 'false' }}" wire:click="setDecision('{{ $value }}')"
                        @class(['inline-flex items-center gap-2 min-h-12 px-2.5 border-b-[3px] text-sm font-extrabold whitespace-nowrap transition', $focus, $theme['tabOn'] => $decision === $value, 'border-transparent text-slate-500 hover:text-slate-800' => $decision !== $value])>
                        {{ $label }}
                        <span @class(['px-2 rounded-full text-xs tabular-nums', $theme['countOn'] => $decision === $value, $theme['countOff'] => $decision !== $value])>{{ number_format($decisionCounts[$value]) }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Penapis: utama sentiasa kelihatan; selebihnya dalam "Lagi penapis" --}}
        <div class="px-3.5 py-3 space-y-2.5 border-b {{ $theme['line'] }}" x-data="{ more: {{ $advancedCount ? 'true' : 'false' }} }">
            <div class="flex flex-wrap items-center gap-2.5">
                <label class="relative flex-[1_1_260px]">
                    <span class="sr-only">Cari rekod</span>
                    <svg aria-hidden="true" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></svg>
                    <input type="search" wire:model.live.debounce.300ms="search" placeholder="No. rujukan atau nama projek" class="w-full h-10 pl-9 rounded-xl text-sm {{ $theme['input'] }}">
                </label>
                <label class="flex items-center gap-2 text-[13px] font-bold text-slate-700">
                    <span>Tahun</span>
                    <select wire:model.live="year" class="w-[130px] h-10 rounded-xl text-sm {{ $theme['input'] }}">
                        <option value="">Semua tahun</option>
                        @foreach ($years as $option)
                            <option value="{{ $option }}">{{ $option }}</option>
                        @endforeach
                    </select>
                </label>
                @if ($allAgencies)
                    <label class="flex-[0_1_300px] flex items-center gap-2 text-[13px] font-bold text-slate-700">
                        <span class="whitespace-nowrap">Jabatan/Agensi</span>
                        <select wire:model.live="agency" class="flex-1 min-w-0 h-10 rounded-xl text-sm {{ $theme['input'] }}">
                            <option value="">Semua Jabatan/Agensi</option>
                            @foreach ($agencies as $option)
                                <option value="{{ $option->id }}">{{ $option->name }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
                <button type="button" x-on:click="more = ! more" x-bind:aria-expanded="more" aria-controls="bp-lagi-penapis"
                    class="inline-flex items-center gap-2 min-h-10 px-3 rounded-xl border bg-white text-[13px] font-extrabold {{ $theme['button'] }} {{ $focus }}" x-bind:class="more && '{{ $theme['pressed'] }}'">
                    <svg aria-hidden="true" class="w-[15px] h-[15px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M4 6h16M7 12h10M10 18h4" /></svg>Lagi penapis
                    @if ($advancedCount)
                        <span class="px-[7px] rounded-full text-xs {{ $theme['countOn'] }}">{{ $advancedCount }}</span>
                    @endif
                </button>
            </div>

            <div id="bp-lagi-penapis" x-show="more" @unless ($advancedCount) style="display: none" @endunless class="grid grid-cols-1 md:grid-cols-3 gap-3 p-3 rounded-xl border {{ $theme['panel'] }}">
                <div>
                    <label for="bp-perolehan" class="block text-[13px] font-bold text-slate-700">Jenis perolehan</label>
                    <select id="bp-perolehan" wire:model.live="procurement" class="mt-1.5 w-full h-10 rounded-xl text-sm bg-white {{ $theme['input'] }}">
                        <option value="">Semua jenis perolehan</option>
                        @foreach ($procurementTypes as $option)
                            <option value="{{ $option->id }}">{{ $option->name }}</option>
                        @endforeach
                        <option value="none">Tidak dinyatakan</option>
                    </select>
                </div>
                <div>
                    <label for="bp-projek" class="block text-[13px] font-bold text-slate-700">Status projek</label>
                    <select id="bp-projek" wire:model.live="project" class="mt-1.5 w-full h-10 rounded-xl text-sm bg-white {{ $theme['input'] }}">
                        <option value="">Semua status</option>
                        @foreach ($projectOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <span class="block text-[13px] font-bold text-slate-700">Julat kos (RM)</span>
                    <div class="mt-1.5 flex items-center gap-2">
                        <label for="bp-kos-min" class="sr-only">Kos minimum</label>
                        <input id="bp-kos-min" type="number" min="0" step="1000" wire:model.live.debounce.500ms="cost_min" placeholder="Min" class="w-full h-10 rounded-xl text-sm bg-white {{ $theme['input'] }}">
                        <span class="text-slate-400" aria-hidden="true">–</span>
                        <label for="bp-kos-max" class="sr-only">Kos maksimum</label>
                        <input id="bp-kos-max" type="number" min="0" step="1000" wire:model.live.debounce.500ms="cost_max" placeholder="Maks" class="w-full h-10 rounded-xl text-sm bg-white {{ $theme['input'] }}">
                    </div>
                </div>
            </div>

            @if ($hasFilters)
                <div class="flex flex-wrap items-center gap-2 text-[13px]">
                    @if ($chips)
                        <span class="font-bold text-slate-500">Ditapis:</span>
                        @foreach ($chips as $key => $label)
                            <button type="button" wire:click="$set('{{ $key }}', '')" class="inline-flex items-center gap-1.5 min-h-[30px] px-2.5 rounded-full border bg-white text-[13px] font-extrabold {{ $theme['button'] }} {{ $focus }}">
                                {{ $label }} <span aria-hidden="true">×</span><span class="sr-only">Buang penapis</span>
                            </button>
                        @endforeach
                    @endif
                    <button type="button" wire:click="resetFilters" class="font-extrabold underline {{ $theme['link'] }} {{ $focus }}">Set semula penapis</button>
                </div>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1000px] text-sm">
                <thead class="{{ $theme['head'] }} text-xs text-slate-600 text-left">
                    <tr>
                        <th scope="col" class="px-4 py-2.5 font-extrabold">Projek</th>
                        <th scope="col" class="px-4 py-2.5 font-extrabold">Jenis perolehan</th>
                        <th scope="col" class="px-4 py-2.5 font-extrabold text-right">Kos (RM)</th>
                        <th scope="col" class="px-4 py-2.5 font-extrabold">Keputusan</th>
                        <th scope="col" class="px-4 py-2.5 font-extrabold w-[210px]">Status projek</th>
                        <th scope="col" class="px-4 py-2.5 font-extrabold text-right">Lihat</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($applications as $application)
                        @php
                            $decisionCode = \App\Services\BankProjectQueryService::decisionCode($application);
                            $linked = $application->project;
                        @endphp
                        <tr wire:key="bp-{{ $application->id }}" class="border-t border-slate-100 align-top">
                            <td class="px-4 py-3 max-w-[360px]">
                                <span class="flex flex-wrap items-center gap-1.5">
                                    <span class="text-xs font-extrabold text-slate-500 tabular-nums">{{ $application->reference_number }}</span>
                                    @if ($application->legacy_year)
                                        <span class="px-[7px] py-px rounded-md text-[11px] font-extrabold tabular-nums {{ $theme['chip'] }}">{{ $application->legacy_year }}</span>
                                    @endif
                                    <span class="px-[7px] py-px rounded-md bg-slate-100 text-slate-700 text-[11px] font-extrabold" title="{{ $application->agency?->name }}">{{ $application->agency?->code ?? '-' }}</span>
                                </span>
                                <span class="block mt-0.5 font-extrabold text-slate-900 leading-snug break-words">{{ $application->title }}</span>
                            </td>
                            <td @class(['px-4 py-3', 'text-slate-700' => $application->procurementType, 'text-slate-400' => ! $application->procurementType])>{{ $application->procurementType?->name ?? 'Tidak dinyatakan' }}</td>
                            <td class="px-4 py-3 text-right font-bold tabular-nums whitespace-nowrap">{{ number_format((float) $application->total_cost, 2) }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-block px-2 py-0.5 rounded-lg text-xs font-extrabold ring-1 whitespace-nowrap {{ $decisionChip[$decisionCode] }}">{{ \App\Services\BankProjectQueryService::DECISIONS[$decisionCode] }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <span @class(['inline-block px-2 py-0.5 rounded-lg text-xs font-extrabold', $linked ? ($projectChip[$linked->status->value] ?? 'bg-slate-100 text-slate-700') : ($decisionCode === 'approved' ? 'bg-amber-100 text-amber-900' : 'bg-slate-100 text-slate-600')])>{{ \App\Services\BankProjectQueryService::projectLabel($application) }}</span>
                                @if ($linked)
                                    @php
                                        $progress = min(100, max(0, (float) $linked->actual_progress_percent));
                                    @endphp
                                    <span class="mt-1.5 flex items-center gap-2">
                                        <span aria-hidden="true" class="relative flex-1 h-1.5 rounded-full bg-slate-200"><span class="absolute inset-y-0 left-0 rounded-full {{ $theme['bar'] }}" style="width: {{ $progress }}%"></span></span>
                                        <span class="text-xs font-bold text-slate-700 tabular-nums">Kemajuan {{ number_format((float) $linked->actual_progress_percent, 2) }}%</span>
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <span class="inline-flex gap-1.5">
                                    <a href="{{ route('application.view', $application->uuid) }}" aria-label="Permohonan {{ $application->reference_number }}" class="inline-flex items-center min-h-9 px-3 rounded-[10px] border text-[13px] font-extrabold {{ $theme['button'] }} {{ $focus }}">Permohonan</a>
                                    @if ($linked)
                                        <a href="{{ route('projects.show', $linked->uuid) }}" aria-label="Projek {{ $application->reference_number }}" class="inline-flex items-center min-h-9 px-3 rounded-[10px] text-[13px] font-extrabold {{ $theme['solid'] }} {{ $focus }}">Projek</a>
                                    @endif
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center text-slate-500">{{ $hasFilters ? 'Tiada rekod SPPICT v1 sepadan dengan penapis.' : 'Tiada rekod SPPICT v1 dijumpai.' }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-4 py-3 flex flex-wrap items-center justify-between gap-2.5 border-t {{ $theme['line'] }} text-[13px] text-slate-600">
            <span>Memaparkan <strong class="text-slate-900">{{ $applications->hasPages() ? $applications->firstItem() . '–' . $applications->lastItem() . ' daripada ' . number_format($applications->total()) : number_format($applications->total()) }}</strong> rekod</span>
            @if ($applications->hasPages())
                <span class="flex gap-1.5">
                    <button type="button" wire:click="previousPage" @disabled($applications->onFirstPage()) class="min-h-9 px-3 rounded-[10px] border bg-white font-extrabold {{ $theme['button'] }} disabled:bg-slate-50 disabled:text-slate-400 disabled:border-slate-200 disabled:cursor-not-allowed {{ $focus }}">‹ Sebelum</button>
                    <button type="button" wire:click="nextPage" @disabled(! $applications->hasMorePages()) class="min-h-9 px-3 rounded-[10px] border bg-white font-extrabold {{ $theme['button'] }} disabled:bg-slate-50 disabled:text-slate-400 disabled:border-slate-200 disabled:cursor-not-allowed {{ $focus }}">Seterusnya ›</button>
                </span>
            @endif
        </div>
    </section>
</div>
