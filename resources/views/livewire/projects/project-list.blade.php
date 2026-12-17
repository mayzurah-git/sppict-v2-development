{{-- Pemantauan Projek (reka bentuk diluluskan 14/12/2026). Susun atur sama bagi semua peranan; warna ikut peranan:
     Urus Setia hijau, Pengurusan arang/amber, Pengguna Biasa biru langit. --}}
@php
    $user = auth()->user();
    $role = $user->hasRole('pentadbir_urus_setia') ? 'urus_setia' : ($user->hasRole('pengguna_biasa') ? 'pengguna' : 'pengurusan');
    $theme = [
        'urus_setia' => [
            'link' => 'text-green-900 hover:text-green-950', 'tabOn' => 'border-green-800 text-[#0c2a1f]', 'countOn' => 'bg-green-800 text-white',
            'countOff' => 'bg-[#e8f3ec] text-green-900', 'line' => 'border-[#edf2ef]', 'head' => 'bg-[#f7faf8]', 'input' => 'border-[#cfe0d6] focus:border-green-700 focus:ring-green-700/20',
            'button' => 'border-[#bbd7c6] text-green-900 hover:bg-[#e8f3ec]', 'tileOn' => 'border-green-800 bg-[#e8f3ec]', 'bar' => 'bg-[#14532d]',
        ],
        'pengurusan' => [
            'link' => 'text-slate-800 hover:text-slate-950', 'tabOn' => 'border-slate-800 text-slate-900', 'countOn' => 'bg-slate-800 text-white',
            'countOff' => 'bg-slate-100 text-slate-800', 'line' => 'border-slate-100', 'head' => 'bg-slate-50', 'input' => 'border-slate-300 focus:border-slate-700 focus:ring-slate-700/20',
            'button' => 'border-slate-300 text-slate-800 hover:bg-slate-100', 'tileOn' => 'border-slate-800 bg-slate-100', 'bar' => 'bg-slate-800',
        ],
        'pengguna' => [
            'link' => 'text-sky-800 hover:text-sky-900', 'tabOn' => 'border-sky-700 text-sky-900', 'countOn' => 'bg-sky-700 text-white',
            'countOff' => 'bg-sky-50 text-sky-800', 'line' => 'border-sky-100', 'head' => 'bg-sky-50/60', 'input' => 'border-sky-200 focus:border-sky-700 focus:ring-sky-700/20',
            'button' => 'border-sky-200 text-sky-800 hover:bg-sky-50', 'tileOn' => 'border-sky-700 bg-sky-50', 'bar' => 'bg-sky-800',
        ],
    ][$role];
    $focus = 'focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400';
    $tiles = [
        '' => ['label' => 'Projek dipantau', 'value' => $statusTabs['']['count'], 'hint' => 'Semua status', 'dot' => 'bg-slate-500'],
        'GREEN' => ['label' => 'Hijau', 'value' => $indicators['GREEN'], 'hint' => 'Projek aktif: mengikut / mendahului jadual', 'dot' => 'bg-emerald-600'],
        'AMBER' => ['label' => 'Kuning', 'value' => $indicators['AMBER'], 'hint' => 'Projek aktif: lewat kurang 20 mata', 'dot' => 'bg-amber-600'],
        'RED' => ['label' => 'Merah', 'value' => $indicators['RED'], 'hint' => 'Projek aktif: lewat 20 mata atau lebih', 'dot' => 'bg-red-600'],
    ];
    $statusChip = [
        'NOT_STARTED' => 'bg-slate-100 text-slate-700',
        'IN_PROGRESS' => 'bg-blue-100 text-blue-900',
        'PENDING_CLOSURE' => 'bg-amber-100 text-amber-900',
        'COMPLETED' => 'bg-green-100 text-green-800',
        'CLOSED' => 'bg-slate-200 text-slate-700',
        'HISTORICAL' => 'bg-purple-50 text-purple-800',
    ];
    $awaitingV2 = $awaiting->reject(fn ($app) => $app->isLegacy())->values();
    $awaitingV1 = $awaiting->filter(fn ($app) => $app->isLegacy())->values();
    $exportQuery = array_filter(['search' => $search, 'status' => $status, 'agency' => $agency, 'jadual' => $schedule]);
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-[18px]">
    <div class="flex flex-wrap items-end justify-between gap-3.5">
        <div>
            <nav aria-label="Laluan" class="text-[13px] font-semibold text-slate-500">
                <a href="{{ route('dashboard') }}" class="{{ $theme['link'] }}">Papan Pemuka</a> <span aria-hidden="true">/</span> Projek <span aria-hidden="true">/</span> Pemantauan Projek
            </nav>
            <h1 class="mt-1.5 text-[26px] font-black tracking-tight text-slate-900">Pemantauan Projek</h1>
            <p class="mt-1 text-sm text-slate-600">
                {{ $allAgencies ? 'Projek yang telah Lulus JTICT, semua Jabatan/Agensi.' : 'Projek Jabatan/Agensi anda yang telah Lulus JTICT.' }}
                @unless ($user->hasRole('pengguna_biasa'))
                    Baca sahaja: kemajuan dikemas kini oleh Pegawai Utama / Pegawai Kedua projek.
                @endunless
            </p>
        </div>
        <div class="relative" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
            <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" class="inline-flex items-center gap-2 min-h-11 px-4 rounded-xl border bg-white text-sm font-extrabold {{ $theme['button'] }} {{ $focus }}">
                <svg aria-hidden="true" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v11M7 10l5 5 5-5M5 20h14" /></svg>Muat turun <span aria-hidden="true">▾</span>
            </button>
            <div x-cloak x-show="open" x-transition.opacity class="absolute z-20 top-12 right-0 w-[300px] p-1.5 bg-white border border-slate-200 rounded-xl shadow-lg flex flex-col" style="display: none">
                {{-- SP5: eksport A mengikut penapis semasa; eksport C (Urus Setia / Pengurusan) --}}
                <a href="{{ route('projects.export.list', $exportQuery) }}" class="px-3 py-2.5 rounded-lg hover:bg-slate-50 {{ $focus }}">
                    <span class="block text-sm font-bold text-slate-900">Senarai projek (Excel)</span>
                    <span class="block text-xs text-slate-500">Mengikut carian, status, jadual dan agensi semasa</span>
                </a>
                @can('viewStatistics', \App\Models\Project::class)
                    <a href="{{ route('projects.summary.pdf', array_filter(['agency' => $agency])) }}" class="px-3 py-2.5 rounded-lg hover:bg-slate-50 {{ $focus }}">
                        <span class="block text-sm font-bold text-slate-900">Ringkasan status kemajuan (PDF)</span>
                        <span class="block text-xs text-slate-500">Mengikut Jabatan/Agensi dipilih</span>
                    </a>
                    <a href="{{ route('projects.summary.excel', array_filter(['agency' => $agency])) }}" class="px-3 py-2.5 rounded-lg hover:bg-slate-50 {{ $focus }}">
                        <span class="block text-sm font-bold text-slate-900">Ringkasan status kemajuan (Excel)</span>
                        <span class="block text-xs text-slate-500">Mengikut Jabatan/Agensi dipilih</span>
                    </a>
                @endcan
            </div>
        </div>
    </div>

    @foreach (['message' => 'bg-emerald-50 border-emerald-200 text-emerald-800', 'error' => 'bg-red-50 border-red-200 text-red-800'] as $key => $class)
        @if (session()->has($key))
            <div role="{{ $key === 'message' ? 'status' : 'alert' }}" class="px-4 py-3 rounded-xl border text-sm font-semibold {{ $class }}">{{ session($key) }}</div>
        @endif
    @endforeach

    {{-- Kad ringkasan: Hijau / Kuning / Merah bagi projek aktif; klik untuk menapis senarai --}}
    <section aria-label="Ringkasan pemantauan" class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        @foreach ($tiles as $key => $tile)
            @php
                $selected = $key === '' ? ($schedule === '' && $status === '') : $schedule === $key;
            @endphp
            <button type="button" wire:click="{{ $key === '' ? "setStatus('')" : "setSchedule('{$key}')" }}" aria-pressed="{{ $selected ? 'true' : 'false' }}"
                @class(['flex flex-col gap-1 px-4 py-3.5 rounded-[14px] border text-left transition', $focus, $theme['tileOn'] => $selected, 'border-slate-200 bg-white hover:border-slate-300' => ! $selected])>
                <span class="flex items-center gap-2 text-[13px] font-extrabold text-slate-700"><span aria-hidden="true" class="w-2.5 h-2.5 rounded-full {{ $tile['dot'] }}"></span>{{ $tile['label'] }}</span>
                <span class="text-[28px] leading-tight font-black tabular-nums text-slate-900">{{ number_format($tile['value']) }}</span>
                <span class="text-xs text-slate-500">{{ $tile['hint'] }}</span>
            </button>
        @endforeach
    </section>

    {{-- Lulus JTICT belum dipantau: SPPICT v2 dan rekod SPPICT v1 (keputusan pemilik 30/11/2026) dalam satu kotak --}}
    @if ($awaiting->isNotEmpty())
        <section aria-labelledby="tajuk-belum" class="bg-amber-50 border border-amber-200 rounded-2xl" x-data="{ open: true, source: '{{ $awaitingV2->isNotEmpty() ? 'v2' : 'v1' }}' }">
            <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                <div>
                    <h2 id="tajuk-belum" class="text-[15px] font-black text-amber-900">Lulus JTICT – belum dimulakan pemantauan
                        <span class="ml-1.5 px-2 py-px rounded-full bg-amber-800 text-white text-xs tabular-nums">{{ $awaiting->count() }}</span>
                    </h2>
                    <p class="text-xs text-amber-800">Pegawai Utama / Kedua perlu memulakan pemantauan dan menetapkan jadual projek.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <div role="group" aria-label="Sumber" class="inline-flex gap-0.5 p-[3px] rounded-[10px] bg-amber-100 text-[13px] font-extrabold">
                        @foreach (['v2' => ['SPPICT v2', $awaitingV2->count()], 'v1' => ['Rekod SPPICT v1', $awaitingV1->count()]] as $key => [$label, $total])
                            <button type="button" x-on:click="source = '{{ $key }}'; open = true" x-bind:aria-pressed="source === '{{ $key }}'"
                                class="px-2.5 py-1.5 rounded-lg text-amber-900 {{ $focus }}" x-bind:class="source === '{{ $key }}' ? 'bg-white shadow-sm' : ''">{{ $label }} · {{ $total }}</button>
                        @endforeach
                    </div>
                    <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" class="min-h-9 px-3 rounded-[10px] border border-amber-300 bg-white text-[13px] font-extrabold text-amber-900 hover:bg-amber-50 {{ $focus }}" x-text="open ? 'Sembunyi' : 'Papar'">Sembunyi</button>
                </div>
            </div>
            <div x-show="open" class="border-t border-amber-200 bg-white rounded-b-2xl">
                @foreach (['v2' => [$awaitingV2, 'Permohonan SPPICT v2 yang Lulus JTICT tetapi pemantauan belum dimulakan.'], 'v1' => [$awaitingV1, 'Rekod Lulus daripada SPPICT v1 tanpa rekod kemajuan. Urus Setia melantik Pegawai Utama berakaun v2 (Menunggu Pegawai v2); pegawai itu kemudian memulakan pemantauan.']] as $key => [$rows, $note])
                    <div x-show="source === '{{ $key }}'" wire:key="belum-dipantau-{{ $key }}" @if ($key !== ($awaitingV2->isNotEmpty() ? 'v2' : 'v1')) style="display: none" @endif>
                        <p class="px-4 pt-2.5 text-xs text-slate-500">{{ $note }}</p>
                        @if ($rows->isEmpty())
                            <p class="px-4 py-6 text-center text-sm text-slate-500">Tiada rekod.</p>
                        @else
                            <div class="overflow-x-auto max-h-[360px] overflow-y-auto">
                                <table class="w-full min-w-[680px] text-sm">
                                    <thead class="text-xs text-slate-600 text-left">
                                        <tr>
                                            <th scope="col" class="px-4 py-2 font-extrabold">Projek</th>
                                            <th scope="col" class="px-4 py-2 font-extrabold">Jabatan/Agensi</th>
                                            <th scope="col" class="px-4 py-2 font-extrabold">Lulus JTICT</th>
                                            <th scope="col" class="px-4 py-2 font-extrabold text-right">Keadaan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($rows as $app)
                                            <tr wire:key="belum-{{ $app->id }}" class="border-t border-slate-100">
                                                <td class="px-4 py-2.5">
                                                    <span class="block text-xs font-extrabold text-slate-500 tabular-nums">{{ $app->reference_number }}</span>
                                                    <span class="block font-bold text-slate-900 break-words">{{ $app->title }}</span>
                                                </td>
                                                <td class="px-4 py-2.5"><span class="px-2 py-0.5 rounded-[7px] bg-slate-100 text-slate-700 text-xs font-extrabold" title="{{ $app->agency?->name }}">{{ $app->agency?->code ?? '-' }}</span></td>
                                                <td class="px-4 py-2.5 tabular-nums text-slate-700 whitespace-nowrap">{{ $app->latestJtictDecision?->decision_date?->format('d/m/Y') ?? '-' }}</td>
                                                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                                    @can('start', [\App\Models\Project::class, $app])
                                                        <a href="{{ route('projects.start', $app->uuid) }}" class="inline-flex items-center min-h-9 px-3 rounded-[10px] bg-sky-700 hover:bg-sky-800 text-white text-[13px] font-extrabold {{ $focus }}">Mulakan Pemantauan</a>
                                                    @elseif ($app->isLegacy() && ! $app->has_v2_officer)
                                                        <a href="{{ route('application.view', $app->uuid) }}" class="text-[13px] font-extrabold text-amber-800 hover:underline">Menunggu Pegawai v2</a>
                                                        <span class="block text-xs text-slate-500">Lantik Pegawai Utama berakaun v2</span>
                                                    @else
                                                        <span class="text-[13px] font-extrabold text-slate-600">Menunggu pegawai projek</span>
                                                    @endcan
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Senarai projek --}}
    <section aria-labelledby="bahagian-projek" class="bg-white rounded-2xl border border-slate-200 min-w-0">
        <h2 id="bahagian-projek" class="sr-only">Senarai projek</h2>
        <div class="px-3.5 border-b {{ $theme['line'] }}">
            <div role="tablist" aria-label="Status projek" class="flex gap-0.5 overflow-x-auto">
                @foreach ($statusTabs as $value => $tab)
                    @php
                        $active = $status === $value && ($value !== '' || $schedule === '');
                    @endphp
                    <button type="button" role="tab" aria-selected="{{ $active ? 'true' : 'false' }}" wire:click="setStatus('{{ $value }}')"
                        @class(['inline-flex items-center gap-2 min-h-12 px-2.5 border-b-[3px] text-sm font-extrabold whitespace-nowrap transition', $focus, $theme['tabOn'] => $active, 'border-transparent text-slate-500 hover:text-slate-800' => ! $active])>
                        {{ $tab['label'] }}
                        <span @class(['px-2 rounded-full text-xs tabular-nums', $theme['countOn'] => $active, $theme['countOff'] => ! $active])>{{ number_format($tab['count']) }}</span>
                    </button>
                @endforeach
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 px-3.5 py-3 border-b {{ $theme['line'] }}">
            <label class="relative flex-[1_1_280px]">
                <span class="sr-only">Cari projek</span>
                <svg aria-hidden="true" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></svg>
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="No. rujukan atau nama projek" class="w-full h-10 pl-9 rounded-xl text-sm {{ $theme['input'] }}">
            </label>
            @if ($allAgencies)
                <label class="flex-[0_1_340px] flex items-center gap-2 text-[13px] font-bold text-slate-700">
                    <span class="whitespace-nowrap">Jabatan/Agensi</span>
                    <select wire:model.live="agency" class="flex-1 min-w-0 h-10 rounded-xl text-sm {{ $theme['input'] }}">
                        <option value="">Semua Jabatan/Agensi</option>
                        @foreach ($agencies as $option)
                            <option value="{{ $option->id }}">{{ $option->name }}</option>
                        @endforeach
                    </select>
                </label>
            @endif
            @if ($schedule !== '')
                <button type="button" wire:click="setSchedule('')" class="inline-flex items-center gap-1.5 min-h-9 px-3 rounded-full border text-[13px] font-extrabold {{ $theme['button'] }} {{ $focus }}">
                    Jadual: {{ \App\Enums\ScheduleStatus::indicatorLabel($schedule) }} <span aria-hidden="true">×</span><span class="sr-only">Kosongkan penapis jadual</span>
                </button>
            @endif
            <span class="text-[13px] text-slate-500">Kemajuan dikemas kini setiap hari</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1060px] text-sm">
                <thead class="{{ $theme['head'] }} text-xs text-slate-600 text-left">
                    <tr>
                        <th scope="col" class="px-4 py-2.5 font-extrabold">Projek</th>
                        <th scope="col" class="px-4 py-2.5 font-extrabold">Templat / Fasa</th>
                        <th scope="col" class="px-4 py-2.5 font-extrabold">Tempoh projek</th>
                        <th scope="col" class="px-4 py-2.5 font-extrabold w-[230px]">Kemajuan (sebenar / dirancang)</th>
                        <th scope="col" class="px-4 py-2.5 font-extrabold">Jadual</th>
                        <th scope="col" class="px-4 py-2.5 font-extrabold">Status</th>
                        <th scope="col" class="px-4 py-2.5"><span class="sr-only">Tindakan</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($projects as $project)
                        @php
                            $actual = min(100, max(0, (float) $project->actual_progress_percent));
                            $planned = $project->planned_progress_percent === null ? null : min(100, max(0, (float) $project->planned_progress_percent));
                            $variance = $project->variance_percent === null ? null : (float) $project->variance_percent;
                            $lamp = $variance === null ? null : \App\Enums\ScheduleStatus::indicatorFor($variance);
                        @endphp
                        <tr wire:key="projek-{{ $project->id }}" class="border-t border-slate-100 align-top">
                            <td class="px-4 py-3 max-w-[320px]">
                                <span class="flex flex-wrap items-center gap-1.5">
                                    <span class="text-xs font-extrabold text-slate-500 tabular-nums">{{ $project->application?->reference_number ?? $project->legacy_reference ?? '-' }}</span>
                                    <span class="px-[7px] py-px rounded-md bg-slate-100 text-slate-700 text-[11px] font-extrabold" title="{{ $project->agency?->name }}">{{ $project->agency?->code ?? '-' }}</span>
                                    @if ($project->isLegacy())
                                        <span class="px-[7px] py-px rounded-md bg-purple-50 text-purple-800 text-[11px] font-extrabold">SPPICT v1</span>
                                    @endif
                                </span>
                                <span class="block mt-0.5 font-extrabold text-slate-900 leading-snug break-words">{{ $project->application?->title ?? '-' }}</span>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="block font-bold text-slate-700">{{ $project->progressTemplate ? 'Templat ' . $project->progressTemplate->code : '-' }}</span>
                                <span class="text-xs text-slate-500">{{ $project->is_phased ? $project->phases_count . ' fasa' : 'Tidak berfasa' }}</span>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap tabular-nums text-slate-700">
                                <span class="block">{{ $project->planned_start_date?->format('d/m/Y') ?? '-' }} –</span>
                                <span>{{ $project->planned_end_date?->format('d/m/Y') ?? '-' }}</span>
                            </td>
                            {{-- SP4: nilai cache (dikemas kini setiap perubahan dan setiap hari) --}}
                            <td class="px-4 py-3">
                                <span class="flex justify-between gap-2 text-[13px] tabular-nums">
                                    <strong class="text-slate-900">{{ number_format((float) $project->actual_progress_percent, 2) }}%</strong>
                                    <span class="text-slate-500">{{ $planned === null ? 'tiada rancangan' : 'dirancang ' . number_format((float) $project->planned_progress_percent, 2) . '%' }}</span>
                                </span>
                                <span aria-hidden="true" class="relative block h-2 mt-1.5 rounded-full bg-slate-200">
                                    <span class="absolute inset-y-0 left-0 rounded-full {{ $theme['bar'] }}" style="width: {{ $actual }}%"></span>
                                    @if ($planned !== null)
                                        <span class="absolute -top-[3px] w-0.5 h-3.5 -ml-px rounded-sm bg-slate-900" style="left: {{ $planned }}%"></span>
                                    @endif
                                </span>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if ($variance !== null)
                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg text-xs font-extrabold ring-1 {{ \App\Enums\ScheduleStatus::indicatorClasses($lamp) }}">
                                        <span aria-hidden="true" @class(['w-2 h-2 rounded-full', 'bg-emerald-600' => $lamp === 'GREEN', 'bg-amber-600' => $lamp === 'AMBER', 'bg-red-600' => $lamp === 'RED'])></span>
                                        {{ \App\Enums\ScheduleStatus::fromVariance($variance)->label() }}
                                    </span>
                                    <span class="block mt-0.5 text-xs text-slate-500 tabular-nums">{{ sprintf('%+.2f', $variance) }} mata · {{ \App\Enums\ScheduleStatus::indicatorLabel($lamp) }}</span>
                                @else
                                    <span class="text-xs text-slate-500">Tiada data rancangan</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-block px-2 py-0.5 rounded-lg text-xs font-extrabold {{ $statusChip[$project->status->value] ?? 'bg-slate-100 text-slate-700' }}">{{ $project->status->label() }}</span>
                                @if ($project->isAwaitingJpict())
                                    <span class="block w-fit mt-1 px-2 py-0.5 rounded-lg text-[11px] font-extrabold bg-amber-50 text-amber-800 ring-1 ring-amber-200">Menunggu JPICT</span>
                                @endif
                                @if (in_array($project->id, $awaitingOfficer, true))
                                    <span class="block w-fit mt-1 px-2 py-0.5 rounded-lg text-[11px] font-extrabold bg-amber-50 text-amber-800 ring-1 ring-amber-200">Menunggu Pegawai v2</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('projects.show', $project->uuid) }}" aria-label="Papar {{ $project->application?->reference_number ?? $project->legacy_reference ?? 'projek' }}" class="inline-flex items-center min-h-9 px-3 rounded-[10px] border text-[13px] font-extrabold {{ $theme['button'] }} {{ $focus }}">Papar</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center text-slate-500">{{ $search !== '' || $status !== '' || $agency !== '' || $schedule !== '' ? 'Tiada projek sepadan dengan penapis.' : 'Tiada projek dalam pemantauan.' }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-4 py-3 flex flex-wrap items-center justify-between gap-2.5 border-t {{ $theme['line'] }} text-[13px] text-slate-600">
            <span>Memaparkan <strong class="text-slate-900">{{ $projects->hasPages() ? $projects->firstItem() . '–' . $projects->lastItem() . ' daripada ' . number_format($projects->total()) : number_format($projects->total()) }}</strong> projek</span>
            <span class="flex items-center gap-3 text-xs">
                <span class="inline-flex items-center gap-1.5"><span aria-hidden="true" class="w-[18px] h-1.5 rounded-full {{ $theme['bar'] }}"></span>Sebenar</span>
                <span class="inline-flex items-center gap-1.5"><span aria-hidden="true" class="w-0.5 h-3 bg-slate-900"></span>Dirancang hari ini</span>
            </span>
            @if ($projects->hasPages())
                <span class="flex gap-1.5">
                    <button type="button" wire:click="previousPage" @disabled($projects->onFirstPage()) class="min-h-9 px-3 rounded-[10px] border bg-white font-extrabold {{ $theme['button'] }} disabled:bg-slate-50 disabled:text-slate-400 disabled:border-slate-200 disabled:cursor-not-allowed {{ $focus }}">‹ Sebelum</button>
                    <button type="button" wire:click="nextPage" @disabled(! $projects->hasMorePages()) class="min-h-9 px-3 rounded-[10px] border bg-white font-extrabold {{ $theme['button'] }} disabled:bg-slate-50 disabled:text-slate-400 disabled:border-slate-200 disabled:cursor-not-allowed {{ $focus }}">Seterusnya ›</button>
                </span>
            @endif
        </div>
    </section>
</div>
