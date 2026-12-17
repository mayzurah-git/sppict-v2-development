{{-- Paparan permohonan. Reka bentuk Semakan Permohonan, Rekod Pra JTICT dan Rekod JTICT (diluluskan 15/12/2026):
     kandungan dalam kad bernombor di kiri; panel keputusan Urus Setia melekat di kanan. Warna pautan ikut peranan. --}}
@php
    $user = auth()->user();
    $role = $user->hasRole('pentadbir_urus_setia') ? 'urus_setia' : ($user->hasRole('pengguna_biasa') ? 'pengguna' : 'pengurusan');
    $theme = [
        'urus_setia' => ['link' => 'text-green-900 hover:text-green-950', 'line' => 'border-[#edf2ef]', 'head' => 'bg-[#f7faf8]', 'button' => 'border-[#bbd7c6] text-green-900 hover:bg-[#e8f3ec]', 'navOn' => 'bg-[#e8f3ec] text-green-900', 'chip' => 'bg-[#e8f3ec] text-green-900'],
        'pengurusan' => ['link' => 'text-slate-800 hover:text-slate-950', 'line' => 'border-slate-100', 'head' => 'bg-slate-50', 'button' => 'border-slate-300 text-slate-800 hover:bg-slate-100', 'navOn' => 'bg-slate-100 text-slate-900', 'chip' => 'bg-slate-100 text-slate-800'],
        'pengguna' => ['link' => 'text-sky-800 hover:text-sky-900', 'line' => 'border-sky-100', 'head' => 'bg-sky-50/60', 'button' => 'border-sky-200 text-sky-800 hover:bg-sky-50', 'navOn' => 'bg-sky-50 text-sky-900', 'chip' => 'bg-sky-50 text-sky-800'],
    ][$role];
    $focus = 'focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400';
    $status = $application->statusEnum();

    // Panel keputusan Urus Setia mengikut peringkat; kebenaran sebenar disemak semula dalam komponen & servis.
    $panel = match (true) {
        $user->can('review', $application) => 'review',
        $user->can('decidePreJtict', $application) => 'pre',
        $user->can('decideJtict', $application) || (bool) $this->jtictPendingReason => 'jtict',
        default => null,
    };

    $activeOfficers = $this->officerHistory->whereNull('ended_at')->keyBy(fn ($officer) => $officer->role->value);
    $canManageOfficers = $user->can('manageOfficers', $application);
    $latestReview = $this->reviews->first();
    $resubmittedFrom = $status === \App\Enums\ApplicationStatus::Submitted && $latestReview?->isResubmission() ? $latestReview->from_status : null;
    $hasHistory = $this->reviews->isNotEmpty() || $this->decisionHistory->isNotEmpty();

    [$backHref, $backLabel, $crumbHref, $crumbLabel] = match (true) {
        $application->isLegacy() => [route('bank-projects.index'), '← Kembali ke Bank Projek', route('bank-projects.index'), 'Bank Projek'],
        $role === 'urus_setia' => [route('applications.all'), '← Senarai Permohonan', route('applications.all'), 'Senarai Permohonan'],
        $role === 'pengguna' => [url('/dashboard'), '← Kembali ke Dashboard', route('applications.index'), 'Senarai Permohonan'],
        default => [url('/dashboard'), '← Kembali ke Dashboard', null, null],
    };

    $sections = array_filter([
        'maklumat-am' => 'Maklumat Am',
        'perolehan-kos' => 'Perolehan & Kos',
        'perincian-item' => 'Perincian Item',
        'dokumen' => 'Dokumen',
        'pegawai' => 'Pegawai',
        'sejarah' => $hasHistory ? 'Sejarah' : null,
    ]);
    $card = 'bg-white rounded-2xl border border-slate-200 scroll-mt-4';
    $cardHead = 'flex flex-wrap items-center justify-between gap-2.5 px-4 py-3 border-b ' . $theme['line'];
    $label = 'text-xs font-semibold text-slate-500';
    $decisionInk = fn ($decision) => match ($decision) {
        \App\Enums\ApplicationDecision::Accepted, \App\Enums\ApplicationDecision::Approved => 'text-green-800',
        \App\Enums\ApplicationDecision::AmendmentRequired => 'text-orange-800',
        \App\Enums\ApplicationDecision::Review => 'text-amber-800',
        default => 'text-red-800',
    };
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-[18px]">
    {{-- Kepala --}}
    <div class="flex flex-wrap items-end justify-between gap-3.5">
        <div class="min-w-0 flex-[1_1_640px] space-y-1.5">
            <nav aria-label="Laluan" class="text-[13px] font-semibold text-slate-500">
                <a href="{{ route('dashboard') }}" class="{{ $theme['link'] }}">Papan Pemuka</a> <span aria-hidden="true">/</span>
                @if ($crumbHref)
                    <a href="{{ $crumbHref }}" class="{{ $theme['link'] }}">{{ $crumbLabel }}</a> <span aria-hidden="true">/</span>
                @endif
                {{ $application->reference_number }}
            </nav>
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-xs font-extrabold tabular-nums">{{ $application->reference_number }}</span>
                @if ($application->isLegacy())
                    <span class="text-xs font-bold text-violet-800 bg-violet-50 ring-1 ring-violet-200 px-2.5 py-1 rounded-lg">SPPICT v1</span>
                @endif
                <x-application-status-badge :status="$application->status" :label="$application->statusDisplayLabel()" />
                @if ($resubmittedFrom === \App\Enums\ApplicationStatus::PreJtictAmendment->value)
                    <span class="px-2.5 py-1 rounded-lg bg-orange-50 text-orange-800 text-xs font-extrabold">Dihantar semula selepas Pindaan Pra JTICT</span>
                @elseif ($resubmittedFrom)
                    <span class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 text-xs font-extrabold">Dihantar semula selepas pindaan</span>
                @endif
                @if ($application->jtictMeeting)
                    <span class="px-2.5 py-1 rounded-lg text-xs font-extrabold {{ $theme['chip'] }}">{{ $application->jtictMeeting->label() }}</span>
                @endif
            </div>
            <h1 class="text-[26px] font-black tracking-tight text-slate-900 break-words">{{ $application->title }}</h1>
            {{-- PP3: agensi permohonan dan pengguna yang mendaftar rekod (applicant_id) dipaparkan berasingan --}}
            <dl class="flex flex-wrap gap-x-5 gap-y-1 text-[13px]">
                <div class="flex gap-1"><dt class="text-slate-500">Jabatan/Agensi:</dt><dd class="font-bold text-slate-800">{{ $application->agency ? $application->agency->name . ' (' . $application->agency->code . ')' : '-' }}</dd></div>
                <div class="flex gap-1"><dt class="text-slate-500">Didaftarkan oleh:</dt><dd class="font-bold text-slate-800">{{ $application->applicant?->name ?? ($application->isLegacy() ? 'SPPICT v1' : '-') }}</dd></div>
                <div class="flex gap-1"><dt class="text-slate-500">Pegawai Utama:</dt><dd class="font-bold text-slate-800">{{ $activeOfficers->get(\App\Enums\OfficerRole::Primary->value)?->name ?? '-' }}</dd></div>
                <div class="flex gap-1"><dt class="text-slate-500">Dihantar pada:</dt><dd class="font-bold text-slate-800">{{ $application->created_at ? $application->created_at->format('d/m/Y h:i A') : '-' }}</dd></div>
            </dl>
        </div>
        <a href="{{ $backHref }}" class="inline-flex items-center min-h-10 px-3.5 rounded-xl border bg-white text-[13px] font-extrabold transition {{ $theme['button'] }} {{ $focus }}">{{ $backLabel }}</a>
    </div>

    @if (session()->has('review_message'))
        <div role="status" class="px-4 py-3 bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-bold rounded-xl">{{ session('review_message') }}</div>
    @endif
    @if (session()->has('review_error'))
        <div role="alert" class="px-4 py-3 bg-red-50 border border-red-200 text-red-700 text-sm font-bold rounded-xl">{{ session('review_error') }}</div>
    @endif
    @if (session()->has('message'))
        <div role="status" class="px-4 py-3 bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-bold rounded-xl">{{ session('message') }}</div>
    @endif

    {{-- BP3: maklumat rekod SPPICT v1 (Bank Projek). Rekod baca sahaja; dokumen v1 tidak dipindahkan (BP-3). --}}
    @if ($application->isLegacy())
        <div class="p-4 bg-violet-50 border border-violet-200 text-violet-950 text-[13px] rounded-xl space-y-2">
            <p><span class="font-bold">Rekod SPPICT v1.</span> Permohonan ini dipindahkan daripada SPPICT v1 ke Bank Projek dan dipaparkan untuk rujukan sahaja.</p>
            <dl class="flex flex-wrap gap-x-5 gap-y-1">
                <div class="flex gap-1"><dt class="text-violet-700">Tahun:</dt><dd class="font-semibold">{{ $application->legacy_year ?? '-' }}</dd></div>
                <div class="flex gap-1"><dt class="text-violet-700">Mesyuarat:</dt><dd class="font-semibold">{{ $application->legacy_meeting ?? '-' }}{{ $application->legacy_meeting_date ? ' (' . $application->legacy_meeting_date->format('d/m/Y') . ')' : '' }}</dd></div>
                <div class="flex gap-1"><dt class="text-violet-700">Sumber Peruntukan:</dt><dd class="font-semibold">{{ $application->legacy_funding_source ?? '-' }}</dd></div>
                @if ($application->legacy_outcome === \App\Models\Application::LEGACY_OUTCOME_CANCELLED)
                    <div class="flex gap-1"><dt class="text-violet-700">Keputusan Akhir:</dt><dd class="font-semibold">Dibatalkan (v1)</dd></div>
                @elseif ($application->legacy_outcome === \App\Models\Application::LEGACY_OUTCOME_NO_DECISION)
                    <div class="flex gap-1"><dt class="text-violet-700">Keputusan Akhir:</dt><dd class="font-semibold">Tiada Keputusan</dd></div>
                @endif
            </dl>
        </div>
    @endif

    {{-- BP3 (BP0 §F): rekod v1 Lulus tanpa Pegawai Utama berakaun v2. Urus Setia melantik melalui Kemaskini Pegawai. --}}
    @if ($application->isApprovedByJtict() && $this->awaitingV2Officer && (! $application->project || $application->project->status === \App\Enums\ProjectStatus::InProgress))
        <div class="p-4 bg-amber-50 border border-amber-200 text-amber-900 text-[13px] rounded-xl">
            <p><span class="font-bold">Menunggu Pegawai v2.</span> Pegawai dalam rekod ini belum mempunyai akaun SPPICT v2.
                @if ($canManageOfficers)
                    Lantik Pegawai Utama melalui butang "Kemaskini Pegawai" di bahagian Pegawai Bertanggungjawab supaya pemantauan projek dapat {{ $application->project ? 'diteruskan' : 'dimulakan' }}.
                @else
                    Urus Setia akan melantik Pegawai Utama v2 supaya pemantauan projek dapat {{ $application->project ? 'diteruskan' : 'dimulakan' }}.
                @endif
            </p>
        </div>
    @endif

    {{-- SP2: Pemantauan Projek bagi keputusan JTICT terkini Lulus. Kebenaran sebenar disemak di ProjectMonitoringService. --}}
    @if ($application->isApprovedByJtict())
        @php($monitoredProject = $application->project)
        @if ($monitoredProject && $user->can('view', $monitoredProject))
            <div class="p-4 bg-sky-50 border border-sky-200 text-sky-900 text-[13px] rounded-xl flex flex-col md:flex-row md:items-center justify-between gap-3">
                <p><span class="font-bold">Pemantauan Projek:</span> projek ini sedang dipantau ({{ $monitoredProject->status->label() }}).</p>
                <a href="{{ route('projects.show', $monitoredProject->uuid) }}" class="shrink-0 px-4 py-2 bg-sky-700 hover:bg-sky-800 text-white text-xs font-bold rounded-xl transition {{ $focus }}">Lihat Pemantauan Projek</a>
            </div>
        @elseif (! $monitoredProject && $user->can('start', [\App\Models\Project::class, $application]))
            <div class="p-4 bg-sky-50 border border-sky-200 text-sky-900 text-[13px] rounded-xl flex flex-col md:flex-row md:items-center justify-between gap-3">
                <p><span class="font-bold">Lulus JTICT.</span> Mulakan pemantauan dan tetapkan jadual projek.</p>
                <a href="{{ route('projects.start', $application->uuid) }}" class="shrink-0 px-4 py-2 bg-sky-700 hover:bg-sky-800 text-white text-xs font-bold rounded-xl transition {{ $focus }}">Mulakan Pemantauan</a>
            </div>
        @endif
    @endif

    {{-- PP4.3C: Salin Permohonan (keputusan JTICT Kaji Semula; O7 / O8 / O10). Kebenaran sebenar disemak di service. --}}
    @if ($this->isReviewOutcome)
        <div class="p-4 bg-amber-50 border border-amber-200 text-amber-900 text-[13px] rounded-xl flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div>
                <p class="font-bold">Keputusan JTICT: Kaji Semula</p>
                @if ($copy = $this->applicationCopy)
                    @php($copyVisible = ! $copy->trashed() && $user->can('view', $copy))
                    <p class="mt-0.5">Permohonan ini telah mempunyai salinan @if ($copyVisible)(<a href="{{ route('application.view', $copy->uuid) }}" class="font-bold underline">{{ $copy->reference_number }}</a>)@endif. Satu permohonan hanya boleh disalin sekali.</p>
                @elseif ($user->can('copy', $application))
                    <p class="mt-0.5">Permohonan ini boleh disalin sebagai Draf baharu (Fasa 1 hingga 3) untuk dikaji semula dan dihantar semula. Dokumen perlu dimuat naik semula. Permohonan asal dan keputusannya tidak berubah.</p>
                @else
                    <p class="mt-0.5">Anda tidak mempunyai kebenaran membuat salinan permohonan ini.</p>
                @endif
            </div>
            @if (! $this->applicationCopy && $user->can('copy', $application))
                <button type="button" wire:click="copyApplication" wire:confirm="Salin permohonan ini sebagai Draf baharu? Satu permohonan hanya boleh disalin sekali." wire:loading.attr="disabled" wire:target="copyApplication"
                    class="shrink-0 px-4 py-2 bg-amber-700 hover:bg-amber-800 text-white text-xs font-bold rounded-xl transition disabled:opacity-50 {{ $focus }}">Salin Permohonan</button>
            @endif
        </div>
    @endif

    @if ($source = $this->copySource)
        <div class="p-3 bg-slate-50 border border-slate-200 text-slate-700 text-[13px] rounded-xl">
            Permohonan ini disalin daripada permohonan
            @if (! $source->trashed() && $user->can('view', $source))
                <a href="{{ route('application.view', $source->uuid) }}" class="font-bold underline">{{ $source->reference_number }}</a>
            @else
                <strong>{{ $source->reference_number }}</strong>
            @endif
            (keputusan JTICT Kaji Semula).
        </div>
    @endif

    @if ($this->preJtictAmendmentDecision)
        <div class="p-4 bg-orange-50 border-l-4 border-orange-500 text-orange-900 text-[13px] rounded-xl space-y-2">
            <p class="font-bold">Keputusan Pra JTICT: Ditolak dengan Pindaan ({{ $this->preJtictAmendmentDecision->decision_date->format('d/m/Y') }}). Ulasan Urus Setia:</p>
            <p class="whitespace-pre-line">{{ $this->preJtictAmendmentDecision->remarks }}</p>
            @can('update', $application)
                <a href="{{ route('application.edit', $application->uuid) }}" class="inline-flex px-4 py-2 bg-orange-700 hover:bg-orange-800 text-white font-bold rounded-xl transition {{ $focus }}">Kemas Kini &amp; Hantar Semula</a>
            @endcan
        </div>
    @endif

    @if ($this->amendmentRemarks)
        <div class="p-4 bg-purple-50 border-l-4 border-purple-500 text-purple-900 text-[13px] rounded-xl space-y-2">
            <p class="font-bold">Permohonan ini Tidak Lengkap. Ulasan Urus Setia:</p>
            <p class="whitespace-pre-line">{{ $this->amendmentRemarks }}</p>
            @can('update', $application)
                <a href="{{ route('application.edit', $application->uuid) }}" class="inline-flex px-4 py-2 bg-purple-700 hover:bg-purple-800 text-white font-bold rounded-xl transition {{ $focus }}">Kemas Kini &amp; Hantar Semula</a>
            @endcan
        </div>
    @endif

    <div @class(['grid gap-[18px] items-start', 'lg:grid-cols-[minmax(0,1fr)_380px]' => $panel])>
        {{-- Kandungan permohonan --}}
        <div class="space-y-4 min-w-0">
            <nav aria-label="Bahagian permohonan" x-data="{ on: 'maklumat-am' }" class="flex flex-wrap gap-1.5 p-1.5 bg-white border border-slate-200 rounded-[14px]">
                @foreach ($sections as $key => $name)
                    <a href="#bahagian-{{ $key }}" x-on:click="on = '{{ $key }}'" x-bind:class="on === '{{ $key }}' ? '{{ $theme['navOn'] }}' : 'text-slate-600 hover:bg-slate-50'"
                        class="px-3 py-1.5 rounded-[10px] text-[13px] font-extrabold {{ $focus }}">{{ $name }}</a>
                @endforeach
            </nav>

            <section id="bahagian-maklumat-am" aria-labelledby="t-am" class="{{ $card }}">
                <div class="{{ $cardHead }}">
                    <h2 id="t-am" class="text-[15px] font-black text-slate-900">1 · Maklumat Am Projek</h2>
                    <span class="{{ $label }}">Kategori Permohonan: <strong class="text-slate-900">{{ $application->applicationCategoryMaster?->name ?? $application->application_category ?? '-' }}</strong></span>
                </div>
                <div class="px-4 py-3.5 space-y-3.5 text-sm leading-relaxed text-slate-700">
                    <div>
                        <p class="{{ $label }}">Ringkasan Projek</p>
                        <p class="mt-1">{{ $application->description }}</p>
                    </div>
                    <div>
                        <p class="{{ $label }}">Objektif Utama</p>
                        {{-- Teks berformat (Trix): dibersihkan oleh App\Support\RichText sebelum dipaparkan. --}}
                        <div class="trix-content mt-1">{{ \App\Support\RichText::toHtml($application->objectives) }}</div>
                    </div>
                    @if (filled($application->project_scope))
                        <div>
                            <p class="{{ $label }}">Skop Projek</p>
                            <div class="trix-content mt-1">{{ \App\Support\RichText::toHtml($application->project_scope) }}</div>
                        </div>
                    @endif
                </div>
            </section>

            <section id="bahagian-perolehan-kos" aria-labelledby="t-kos" class="{{ $card }}">
                <div class="{{ $cardHead }}"><h2 id="t-kos" class="text-[15px] font-black text-slate-900">2 · Maklumat Perolehan &amp; Kos</h2></div>
                <dl class="px-4 py-3.5 grid grid-cols-2 md:grid-cols-3 gap-x-5 gap-y-3.5">
                    <div><dt class="{{ $label }}">Jenis Perolehan</dt><dd class="text-sm font-extrabold text-slate-900">{{ $application->procurementType?->name ?? $application->procurement_type ?? '-' }}</dd></div>
                    <div><dt class="{{ $label }}">Kaedah Perolehan</dt><dd class="text-sm font-extrabold text-slate-900">{{ $application->procurementMethod?->name ?? $application->procurement_method ?? '-' }}</dd></div>
                    <div><dt class="{{ $label }}">Tempoh Pelaksanaan</dt><dd class="text-sm font-extrabold text-slate-900">{{ $application->expected_duration_months ? $application->expected_duration_months . ' Bulan' : '-' }}</dd></div>
                    <div><dt class="{{ $label }}">Anggaran Kos Siling</dt><dd class="text-sm font-extrabold text-slate-900 tabular-nums">{{ $application->ceiling_cost === null && $application->isLegacy() ? '-' : 'RM ' . number_format($application->ceiling_cost ?? 0, 2) }}</dd></div>
                    <div><dt class="{{ $label }}">Anggaran Kos Projek</dt><dd class="text-sm font-extrabold text-slate-900 tabular-nums">RM {{ number_format($application->estimated_cost, 2) }}</dd></div>
                    <div><dt class="{{ $label }}">Jumlah Keseluruhan ({{ $application->isLegacy() ? 'kos permohonan SPPICT v1' : ($application->sst_applicable ? 'termasuk SST' : 'SST tidak dikenakan') }})</dt><dd class="text-[17px] font-black text-green-800 tabular-nums">RM {{ number_format($application->total_cost ?? 0, 2) }}</dd></div>
                </dl>
            </section>

            <section id="bahagian-perincian-item" aria-labelledby="t-item" class="{{ $card }}">
                <div class="{{ $cardHead }}">
                    <h2 id="t-item" class="text-[15px] font-black text-slate-900">3 · Perincian Item Perolehan</h2>
                    <span class="{{ $label }}">{{ $application->details->count() }} item</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-[13px]">
                        <thead class="{{ $theme['head'] }} text-xs text-slate-600">
                            <tr>
                                <th scope="col" class="px-4 py-2.5 font-extrabold">Kategori</th>
                                <th scope="col" class="px-4 py-2.5 font-extrabold">Spesifikasi Teknikal</th>
                                <th scope="col" class="px-4 py-2.5 font-extrabold text-center">Kuantiti</th>
                                <th scope="col" class="px-4 py-2.5 font-extrabold text-right">Kos Seunit (RM)</th>
                                <th scope="col" class="px-4 py-2.5 font-extrabold text-right">Jumlah (RM)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($application->details as $detail)
                                <tr class="border-t border-[#f0f4f2]">
                                    <td class="px-4 py-2.5 font-bold text-slate-800">{{ $detail->projectCategory?->name ?? $detail->item_category }}</td>
                                    <td class="px-4 py-2.5 text-slate-600">{{ $detail->technical_specifications }}</td>
                                    <td class="px-4 py-2.5 text-center font-bold">{{ $detail->unit_quantity }}</td>
                                    <td class="px-4 py-2.5 text-right tabular-nums">{{ number_format($detail->unit_cost, 2) }}</td>
                                    <td class="px-4 py-2.5 text-right font-extrabold text-slate-900 tabular-nums">{{ number_format($detail->total_cost, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        {{-- BP4: SPPICT v1 tidak menyimpan jumlah kecil dan SST; jumlah kecil dikira daripada item. --}}
                        @php($legacyItemsTotal = $application->isLegacy() ? round((float) $application->details->sum('total_cost'), 2) : null)
                        <tfoot class="border-t-2 border-slate-200 text-slate-700">
                            <tr>
                                <td colspan="4" class="px-4 py-2 text-right">Jumlah Kecil</td>
                                <td class="px-4 py-2 text-right font-extrabold tabular-nums">{{ number_format($application->isLegacy() ? ($application->subtotal_cost ?? $legacyItemsTotal) : ($application->subtotal_cost ?? 0), 2) }}</td>
                            </tr>
                            <tr>
                                @if ($application->isLegacy() && $application->sst_amount === null)
                                    <td colspan="4" class="px-4 py-2 text-right">SST</td>
                                    <td class="px-4 py-2 text-right font-bold text-slate-400">Tiada data (v1)</td>
                                @elseif ($application->sst_applicable)
                                    <td colspan="4" class="px-4 py-2 text-right">SST ({{ rtrim(rtrim(number_format($application->sst_rate ?? 0, 2), '0'), '.') }}%)</td>
                                    <td class="px-4 py-2 text-right font-extrabold tabular-nums">{{ number_format($application->sst_amount ?? 0, 2) }}</td>
                                @else
                                    <td colspan="4" class="px-4 py-2 text-right">SST</td>
                                    <td class="px-4 py-2 text-right font-bold text-slate-400">Tidak dikenakan</td>
                                @endif
                            </tr>
                            <tr class="{{ $theme['head'] }}">
                                <td colspan="4" class="px-4 py-2.5 text-right font-black text-slate-900">Jumlah Keseluruhan</td>
                                <td class="px-4 py-2.5 text-right font-black text-slate-900 tabular-nums">{{ number_format($application->total_cost ?? 0, 2) }}</td>
                            </tr>
                            @if ($legacyItemsTotal !== null && $application->details->isNotEmpty() && abs($legacyItemsTotal - (float) $application->total_cost) >= 0.01)
                                <tr>
                                    <td colspan="5" class="px-4 py-2 text-right text-[11px] text-purple-800">Jumlah Keseluruhan ialah kos permohonan yang direkod dalam SPPICT v1 dan berbeza RM {{ number_format(abs($legacyItemsTotal - (float) $application->total_cost), 2) }} daripada jumlah item.</td>
                                </tr>
                            @endif
                        </tfoot>
                    </table>
                </div>
            </section>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                {{-- Dokumen --}}
                <section id="bahagian-dokumen" aria-labelledby="t-dok" class="{{ $card }}">
                    @php($canManageLegacyDocuments = $user->can('manageLegacyDocuments', $application))
                    @php($canOpenDocuments = $user->can('viewDocuments', $application))
                    <div class="{{ $cardHead }}">
                        <h2 id="t-dok" class="text-[15px] font-black text-slate-900">4 · Dokumen Sokongan</h2>
                        <span class="{{ $label }}">{{ $application->documents->count() }} fail</span>
                    </div>
                    <div class="px-3 py-2.5 space-y-2">
                        @if (! $canOpenDocuments && $application->documents->isNotEmpty())
                            <p class="text-xs text-slate-500">Dokumen hanya boleh dibuka oleh Jabatan/Agensi dan Urus Setia.</p>
                        @endif
                        @if (session()->has('document_message'))
                            <div class="p-2.5 bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold rounded-lg">{{ session('document_message') }}</div>
                        @endif
                        @if (session()->has('document_error'))
                            <div class="p-2.5 bg-red-50 border border-red-200 text-red-700 text-xs font-semibold rounded-lg">{{ session('document_error') }}</div>
                        @endif
                        @forelse ($application->documents as $doc)
                            <div wire:key="dokumen-{{ $doc->uuid }}" class="px-3 py-2.5 rounded-xl {{ $theme['head'] }} flex items-center justify-between gap-2.5">
                                <div class="min-w-0">
                                    <p class="flex items-center gap-1.5 text-[13px] font-extrabold text-slate-800">{{ $doc->typeLabel() }}
                                        @if ($doc->document_type === 'PROPOSAL_PAPER' && ! $application->isLegacy())
                                            <span class="px-1.5 rounded-md bg-amber-100 text-amber-900 text-[10px] font-extrabold">WAJIB</span>
                                        @endif
                                    </p>
                                    <p class="text-[11px] text-slate-500 break-all">{{ $doc->file_name }} ({{ number_format($doc->file_size_kb) }} KB){{ $application->isLegacy() ? ' · dimuat naik ' . $doc->created_at?->format('d/m/Y') : '' }}</p>
                                </div>
                                <div class="flex shrink-0 gap-1">
                                    @if ($canOpenDocuments)
                                        <a href="{{ route('application.document', [$application->uuid, $doc->uuid]) }}" target="_blank" class="px-2.5 py-1.5 rounded-[10px] border bg-white text-xs font-extrabold {{ $theme['button'] }} {{ $focus }}">
                                            {{ $doc->mime_type === 'application/pdf' ? 'Buka PDF' : 'Muat Turun Word' }}
                                        </a>
                                    @endif
                                    @if ($canManageLegacyDocuments)
                                        <button type="button" wire:click="deleteLegacyDocument('{{ $doc->uuid }}')" wire:confirm="Padam dokumen {{ $doc->file_name }}?" class="px-2.5 py-1.5 bg-red-50 text-red-700 text-xs font-bold rounded-[10px] hover:bg-red-100 transition {{ $focus }}">Padam</button>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="px-1 py-2 text-[13px] text-slate-500">{{ $application->isLegacy() ? 'Dokumen SPPICT v1 tidak dipindahkan. Hubungi Urus Setia jika dokumen diperlukan.' : 'Tiada dokumen dimuat naik.' }}</p>
                        @endforelse

                        {{-- BP4 (BP-3): Urus Setia memuat naik dokumen PDF pada rekod SPPICT v1 apabila diperlukan oleh Jabatan/Agensi --}}
                        @if ($canManageLegacyDocuments)
                            <form wire:submit="uploadLegacyDocument" class="pt-3 border-t border-slate-100 space-y-2">
                                <p class="text-xs font-bold text-slate-600">Muat Naik Dokumen (Urus Setia)</p>
                                <div>
                                    <label for="jenis-dokumen-v1" class="sr-only">Jenis dokumen</label>
                                    <select id="jenis-dokumen-v1" wire:model="legacyDocumentType" class="block w-full text-xs border-slate-200 rounded-lg shadow-sm focus:border-green-700 focus:ring-green-700">
                                        @foreach (\App\Services\LegacyDocumentService::TYPES as $type)
                                            <option value="{{ $type }}">{{ \App\Models\ApplicationDocument::TYPE_LABELS[$type] }}{{ $type === 'SUPPORTING_DOC' ? ' (cth. minit mesyuarat)' : '' }}</option>
                                        @endforeach
                                    </select>
                                    @error('legacyDocumentType') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label for="fail-dokumen-v1" class="sr-only">Fail PDF</label>
                                    <input id="fail-dokumen-v1" type="file" accept="application/pdf,.pdf" wire:model="legacyDocument" class="block w-full text-xs text-slate-600 file:mr-2 file:px-3 file:py-1 file:rounded-lg file:border-0 file:bg-slate-100 file:text-slate-700 file:font-bold">
                                    <p class="text-[11px] text-slate-500 mt-0.5">PDF sahaja, maksimum 25MB.</p>
                                    @error('legacyDocument') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
                                </div>
                                <button type="submit" wire:loading.attr="disabled" wire:target="legacyDocument,uploadLegacyDocument" class="px-3 py-1.5 bg-green-800 hover:bg-green-900 text-white text-xs font-bold rounded-lg transition disabled:opacity-50 {{ $focus }}">Muat Naik</button>
                            </form>
                        @endif
                    </div>
                </section>

                {{-- Pegawai --}}
                <section id="bahagian-pegawai" aria-labelledby="t-peg" class="{{ $card }}">
                    <div class="{{ $cardHead }}"><h2 id="t-peg" class="text-[15px] font-black text-slate-900">5 · Pegawai Bertanggungjawab</h2></div>
                    <div class="px-4 py-3 space-y-3 text-[13px]">
                        @foreach (\App\Enums\OfficerRole::cases() as $officerRole)
                            @php($officer = $activeOfficers->get($officerRole->value))
                            @continue(! $officer && $officerRole === \App\Enums\OfficerRole::Secondary && ! $canManageOfficers)
                            <div class="space-y-0.5 {{ $loop->first ? '' : 'border-t border-[#f0f4f2] pt-3' }}">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="{{ $label }}">{{ $officerRole->label() }}</p>
                                    @if ($canManageOfficers)
                                        <button type="button" wire:click="openHandoverModal('{{ $officerRole->value }}')" class="px-2.5 py-1 bg-amber-50 text-amber-800 font-bold rounded-lg hover:bg-amber-100 transition text-[11px] {{ $focus }}">
                                            {{ $officer ? '⇄ Kemaskini Pegawai' : '+ Tambah Pegawai' }}
                                        </button>
                                    @endif
                                </div>
                                @if ($officer)
                                    <p class="text-sm font-extrabold text-slate-900">{{ $officer->name }}
                                        @if ($officer->user_id === null && $application->isLegacy())
                                            <span class="ml-1 px-1.5 py-0.5 bg-violet-50 text-violet-800 ring-1 ring-violet-200 font-bold rounded text-[10px]">{{ $officer->handover_remarks ?: 'SPPICT v1' }}</span>
                                        @endif
                                    </p>
                                    <p class="text-slate-600">{{ $officer->position }}{{ $officer->grade ? " ({$officer->grade})" : '' }}</p>
                                    <p class="text-slate-600">{{ $officer->email ?: '-' }} · {{ $officer->phone ?: '-' }}</p>
                                    @if ($officer->started_at)
                                        <p class="text-[11px] text-slate-500">Bertanggungjawab sejak {{ $officer->started_at->format('d/m/Y') }}</p>
                                    @endif
                                @else
                                    <p class="text-slate-500 italic">Tiada pegawai dilantik.</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </section>
            </div>

            {{-- Sejarah Pegawai Bertanggungjawab --}}
            @if ($this->officerHistory->whereNotNull('ended_at')->isNotEmpty())
                <section aria-labelledby="t-sej-peg" class="{{ $card }}">
                    <div class="{{ $cardHead }}"><h2 id="t-sej-peg" class="text-[15px] font-black text-slate-900">Sejarah Pegawai Bertanggungjawab</h2></div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="{{ $theme['head'] }} text-slate-600">
                                <tr>
                                    <th scope="col" class="px-4 py-2.5 font-extrabold">Pegawai</th>
                                    <th scope="col" class="px-4 py-2.5 font-extrabold">Peranan</th>
                                    <th scope="col" class="px-4 py-2.5 font-extrabold">Tempoh</th>
                                    <th scope="col" class="px-4 py-2.5 font-extrabold">Sebab / Catatan Serahan</th>
                                    <th scope="col" class="px-4 py-2.5 font-extrabold">Direkod Oleh</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($this->officerHistory as $officer)
                                    <tr class="border-t border-[#f0f4f2] {{ $officer->isActive() ? 'bg-emerald-50/40' : '' }}">
                                        <td class="px-4 py-2.5">
                                            <p class="font-semibold text-slate-800">{{ $officer->name }}</p>
                                            <p class="text-[11px] text-slate-500">{{ $officer->position }}{{ $officer->grade ? " ({$officer->grade})" : '' }}</p>
                                        </td>
                                        <td class="px-4 py-2.5 text-slate-600">{{ $officer->role->label() }}</td>
                                        <td class="px-4 py-2.5 text-slate-600 whitespace-nowrap">
                                            {{ $officer->started_at?->format('d/m/Y') ?? '-' }} –
                                            @if ($officer->isActive())
                                                <span class="px-1.5 py-0.5 bg-emerald-100 text-emerald-700 font-bold rounded text-[10px]">Aktif</span>
                                            @else
                                                {{ $officer->ended_at->format('d/m/Y') }}
                                            @endif
                                        </td>
                                        <td class="px-4 py-2.5 text-slate-600">
                                            <p>{{ $officer->end_reason?->label() ?? '-' }}</p>
                                            @if ($officer->handover_remarks)
                                                <p class="text-[11px] text-slate-500 mt-0.5">{{ $officer->handover_remarks }}</p>
                                            @endif
                                        </td>
                                        <td class="px-4 py-2.5 text-[11px] text-slate-500">
                                            <p>Lantik: {{ $officer->assigner?->name ?? '-' }}</p>
                                            @unless ($officer->isActive())
                                                <p>Tamat: {{ $officer->ender?->name ?? '-' }}</p>
                                            @endunless
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            {{-- 6 · Sejarah: semakan PP2 (terkini dahulu) dan keputusan PP4 (kronologi). Nama individu & masa rekod hanya kepada Urus Setia. --}}
            @if ($hasHistory)
                @php($showActorNames = $user->hasRole('pentadbir_urus_setia'))
                <section id="bahagian-sejarah" aria-labelledby="t-sej" class="{{ $card }}">
                    <div class="{{ $cardHead }}">
                        <h2 id="t-sej" class="text-[15px] font-black text-slate-900">6 · {{ $this->decisionHistory->isNotEmpty() ? 'Sejarah Semakan & Keputusan' : 'Sejarah Semakan' }}</h2>
                    </div>
                    <div class="px-4 py-3.5 space-y-4">
                        @if ($this->reviews->isNotEmpty())
                            <div>
                                @if ($this->decisionHistory->isNotEmpty())
                                    <h3 class="mb-2 text-xs font-extrabold text-slate-600">Sejarah Semakan <span class="font-semibold text-slate-500">(terkini dahulu)</span></h3>
                                @endif
                                <ol>
                                    @foreach ($this->reviews as $review)
                                        @php($dot = ['COMPLETE' => 'bg-green-600', 'NEEDS_AMENDMENT' => 'bg-purple-500'][$review->toStatus()?->value] ?? 'bg-blue-600')
                                        <li wire:key="review-{{ $review->id }}" class="relative pl-6 pb-3.5 last:pb-0">
                                            <span aria-hidden="true" class="absolute left-1 top-1.5 w-2.5 h-2.5 rounded-full {{ $dot }}"></span>
                                            @unless ($loop->last)<span aria-hidden="true" class="absolute left-2 top-[18px] bottom-0 w-0.5 bg-slate-200"></span>@endunless
                                            <div class="flex flex-wrap items-center gap-2 text-[13px]">
                                                <span class="font-extrabold text-slate-900">{{ $review->actionLabel() }}</span>
                                                @if ($loop->first)
                                                    <span class="px-2 py-px bg-blue-100 text-blue-900 font-extrabold rounded-full text-[11px]">Terkini</span>
                                                @endif
                                                <span class="text-slate-500 tabular-nums">{{ $review->created_at->format('d/m/Y h:i A') }}</span>
                                                <span class="text-slate-500">· {{ $review->actorRoleLabel() }}{{ $showActorNames && $review->user ? ': ' . $review->user->name : '' }}</span>
                                            </div>
                                            @if ($review->remarks)
                                                <p class="mt-1 text-[13px] text-slate-700 whitespace-pre-line">{{ $review->remarks }}</p>
                                            @endif
                                        </li>
                                    @endforeach
                                </ol>
                            </div>
                        @endif

                        @if ($this->decisionHistory->isNotEmpty())
                            <div @class(['pt-4 border-t border-[#f0f4f2]' => $this->reviews->isNotEmpty()])>
                                <h3 class="mb-2 text-xs font-extrabold text-slate-600">Sejarah Keputusan Permohonan <span class="font-semibold text-slate-500">(kronologi)</span></h3>
                                <ol class="space-y-2">
                                    @foreach ($this->decisionHistory as $record)
                                        <li wire:key="decision-{{ $record->id }}" class="text-[13px] p-3 rounded-xl {{ $loop->last ? 'bg-slate-50 border border-slate-200' : 'border border-transparent' }}">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span @class([
                                                    'px-2 py-0.5 font-bold rounded-full text-[11px]',
                                                    'bg-green-100 text-green-900' => $record->stage === \App\Enums\DecisionStage::PreJtict,
                                                    'bg-indigo-100 text-indigo-900' => $record->stage === \App\Enums\DecisionStage::Jtict,
                                                ])>{{ $record->stage === \App\Enums\DecisionStage::Jtict ? 'Mesyuarat JTICT' : 'Pra JTICT' }}</span>
                                                <span class="font-extrabold {{ $decisionInk($record->decision) }}">{{ $record->decision->label() }}</span>
                                                @if ($loop->last)
                                                    <span class="px-2 py-px bg-blue-100 text-blue-900 font-extrabold rounded-full text-[11px]">Terkini</span>
                                                @endif
                                                <span class="text-slate-600">Tarikh keputusan: {{ $record->decision_date->format('d/m/Y') }}</span>
                                            </div>
                                            <dl class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-slate-500">
                                                @if ($record->meeting)
                                                    <div class="flex gap-1"><dt>Mesyuarat:</dt><dd class="text-slate-700">{{ $record->meeting->label() }} ({{ $record->meeting->meeting_date->format('d/m/Y') }})</dd></div>
                                                @endif
                                                <div class="flex gap-1"><dt>Direkodkan oleh:</dt><dd class="text-slate-700">{{ $record->decided_by === null && $application->isLegacy() ? 'SPPICT v1' : ($showActorNames && $record->decidedBy ? $record->decidedBy->name : 'Urus Setia') }}</dd></div>
                                                @if ($showActorNames)
                                                    <div class="flex gap-1"><dt>Masa rekod:</dt><dd class="text-slate-700">{{ $record->created_at->format('d/m/Y h:i A') }}</dd></div>
                                                @endif
                                            </dl>
                                            <p class="mt-1 {{ $record->remarks ? 'text-slate-700 whitespace-pre-line' : 'text-slate-400 italic' }}">{{ $record->remarks ?: 'Tiada ulasan.' }}</p>
                                        </li>
                                    @endforeach
                                </ol>
                            </div>
                        @endif
                    </div>
                </section>
            @endif

            {{-- BP3: sejarah keputusan SPPICT v1 seperti asal (legacy_application_decisions; termasuk "Batal"). --}}
            @if ($this->legacyDecisionHistory->isNotEmpty())
                <section aria-labelledby="t-sej-v1" class="bg-white rounded-2xl border border-violet-100">
                    <div class="{{ $cardHead }}"><h2 id="t-sej-v1" class="text-[15px] font-black text-slate-900">Sejarah Keputusan SPPICT v1</h2></div>
                    <ol class="px-4 py-3 space-y-2">
                        @foreach ($this->legacyDecisionHistory as $legacy)
                            <li wire:key="legacy-decision-{{ $legacy->id }}" class="text-[13px] p-3 rounded-xl {{ $loop->last ? 'bg-violet-50/60 border border-violet-100' : 'border border-transparent' }}">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2 py-0.5 font-bold rounded-full text-[11px] bg-violet-100 text-violet-900">{{ $legacy->stage }}</span>
                                    <span class="font-bold text-slate-800">{{ $legacy->status }}</span>
                                    @if ($legacy->cancelled_flag)
                                        <span class="px-2 py-0.5 bg-slate-200 text-slate-700 font-bold rounded-full text-[11px]">Batal</span>
                                    @endif
                                    <span class="text-slate-600">Tarikh keputusan: {{ $legacy->decision_date?->format('d/m/Y') ?? '-' }}</span>
                                    <span class="text-slate-400">• Direkodkan oleh: SPPICT v1</span>
                                </div>
                                <p class="mt-1 {{ $legacy->remarks ? 'text-slate-700 whitespace-pre-line' : 'text-slate-400 italic' }}">{{ $legacy->remarks ?: 'Tiada ulasan.' }}</p>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif
        </div>

        {{-- Panel keputusan Urus Setia (melekat) --}}
        @if ($panel)
            @include('livewire.partials.application-decision-panel', ['panel' => $panel, 'focus' => $focus])
        @endif
    </div>

    @include('livewire.partials.application-decision-dialogs', ['focus' => $focus, 'activeOfficers' => $activeOfficers])
</div>
