{{-- Keputusan Mesyuarat JTICT (reka bentuk diluluskan 15/12/2026). Tema Urus Setia: hijau #0c2a1f dan amber. --}}
@php
    $focus = 'focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400';
    $cols = min($tiles->count(), 3);
    $tabDefs = [
        'ready' => ['Sedia diputuskan', 'Mesyuarat telah bersidang dan semua syarat keputusan dipenuhi. Paling lama bersidang dahulu.', 'Tiada permohonan yang sedia diputuskan.'],
        'waiting' => ['Menunggu mesyuarat', 'Mesyuarat telah dijadualkan tetapi belum berlangsung. Keputusan belum boleh direkodkan.', 'Tiada permohonan yang menunggu mesyuarat.'],
        'manual' => ['Perlu semakan manual', 'Rekod mesyuarat atau keputusan Pra JTICT tidak selaras. Tidak boleh diputuskan melalui sistem sehingga rekod disemak melalui proses rasmi.', 'Tiada permohonan yang perlu semakan manual.'],
    ];
    $allSelected = $meeting === '';
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-[18px]">
    <div class="flex flex-wrap items-end justify-between gap-3.5">
        <div>
            <nav aria-label="Laluan" class="text-[13px] font-semibold text-slate-500">
                <a href="{{ route('dashboard') }}" class="text-green-900 hover:text-green-950">Papan Pemuka</a> <span aria-hidden="true">/</span> Permohonan <span aria-hidden="true">/</span> Keputusan JTICT
            </nav>
            <h1 class="mt-1.5 text-[26px] font-black tracking-tight text-slate-900">Keputusan Mesyuarat JTICT</h1>
            <p class="mt-1 text-sm text-slate-600">Permohonan yang telah Diterima di peringkat Pra JTICT dan dibawa ke Mesyuarat JTICT.</p>
        </div>
        <a href="{{ route('applications.all') }}" class="inline-flex items-center min-h-10 px-3.5 rounded-xl border border-[#bbd7c6] bg-white text-green-900 text-[13px] font-extrabold hover:bg-[#e8f3ec] transition {{ $focus }}">Senarai Permohonan</a>
    </div>

    {{-- Kad mengikut Mesyuarat JTICT --}}
    <section aria-labelledby="tajuk-mesyuarat" class="bg-white rounded-2xl border border-slate-200 px-4 py-3.5 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2.5">
            <h2 id="tajuk-mesyuarat" class="text-[15px] font-black text-slate-900">Mengikut Mesyuarat JTICT</h2>
            <span class="flex flex-wrap gap-3.5 text-xs text-slate-600">
                <span class="inline-flex items-center gap-1.5"><span aria-hidden="true" class="w-2.5 h-2.5 rounded-[3px] bg-green-600"></span>Telah bersidang: keputusan boleh direkod</span>
                <span class="inline-flex items-center gap-1.5"><span aria-hidden="true" class="w-2.5 h-2.5 rounded-[3px] bg-slate-400"></span>Belum berlangsung</span>
            </span>
        </div>
        <div role="tablist" aria-label="Mesyuarat JTICT" @class([
            'grid grid-cols-1 sm:grid-cols-2 gap-2',
            'lg:grid-cols-[0.8fr_minmax(0,1fr)]' => $cols === 1,
            'lg:grid-cols-[0.8fr_repeat(2,minmax(0,1fr))]' => $cols === 2,
            'lg:grid-cols-[0.8fr_repeat(3,minmax(0,1fr))]' => $cols >= 3,
        ])>
            <button type="button" role="tab" aria-selected="{{ $allSelected ? 'true' : 'false' }}" wire:click="setMeeting('')"
                @class(['relative flex flex-col gap-1 pl-3.5 pr-3 py-2.5 rounded-xl border text-left overflow-hidden transition', $focus, 'border-green-800 bg-[#e8f3ec]' => $allSelected, 'border-slate-200 bg-white hover:border-slate-300' => ! $allSelected])>
                <span aria-hidden="true" class="absolute inset-y-0 left-0 w-1 bg-slate-300"></span>
                <span class="text-xs font-extrabold text-slate-600 leading-tight">Semua dalam proses JTICT</span>
                <span class="flex items-baseline gap-1.5"><span class="text-2xl font-black tabular-nums text-slate-900">{{ number_format($total) }}</span><span class="text-xs text-slate-500">permohonan</span></span>
                <span class="text-[11px] leading-snug text-slate-500">{{ number_format($readyTotal) }} sedia diputuskan</span>
            </button>
            @foreach ($tiles as $tile)
                @php
                    $selected = $meeting === $tile['id'];
                    $pct = $tile['total'] ? (int) round($tile['decided'] / $tile['total'] * 100) : 0;
                @endphp
                <button type="button" role="tab" aria-selected="{{ $selected ? 'true' : 'false' }}" wire:click="setMeeting('{{ $tile['id'] }}')" wire:key="mesyuarat-{{ $tile['id'] }}"
                    @class(['relative flex flex-col gap-1 pl-3.5 pr-3 py-2.5 rounded-xl border text-left overflow-hidden transition', $focus, 'border-green-800 bg-[#e8f3ec]' => $selected, 'border-slate-200 bg-white hover:border-slate-300' => ! $selected])>
                    <span aria-hidden="true" @class(['absolute inset-y-0 left-0 w-1', 'bg-green-600' => $tile['sat'], 'bg-slate-400' => ! $tile['sat']])></span>
                    <span class="text-xs font-extrabold text-slate-600 leading-tight">{{ $tile['meeting']->label() }} · {{ $tile['meeting']->meeting_date->format('d/m/Y') }}</span>
                    <span class="flex items-baseline gap-1.5"><span class="text-2xl font-black tabular-nums text-slate-900">{{ number_format($tile['count']) }}</span><span class="text-xs text-slate-500">belum diputuskan</span></span>
                    @if ($tile['sat'])
                        <span class="text-[11px] leading-snug text-slate-500">{{ $tile['days'] === 0 ? 'Bersidang hari ini' : 'Bersidang ' . $tile['days'] . ' hari lalu' }}</span>
                        <span class="mt-0.5 flex items-center gap-2">
                            <span aria-hidden="true" class="flex-1 h-1.5 rounded-full bg-slate-200 overflow-hidden"><span class="block h-full rounded-full bg-green-600" style="width: {{ $pct }}%"></span></span>
                            <span class="text-[11px] font-extrabold text-green-800 tabular-nums whitespace-nowrap">{{ $tile['decided'] }}/{{ $tile['total'] }} direkod</span>
                        </span>
                    @else
                        <span class="text-[11px] leading-snug text-slate-500">Dalam {{ $tile['days'] }} hari · keputusan belum boleh direkod</span>
                    @endif
                </button>
            @endforeach
        </div>
    </section>

    <div role="note" class="flex gap-2.5 px-3.5 py-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-[13px] leading-normal">
        <span aria-hidden="true" class="shrink-0 w-5 h-5 rounded-full bg-amber-600 text-white flex items-center justify-center text-xs font-black">!</span>
        <span>Keputusan hanya boleh direkodkan <strong>selepas tarikh mesyuarat</strong>, berdasarkan keputusan mesyuarat yang benar-benar bersidang. Keputusan yang direkodkan tidak boleh diubah atau dipadam.</span>
    </div>

    <section aria-label="Senarai permohonan JTICT" class="bg-white rounded-2xl border border-slate-200 min-w-0">
        <div role="tablist" aria-label="Kumpulan" class="flex flex-wrap gap-1 px-2.5 border-b border-[#edf2ef]">
            @foreach ($tabDefs as $key => [$label])
                @php
                    $on = $activeTab === $key;
                    $warn = $key === 'manual';
                @endphp
                <button type="button" role="tab" aria-selected="{{ $on ? 'true' : 'false' }}" wire:click="setTab('{{ $key }}')" wire:key="kumpulan-{{ $key }}"
                    @class(['inline-flex items-center gap-2 min-h-12 px-3 border-b-[3px] text-sm font-extrabold transition', $focus,
                        'text-[#0c2a1f]' => $on, 'text-slate-600 hover:text-slate-900 border-transparent' => ! $on,
                        'border-green-800' => $on && ! $warn, 'border-amber-600' => $on && $warn])>
                    {{ $label }}
                    <span @class(['px-2 py-px rounded-full text-xs tabular-nums',
                        'bg-green-800 text-white' => $on && ! $warn, 'bg-amber-600 text-white' => $on && $warn,
                        'bg-[#e8f3ec] text-green-900' => ! $on && ! $warn, 'bg-amber-100 text-amber-900' => ! $on && $warn])>{{ number_format($counts[$key]) }}</span>
                </button>
            @endforeach
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2.5 px-3.5 py-2.5 border-b border-[#edf2ef]">
            <span class="text-xs text-slate-500">{{ $tabDefs[$activeTab][1] }}</span>
            <label class="relative flex-[0_1_340px]">
                <span class="sr-only">Cari permohonan</span>
                <svg aria-hidden="true" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></svg>
                <input id="carian-jtict" type="search" wire:model.live.debounce.300ms="search" placeholder="No. rujukan atau nama projek" class="w-full pl-9 h-10 rounded-xl border-[#cfe0d6] text-sm focus:border-green-700 focus:ring-green-700/20">
            </label>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[980px] text-sm">
                <thead class="bg-[#f7faf8] text-xs text-slate-600 text-left">
                    <tr>
                        <th scope="col" class="px-4 py-2.5 font-extrabold">Permohonan</th>
                        <th scope="col" class="px-4 py-2.5 font-extrabold text-right">Anggaran kos (RM)</th>
                        <th scope="col" class="px-4 py-2.5 font-extrabold">Pra JTICT Diterima</th>
                        <th scope="col" class="px-4 py-2.5 font-extrabold">Mesyuarat JTICT</th>
                        <th scope="col" class="px-4 py-2.5"><span class="sr-only">Tindakan</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($applications as $app)
                        @php
                            $category = $app->applicationCategoryMaster?->name ?? $app->application_category;
                            $accepted = $app->latestPreJtictDecision?->decision === \App\Enums\ApplicationDecision::Accepted ? $app->latestPreJtictDecision->decision_date : null;
                            $meetingDate = $app->jtictMeeting?->meeting_date;
                            $sat = $meetingDate && $meetingDate->lte(today());
                            $days = $meetingDate ? (int) $meetingDate->copy()->startOfDay()->diffInDays(today(), true) : null;
                            $isReady = $activeTab === 'ready';
                        @endphp
                        <tr wire:key="jtict-{{ $activeTab }}-{{ $app->id }}" class="border-t border-[#f0f4f2] align-top">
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
                                @if ($activeTab === 'manual')
                                    <span class="inline-block mt-1 px-[7px] py-0.5 rounded-md bg-amber-100 text-amber-900 text-[11px] font-extrabold">! {{ $app->jtictMeetingIssue() }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right font-bold tabular-nums whitespace-nowrap">{{ number_format((float) $app->estimated_cost, 2) }}</td>
                            <td class="px-4 py-3 whitespace-nowrap tabular-nums">{{ $accepted?->format('d/m/Y') ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <span class="block text-[13px] font-extrabold text-slate-900">{{ $app->jtictMeeting?->label() ?? '-' }}</span>
                                @if ($meetingDate)
                                    <span class="block text-xs text-slate-500 tabular-nums">Tarikh mesyuarat {{ $meetingDate->format('d/m/Y') }}</span>
                                    <span @class(['block mt-0.5 text-xs font-extrabold',
                                        'text-amber-700' => $sat && $isReady && $days >= \App\Livewire\JtictList::AGING_DAYS,
                                        'text-green-800' => $sat && ! ($isReady && $days >= \App\Livewire\JtictList::AGING_DAYS),
                                        'text-slate-500' => ! $sat])>
                                        {{ $sat ? ($days === 0 ? 'Bersidang hari ini' : 'Bersidang ' . $days . ' hari lalu') : 'Dalam ' . $days . ' hari' }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                @if ($isReady)
                                    <a href="{{ route('application.view', $app->uuid) }}" aria-label="Rekod keputusan {{ $app->reference_number }}" class="inline-flex items-center min-h-9 px-3 rounded-[10px] border border-green-800 bg-green-800 hover:bg-green-900 text-white text-[13px] font-extrabold {{ $focus }}">Rekod keputusan</a>
                                @else
                                    <a href="{{ route('application.view', $app->uuid) }}" aria-label="Papar {{ $app->reference_number }}" class="inline-flex items-center min-h-9 px-3 rounded-[10px] border border-[#bbd7c6] bg-white hover:bg-[#e8f3ec] text-green-900 text-[13px] font-extrabold {{ $focus }}">Papar</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-12 text-center text-slate-500">{{ $tabDefs[$activeTab][2] }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-4 py-3 border-t border-[#edf2ef] text-[13px] text-slate-600">
            Memaparkan <strong class="text-slate-900">{{ number_format($applications->count()) }}</strong> permohonan
        </div>
    </section>
</div>
