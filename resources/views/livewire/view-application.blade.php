<div class="max-w-5xl mx-auto p-6 space-y-6">
    <!-- Header & Navigasi -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-white p-6 rounded-2xl shadow-sm border border-slate-100">
        <div>
            <div class="flex items-center space-x-2">
                <span class="text-xs font-bold text-blue-600 bg-blue-50 px-2.5 py-1 rounded-md">{{ $application->reference_number }}</span>
                @if ($application->isLegacy())
                    <span class="text-xs font-bold text-violet-800 bg-violet-50 ring-1 ring-violet-200 px-2.5 py-1 rounded-md">SPPICT v1</span>
                @endif
                <x-application-status-badge :status="$application->status" :label="$application->statusDisplayLabel()" />
                <span class="text-xs text-slate-400">• Dihantar pada {{ $application->created_at ? $application->created_at->format('d/m/Y h:i A') : '-' }}</span>
                @if ($application->jtictMeeting)
                    <span class="text-xs font-bold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-md">{{ $application->jtictMeeting->label() }}</span>
                @endif
            </div>
            <h2 class="text-xl font-black text-slate-800 mt-2">{{ $application->title }}</h2>
            {{-- PP3: agensi permohonan dan pengguna yang mendaftar rekod (applicant_id) dipaparkan berasingan --}}
            <dl class="mt-1.5 flex flex-wrap gap-x-5 gap-y-1 text-xs">
                <div class="flex gap-1"><dt class="text-slate-400">Jabatan/Agensi:</dt><dd class="font-semibold text-slate-700">{{ $application->agency ? $application->agency->name . ' (' . $application->agency->code . ')' : '-' }}</dd></div>
                <div class="flex gap-1"><dt class="text-slate-400">Didaftarkan oleh:</dt><dd class="font-semibold text-slate-700">{{ $application->applicant?->name ?? ($application->isLegacy() ? 'SPPICT v1' : '-') }}</dd></div>
                <div class="flex gap-1"><dt class="text-slate-400">Pegawai Utama:</dt><dd class="font-semibold text-slate-700">{{ $this->officerHistory->whereNull('ended_at')->first(fn ($officer) => $officer->role === \App\Enums\OfficerRole::Primary)?->name ?? '-' }}</dd></div>
            </dl>
        </div>
        @if ($application->isLegacy())
            <a href="{{ route('bank-projects.index') }}" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">
                ← Kembali ke Bank Projek
            </a>
        @else
            <a href="{{ url('/dashboard') }}" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">
                ← Kembali ke Dashboard
            </a>
        @endif
    </div>

    {{-- BP3: maklumat rekod SPPICT v1 (Bank Projek). Rekod baca sahaja; dokumen v1 tidak dipindahkan (BP-3). --}}
    @if ($application->isLegacy())
        <div class="p-4 bg-violet-50 border border-violet-200 text-violet-950 text-xs rounded-xl space-y-2">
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
        <div class="p-4 bg-amber-50 border border-amber-200 text-amber-900 text-xs rounded-xl">
            <p><span class="font-bold">Menunggu Pegawai v2.</span> Pegawai dalam rekod ini belum mempunyai akaun SPPICT v2.
                @if (auth()->user()->can('manageOfficers', $application))
                    Lantik Pegawai Utama melalui butang "Kemaskini Pegawai" di bahagian Pegawai Bertanggungjawab supaya pemantauan projek dapat {{ $application->project ? 'diteruskan' : 'dimulakan' }}.
                @else
                    Urus Setia akan melantik Pegawai Utama v2 supaya pemantauan projek dapat {{ $application->project ? 'diteruskan' : 'dimulakan' }}.
                @endif
            </p>
        </div>
    @endif

    <!-- PP2: Semakan Kelengkapan -->
    @if (session()->has('review_message'))
        <div class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold rounded-xl">{{ session('review_message') }}</div>
    @endif
    @if (session()->has('review_error'))
        <div class="p-3 bg-red-50 border border-red-200 text-red-700 text-xs font-semibold rounded-xl">{{ session('review_error') }}</div>
    @endif

    @can('review', $application)
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-blue-200 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h3 class="text-sm font-bold text-slate-800">Semakan Kelengkapan</h3>
                <p class="text-xs text-slate-500 mt-0.5">Teliti maklumat dan dokumen permohonan di bawah sebelum membuat keputusan. "Lengkap" bukan keputusan kelulusan mesyuarat.</p>
            </div>
            <div class="flex gap-2 shrink-0">
                <button type="button" wire:click="openReviewModal('NEEDS_AMENDMENT')" class="px-4 py-2 bg-purple-50 hover:bg-purple-100 text-purple-800 border border-purple-200 text-xs font-bold rounded-xl transition">Tandakan Tidak Lengkap</button>
                <button type="button" wire:click="openReviewModal('COMPLETE')" class="px-4 py-2 bg-cyan-700 hover:bg-cyan-800 text-white text-xs font-bold rounded-xl transition">Tandakan Lengkap</button>
            </div>
        </div>
    @endcan

    {{-- PP4.2: keputusan Pra JTICT (Urus Setia; status Lengkap). Kebenaran sebenar disemak di service. --}}
    @can('decidePreJtict', $application)
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-green-200 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h3 class="text-sm font-bold text-slate-800">Keputusan Pra JTICT</h3>
                <p class="text-xs text-slate-500 mt-0.5">Permohonan telah disahkan Lengkap. Teliti maklumat dan dokumen di bawah sebelum merekod keputusan Pra JTICT. Keputusan yang direkodkan tidak boleh diubah atau dipadam.</p>
            </div>
            <div class="flex flex-wrap gap-2 shrink-0">
                <button type="button" wire:click="openPreJtictModal('REJECTED')" class="px-4 py-2 bg-red-50 hover:bg-red-100 text-red-800 border border-red-200 text-xs font-bold rounded-xl transition">Ditolak</button>
                <button type="button" wire:click="openPreJtictModal('AMENDMENT_REQUIRED')" class="px-4 py-2 bg-orange-50 hover:bg-orange-100 text-orange-800 border border-orange-200 text-xs font-bold rounded-xl transition">Ditolak dengan Pindaan</button>
                {{-- PP4.3A (PP42B-01): Diterima hanya bagi Mesyuarat JTICT yang sah (Aktif, belum berlalu) --}}
                <button type="button" wire:click="openPreJtictModal('ACCEPTED')" @disabled($this->preJtictAcceptanceBlocker) title="{{ $this->preJtictAcceptanceBlocker }}" class="px-4 py-2 bg-green-800 hover:bg-green-900 text-white text-xs font-bold rounded-xl transition disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-green-800">Diterima</button>
            </div>
        </div>
        @if ($this->preJtictAcceptanceBlocker)
            <div class="-mt-3 p-3 bg-amber-50 border border-amber-200 text-amber-900 text-xs rounded-xl">
                <p class="font-bold">Keputusan Diterima tidak dibenarkan: {{ $this->preJtictAcceptanceBlocker }}</p>
                <p class="mt-0.5">Gunakan Ditolak dengan Pindaan supaya pemohon meminda dan menghantar semula permohonan ke Mesyuarat JTICT yang dibuka, atau Ditolak.</p>
            </div>
        @endif
    @endcan

    {{-- PP4.3A: keputusan Mesyuarat JTICT (Urus Setia; Dalam Proses JTICT; mesyuarat telah berlangsung). Kebenaran sebenar disemak di service. --}}
    @can('decideJtict', $application)
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-indigo-200 space-y-4">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-800">Keputusan Mesyuarat JTICT</h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        {{ $application->jtictMeeting->label() }} · Tarikh mesyuarat {{ $application->jtictMeeting->meeting_date->format('d/m/Y') }}.
                        Keputusan yang direkodkan tidak boleh diubah atau dipadam.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2 shrink-0">
                    <button type="button" wire:click="openJtictModal('NOT_APPROVED')" class="px-4 py-2 bg-red-50 hover:bg-red-100 text-red-800 border border-red-200 text-xs font-bold rounded-xl transition">Tidak Lulus</button>
                    <button type="button" wire:click="openJtictModal('REVIEW')" class="px-4 py-2 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-bold rounded-xl transition">Kaji Semula</button>
                    <button type="button" wire:click="openJtictModal('APPROVED')" class="px-4 py-2 bg-indigo-800 hover:bg-indigo-900 text-white text-xs font-bold rounded-xl transition">Lulus</button>
                </div>
            </div>
            <p class="p-3 bg-indigo-50 border border-indigo-200 text-indigo-900 text-xs rounded-xl">Rekod keputusan hanya selepas Mesyuarat JTICT benar-benar bersidang, berdasarkan keputusan mesyuarat.</p>
        </div>
    @elseif ($this->jtictPendingReason)
        <div class="p-4 bg-slate-50 border border-slate-200 text-slate-700 text-xs rounded-xl">
            <p class="font-bold">Keputusan Mesyuarat JTICT belum boleh direkodkan.</p>
            <p class="mt-0.5">{{ $this->jtictPendingReason }}</p>
        </div>
    @endcan

    {{-- SP2: Pemantauan Projek bagi keputusan JTICT terkini Lulus. Kebenaran sebenar disemak di ProjectMonitoringService. --}}
    @if ($application->isApprovedByJtict())
        @php($monitoredProject = $application->project)
        @if ($monitoredProject && auth()->user()->can('view', $monitoredProject))
            <div class="p-4 bg-sky-50 border border-sky-200 text-sky-900 text-xs rounded-xl flex flex-col md:flex-row md:items-center justify-between gap-3">
                <p><span class="font-bold">Pemantauan Projek:</span> projek ini sedang dipantau ({{ $monitoredProject->status->label() }}).</p>
                <a href="{{ route('projects.show', $monitoredProject->uuid) }}" class="shrink-0 px-4 py-2 bg-sky-700 hover:bg-sky-800 text-white text-xs font-bold rounded-xl transition">Lihat Pemantauan Projek</a>
            </div>
        @elseif (! $monitoredProject && auth()->user()->can('start', [\App\Models\Project::class, $application]))
            <div class="p-4 bg-sky-50 border border-sky-200 text-sky-900 text-xs rounded-xl flex flex-col md:flex-row md:items-center justify-between gap-3">
                <p><span class="font-bold">Lulus JTICT.</span> Mulakan pemantauan dan tetapkan jadual projek.</p>
                <a href="{{ route('projects.start', $application->uuid) }}" class="shrink-0 px-4 py-2 bg-sky-700 hover:bg-sky-800 text-white text-xs font-bold rounded-xl transition">Mulakan Pemantauan</a>
            </div>
        @endif
    @endif

    {{-- PP4.3C: Salin Permohonan (keputusan JTICT Kaji Semula; O7 / O8 / O10). Kebenaran sebenar disemak di service. --}}
    @if ($this->isReviewOutcome)
        <div class="p-4 bg-amber-50 border border-amber-200 text-amber-900 text-xs rounded-xl flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div>
                <p class="font-bold">Keputusan JTICT: Kaji Semula</p>
                @if ($copy = $this->applicationCopy)
                    @php($copyVisible = ! $copy->trashed() && auth()->user()->can('view', $copy))
                    <p class="mt-0.5">Permohonan ini telah mempunyai salinan @if ($copyVisible)(<a href="{{ route('application.view', $copy->uuid) }}" class="font-bold underline">{{ $copy->reference_number }}</a>)@endif. Satu permohonan hanya boleh disalin sekali.</p>
                @elseif (auth()->user()->can('copy', $application))
                    <p class="mt-0.5">Permohonan ini boleh disalin sebagai Draf baharu (Fasa 1 hingga 3) untuk dikaji semula dan dihantar semula. Dokumen perlu dimuat naik semula. Permohonan asal dan keputusannya tidak berubah.</p>
                @else
                    <p class="mt-0.5">Anda tidak mempunyai kebenaran membuat salinan permohonan ini.</p>
                @endif
            </div>
            @if (! $this->applicationCopy && auth()->user()->can('copy', $application))
                <button type="button" wire:click="copyApplication" wire:confirm="Salin permohonan ini sebagai Draf baharu? Satu permohonan hanya boleh disalin sekali." wire:loading.attr="disabled" wire:target="copyApplication"
                    class="shrink-0 px-4 py-2 bg-amber-700 hover:bg-amber-800 text-white text-xs font-bold rounded-xl transition disabled:opacity-50">Salin Permohonan</button>
            @endif
        </div>
    @endif

    @if ($source = $this->copySource)
        <div class="p-3 bg-slate-50 border border-slate-200 text-slate-700 text-xs rounded-xl">
            Permohonan ini disalin daripada permohonan
            @if (! $source->trashed() && auth()->user()->can('view', $source))
                <a href="{{ route('application.view', $source->uuid) }}" class="font-bold underline">{{ $source->reference_number }}</a>
            @else
                <strong>{{ $source->reference_number }}</strong>
            @endif
            (keputusan JTICT Kaji Semula).
        </div>
    @endif

    @if ($this->preJtictAmendmentDecision)
        <div class="p-4 bg-orange-50 border-l-4 border-orange-500 text-orange-900 text-xs rounded-xl space-y-2">
            <p class="font-bold">Keputusan Pra JTICT: Ditolak dengan Pindaan ({{ $this->preJtictAmendmentDecision->decision_date->format('d/m/Y') }}). Ulasan Urus Setia:</p>
            <p class="whitespace-pre-line">{{ $this->preJtictAmendmentDecision->remarks }}</p>
            @can('update', $application)
                <a href="{{ route('application.edit', $application->uuid) }}" class="inline-flex px-4 py-2 bg-orange-700 hover:bg-orange-800 text-white font-bold rounded-xl transition">Kemas Kini &amp; Hantar Semula</a>
            @endcan
        </div>
    @endif

    @if ($this->amendmentRemarks)
        <div class="p-4 bg-purple-50 border-l-4 border-purple-500 text-purple-900 text-xs rounded-xl space-y-2">
            <p class="font-bold">Permohonan ini Tidak Lengkap. Ulasan Urus Setia:</p>
            <p class="whitespace-pre-line">{{ $this->amendmentRemarks }}</p>
            @can('update', $application)
                <a href="{{ route('application.edit', $application->uuid) }}" class="inline-flex px-4 py-2 bg-purple-700 hover:bg-purple-800 text-white font-bold rounded-xl transition">Kemas Kini &amp; Hantar Semula</a>
            @endcan
        </div>
    @endif

    <!-- Ringkasan Fasa 1 & 2 -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 space-y-4">
            <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider border-b pb-2">Maklumat Am Projek</h3>
            <div>
                <p class="text-[11px] text-slate-400">Kategori Permohonan</p>
                <p class="text-xs font-bold text-slate-800">{{ $application->applicationCategoryMaster?->name ?? $application->application_category ?? '-' }}</p>
            </div>
            <div>
                <p class="text-[11px] text-slate-400">Ringkasan Projek</p>
                <p class="text-xs text-slate-700 leading-relaxed mt-1">{{ $application->description }}</p>
            </div>
            <div>
                <p class="text-[11px] text-slate-400">Objektif Utama</p>
                {{-- Teks berformat (Trix): dibersihkan oleh App\Support\RichText sebelum dipaparkan. --}}
                <div class="trix-content text-xs text-slate-700 leading-relaxed mt-1">{{ \App\Support\RichText::toHtml($application->objectives) }}</div>
            </div>
            @if (filled($application->project_scope))
                <div>
                    <p class="text-[11px] text-slate-400">Skop Projek</p>
                    <div class="trix-content text-xs text-slate-700 leading-relaxed mt-1">{{ \App\Support\RichText::toHtml($application->project_scope) }}</div>
                </div>
            @endif
        </div>

        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 space-y-4">
            <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider border-b pb-2">Maklumat Perolehan & Kos</h3>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <p class="text-[11px] text-slate-400">Jenis Perolehan</p>
                    <p class="text-xs font-bold text-slate-800">{{ $application->procurementType?->name ?? $application->procurement_type ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-[11px] text-slate-400">Kaedah Perolehan</p>
                    <p class="text-xs font-bold text-slate-800">{{ $application->procurementMethod?->name ?? $application->procurement_method ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-[11px] text-slate-400">Anggaran Kos Siling</p>
                    <p class="text-xs font-bold text-slate-800">{{ $application->ceiling_cost === null && $application->isLegacy() ? '-' : 'RM ' . number_format($application->ceiling_cost ?? 0, 2) }}</p>
                </div>
                <div>
                    <p class="text-[11px] text-slate-400">Anggaran Kos Projek</p>
                    <p class="text-xs font-bold text-slate-800">RM {{ number_format($application->estimated_cost, 2) }}</p>
                </div>
                <div>
                    <p class="text-[11px] text-slate-400">Jumlah Keseluruhan ({{ $application->isLegacy() ? 'kos permohonan SPPICT v1' : ($application->sst_applicable ? 'termasuk SST' : 'SST tidak dikenakan') }})</p>
                    <p class="text-sm font-black text-emerald-600">RM {{ number_format($application->total_cost ?? 0, 2) }}</p>
                </div>
                <div>
                    <p class="text-[11px] text-slate-400">Tempoh Pelaksanaan</p>
                    <p class="text-xs font-bold text-slate-800">{{ $application->expected_duration_months ? $application->expected_duration_months . ' Bulan' : '-' }}</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Perincian Item Projek (Fasa 3) -->
    <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 space-y-4">
        <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider border-b pb-2">Perincian Item Perolehan</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 font-bold">
                    <tr>
                        <th class="p-2.5">Kategori</th>
                        <th class="p-2.5">Spesifikasi Teknikal</th>
                        <th class="p-2.5 text-center">Kuantiti</th>
                        <th class="p-2.5 text-right">Kos Seunit (RM)</th>
                        <th class="p-2.5 text-right">Jumlah (RM)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($application->details as $detail)
                        <tr>
                            <td class="p-2.5 font-semibold text-slate-700">{{ $detail->projectCategory?->name ?? $detail->item_category }}</td>
                            <td class="p-2.5 text-slate-600">{{ $detail->technical_specifications }}</td>
                            <td class="p-2.5 text-center font-bold">{{ $detail->unit_quantity }}</td>
                            <td class="p-2.5 text-right">{{ number_format($detail->unit_cost, 2) }}</td>
                            <td class="p-2.5 text-right font-bold text-slate-800">{{ number_format($detail->total_cost, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                {{-- BP4: SPPICT v1 tidak menyimpan jumlah kecil dan SST; jumlah kecil dikira daripada item. --}}
                @php($legacyItemsTotal = $application->isLegacy() ? round((float) $application->details->sum('total_cost'), 2) : null)
                <tfoot class="border-t-2 border-slate-200 text-slate-700">
                    <tr>
                        <td colspan="4" class="p-2.5 text-right">Jumlah Kecil</td>
                        <td class="p-2.5 text-right font-bold">{{ number_format($application->isLegacy() ? ($application->subtotal_cost ?? $legacyItemsTotal) : ($application->subtotal_cost ?? 0), 2) }}</td>
                    </tr>
                    <tr>
                        @if ($application->isLegacy() && $application->sst_amount === null)
                            <td colspan="4" class="p-2.5 text-right">SST</td>
                            <td class="p-2.5 text-right font-bold text-slate-400">Tiada data (v1)</td>
                        @elseif ($application->sst_applicable)
                            <td colspan="4" class="p-2.5 text-right">SST ({{ rtrim(rtrim(number_format($application->sst_rate ?? 0, 2), '0'), '.') }}%)</td>
                            <td class="p-2.5 text-right font-bold">{{ number_format($application->sst_amount ?? 0, 2) }}</td>
                        @else
                            <td colspan="4" class="p-2.5 text-right">SST</td>
                            <td class="p-2.5 text-right font-bold text-slate-400">Tidak dikenakan</td>
                        @endif
                    </tr>
                    <tr class="bg-slate-50">
                        <td colspan="4" class="p-2.5 text-right font-bold text-slate-900">Jumlah Keseluruhan</td>
                        <td class="p-2.5 text-right font-black text-slate-900">{{ number_format($application->total_cost ?? 0, 2) }}</td>
                    </tr>
                    @if ($legacyItemsTotal !== null && $application->details->isNotEmpty() && abs($legacyItemsTotal - (float) $application->total_cost) >= 0.01)
                        <tr>
                            <td colspan="5" class="p-2.5 text-right text-[11px] text-purple-800">Jumlah Keseluruhan ialah kos permohonan yang direkod dalam SPPICT v1 dan berbeza RM {{ number_format(abs($legacyItemsTotal - (float) $application->total_cost), 2) }} daripada jumlah item.</td>
                        </tr>
                    @endif
                </tfoot>
            </table>
        </div>
    </div>

    <!-- Dokumen Sokongan & Pegawai (Fasa 4 & 5) -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 space-y-3">
            <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider border-b pb-2">Dokumen Sokongan</h3>
            @php($canManageLegacyDocuments = auth()->user()->can('manageLegacyDocuments', $application))
            @php($canOpenDocuments = auth()->user()->can('viewDocuments', $application))
            @if (! $canOpenDocuments && $application->documents->isNotEmpty())
                <p class="text-[11px] text-slate-500">Dokumen hanya boleh dibuka oleh Jabatan/Agensi dan Urus Setia.</p>
            @endif
            @if (session()->has('document_message'))
                <div class="p-2.5 bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold rounded-lg">{{ session('document_message') }}</div>
            @endif
            @if (session()->has('document_error'))
                <div class="p-2.5 bg-red-50 border border-red-200 text-red-700 text-xs font-semibold rounded-lg">{{ session('document_error') }}</div>
            @endif
            @forelse ($application->documents as $doc)
                <div wire:key="dokumen-{{ $doc->uuid }}" class="p-3 bg-slate-50 rounded-xl flex items-center justify-between gap-2 text-xs">
                    <div class="min-w-0">
                        <p class="font-bold text-slate-800">{{ $doc->typeLabel() }}</p>
                        <p class="text-[10px] text-slate-400 break-all">{{ $doc->file_name }} ({{ number_format($doc->file_size_kb) }} KB){{ $application->isLegacy() ? ' · dimuat naik ' . $doc->created_at?->format('d/m/Y') : '' }}</p>
                    </div>
                    <div class="flex shrink-0 gap-1">
                        @if ($canOpenDocuments)
                            <a href="{{ route('application.document', [$application->uuid, $doc->uuid]) }}" target="_blank" class="px-3 py-1 bg-blue-50 text-blue-600 font-bold rounded-lg hover:bg-blue-100 transition">
                                {{ $doc->mime_type === 'application/pdf' ? '📄 Buka PDF' : '📥 Muat Turun Word' }}
                            </a>
                        @endif
                        @if ($canManageLegacyDocuments)
                            <button type="button" wire:click="deleteLegacyDocument('{{ $doc->uuid }}')" wire:confirm="Padam dokumen {{ $doc->file_name }}?" class="px-2.5 py-1 bg-red-50 text-red-700 font-bold rounded-lg hover:bg-red-100 transition">Padam</button>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-xs text-slate-400">{{ $application->isLegacy() ? 'Dokumen SPPICT v1 tidak dipindahkan. Hubungi Urus Setia jika dokumen diperlukan.' : 'Tiada dokumen dimuat naik.' }}</p>
            @endforelse

            {{-- BP4 (BP-3): Urus Setia memuat naik dokumen PDF pada rekod SPPICT v1 apabila diperlukan oleh Jabatan/Agensi --}}
            @if ($canManageLegacyDocuments)
                <form wire:submit="uploadLegacyDocument" class="pt-3 border-t border-slate-100 space-y-2">
                    <p class="text-[11px] font-bold text-slate-600">Muat Naik Dokumen (Urus Setia)</p>
                    <div>
                        <label for="jenis-dokumen-v1" class="sr-only">Jenis dokumen</label>
                        <select id="jenis-dokumen-v1" wire:model="legacyDocumentType" class="block w-full text-xs border-slate-200 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            @foreach (\App\Services\LegacyDocumentService::TYPES as $type)
                                <option value="{{ $type }}">{{ \App\Models\ApplicationDocument::TYPE_LABELS[$type] }}{{ $type === 'SUPPORTING_DOC' ? ' (cth. minit mesyuarat)' : '' }}</option>
                            @endforeach
                        </select>
                        @error('legacyDocumentType') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label for="fail-dokumen-v1" class="sr-only">Fail PDF</label>
                        <input id="fail-dokumen-v1" type="file" accept="application/pdf,.pdf" wire:model="legacyDocument" class="block w-full text-xs text-slate-600 file:mr-2 file:px-3 file:py-1 file:rounded-lg file:border-0 file:bg-slate-100 file:text-slate-700 file:font-bold">
                        <p class="text-[10px] text-slate-400 mt-0.5">PDF sahaja, maksimum 25MB.</p>
                        @error('legacyDocument') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
                    </div>
                    <button type="submit" wire:loading.attr="disabled" wire:target="legacyDocument,uploadLegacyDocument" class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-lg transition disabled:opacity-50">Muat Naik</button>
                </form>
            @endif
        </div>

        @php($activeOfficers = $this->officerHistory->whereNull('ended_at')->keyBy(fn ($officer) => $officer->role->value))
        @php($canManageOfficers = auth()->user()->can('manageOfficers', $application))
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 space-y-3">
            <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider border-b pb-2">Pegawai Bertanggungjawab</h3>
            @foreach (\App\Enums\OfficerRole::cases() as $role)
                @php($officer = $activeOfficers->get($role->value))
                @continue(! $officer && $role === \App\Enums\OfficerRole::Secondary && ! $canManageOfficers)
                <div class="text-xs space-y-1 {{ $loop->first ? '' : 'border-t border-slate-100 pt-3' }}">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-[11px] text-slate-400">{{ $role->label() }}</p>
                        @if ($canManageOfficers)
                            <button type="button" wire:click="openHandoverModal('{{ $role->value }}')" class="px-2.5 py-1 bg-amber-50 text-amber-700 font-bold rounded-lg hover:bg-amber-100 transition text-[11px]">
                                {{ $officer ? '⇄ Kemaskini Pegawai' : '+ Tambah Pegawai' }}
                            </button>
                        @endif
                    </div>
                    @if ($officer)
                        <p class="font-bold text-slate-800">{{ $officer->name }}
                            @if ($officer->user_id === null && $application->isLegacy())
                                <span class="ml-1 px-1.5 py-0.5 bg-violet-50 text-violet-800 ring-1 ring-violet-200 font-bold rounded text-[10px]">{{ $officer->handover_remarks ?: 'SPPICT v1' }}</span>
                            @endif
                        </p>
                        <p class="text-slate-500">{{ $officer->position }}{{ $officer->grade ? " ({$officer->grade})" : '' }}</p>
                        <p class="text-slate-500">📧 {{ $officer->email ?: '-' }} | 📞 {{ $officer->phone ?: '-' }}</p>
                        @if ($officer->started_at)
                            <p class="text-[10px] text-slate-400">Bertanggungjawab sejak {{ $officer->started_at->format('d/m/Y') }}</p>
                        @endif
                    @else
                        <p class="text-slate-400 italic">Tiada pegawai dilantik.</p>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    @if (session()->has('message'))
        <div class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold rounded-xl">{{ session('message') }}</div>
    @endif

    <!-- Sejarah Pegawai Bertanggungjawab -->
    @if ($this->officerHistory->whereNotNull('ended_at')->isNotEmpty())
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 space-y-4">
            <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider border-b pb-2">Sejarah Pegawai Bertanggungjawab</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-600 font-bold">
                        <tr>
                            <th class="p-2.5">Pegawai</th>
                            <th class="p-2.5">Peranan</th>
                            <th class="p-2.5">Tempoh</th>
                            <th class="p-2.5">Sebab / Catatan Serahan</th>
                            <th class="p-2.5">Direkod Oleh</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($this->officerHistory as $officer)
                            <tr class="{{ $officer->isActive() ? 'bg-emerald-50/40' : '' }}">
                                <td class="p-2.5">
                                    <p class="font-semibold text-slate-800">{{ $officer->name }}</p>
                                    <p class="text-[10px] text-slate-400">{{ $officer->position }}{{ $officer->grade ? " ({$officer->grade})" : '' }}</p>
                                </td>
                                <td class="p-2.5 text-slate-600">{{ $officer->role->label() }}</td>
                                <td class="p-2.5 text-slate-600 whitespace-nowrap">
                                    {{ $officer->started_at?->format('d/m/Y') ?? '-' }} –
                                    @if ($officer->isActive())
                                        <span class="px-1.5 py-0.5 bg-emerald-100 text-emerald-700 font-bold rounded text-[10px]">Aktif</span>
                                    @else
                                        {{ $officer->ended_at->format('d/m/Y') }}
                                    @endif
                                </td>
                                <td class="p-2.5 text-slate-600">
                                    <p>{{ $officer->end_reason?->label() ?? '-' }}</p>
                                    @if ($officer->handover_remarks)
                                        <p class="text-[10px] text-slate-400 mt-0.5">{{ $officer->handover_remarks }}</p>
                                    @endif
                                </td>
                                <td class="p-2.5 text-[10px] text-slate-500">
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
        </div>
    @endif

    <!-- PP2: Sejarah Semakan (terkini dahulu). Nama individu hanya dipaparkan kepada Urus Setia. -->
    @if ($this->reviews->isNotEmpty())
        @php($showActorNames = auth()->user()->hasRole('pentadbir_urus_setia'))
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 space-y-3">
            <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider border-b pb-2">Sejarah Semakan</h3>
            <ol class="space-y-3">
                @foreach ($this->reviews as $review)
                    <li wire:key="review-{{ $review->id }}" class="text-xs p-3 rounded-xl {{ $loop->first ? 'bg-slate-50 border border-slate-200' : '' }}">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-bold text-slate-800">{{ $review->actionLabel() }}</span>
                            @if ($loop->first)
                                <span class="px-2 py-0.5 bg-blue-100 text-blue-800 font-bold rounded-full text-[10px]">Terkini</span>
                            @endif
                            <span class="text-slate-400">{{ $review->created_at->format('d/m/Y h:i A') }}</span>
                            <span class="text-slate-500">• {{ $review->actorRoleLabel() }}{{ $showActorNames && $review->user ? ': ' . $review->user->name : '' }}</span>
                        </div>
                        @if ($review->remarks)
                            <p class="mt-1 text-slate-700 whitespace-pre-line">{{ $review->remarks }}</p>
                        @endif
                    </li>
                @endforeach
            </ol>
        </div>
    @endif

    {{-- PP4.3B: sejarah keputusan Pra JTICT & Mesyuarat JTICT (application_decisions; baca sahaja; kronologi,
         terdahulu dahulu). Nama perekod & masa rekod hanya kepada Urus Setia; pengguna lain melihat "Urus Setia". --}}
    @if ($this->decisionHistory->isNotEmpty())
        @php($showDeciderNames = auth()->user()->hasRole('pentadbir_urus_setia'))
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 space-y-3">
            <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider border-b pb-2">Sejarah Keputusan Permohonan</h3>
            <ol class="space-y-3">
                @foreach ($this->decisionHistory as $record)
                    <li wire:key="decision-{{ $record->id }}" class="text-xs p-3 rounded-xl {{ $loop->last ? 'bg-slate-50 border border-slate-200' : 'border border-transparent' }}">
                        <div class="flex flex-wrap items-center gap-2">
                            <span @class([
                                'px-2 py-0.5 font-bold rounded-full text-[10px]',
                                'bg-green-100 text-green-900' => $record->stage === \App\Enums\DecisionStage::PreJtict,
                                'bg-indigo-100 text-indigo-900' => $record->stage === \App\Enums\DecisionStage::Jtict,
                            ])>{{ $record->stage === \App\Enums\DecisionStage::Jtict ? 'Mesyuarat JTICT' : 'Pra JTICT' }}</span>
                            <span @class([
                                'font-bold',
                                'text-green-800' => in_array($record->decision, [\App\Enums\ApplicationDecision::Accepted, \App\Enums\ApplicationDecision::Approved], true),
                                'text-orange-800' => $record->decision === \App\Enums\ApplicationDecision::AmendmentRequired,
                                'text-amber-800' => $record->decision === \App\Enums\ApplicationDecision::Review,
                                'text-red-800' => in_array($record->decision, [\App\Enums\ApplicationDecision::Rejected, \App\Enums\ApplicationDecision::NotApproved], true),
                            ])>{{ $record->decision->label() }}</span>
                            @if ($loop->last)
                                <span class="px-2 py-0.5 bg-blue-100 text-blue-800 font-bold rounded-full text-[10px]">Terkini</span>
                            @endif
                            <span class="text-slate-600">Tarikh keputusan: {{ $record->decision_date->format('d/m/Y') }}</span>
                        </div>
                        <dl class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-slate-500">
                            @if ($record->meeting)
                                <div class="flex gap-1"><dt>Mesyuarat:</dt><dd class="text-slate-700">{{ $record->meeting->label() }} ({{ $record->meeting->meeting_date->format('d/m/Y') }})</dd></div>
                            @endif
                            <div class="flex gap-1"><dt>Direkodkan oleh:</dt><dd class="text-slate-700">{{ $record->decided_by === null && $application->isLegacy() ? 'SPPICT v1' : ($showDeciderNames && $record->decidedBy ? $record->decidedBy->name : 'Urus Setia') }}</dd></div>
                            @if ($showDeciderNames)
                                <div class="flex gap-1"><dt>Masa rekod:</dt><dd class="text-slate-700">{{ $record->created_at->format('d/m/Y h:i A') }}</dd></div>
                            @endif
                        </dl>
                        <p class="mt-1 {{ $record->remarks ? 'text-slate-700 whitespace-pre-line' : 'text-slate-400 italic' }}">{{ $record->remarks ?: 'Tiada ulasan.' }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    @endif

    {{-- PP4.2: modal rekod keputusan Pra JTICT --}}
    {{-- BP3: sejarah keputusan SPPICT v1 seperti asal (legacy_application_decisions; termasuk "Batal"). --}}
    @if ($this->legacyDecisionHistory->isNotEmpty())
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-violet-100 space-y-3">
            <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider border-b pb-2">Sejarah Keputusan SPPICT v1</h3>
            <ol class="space-y-3">
                @foreach ($this->legacyDecisionHistory as $legacy)
                    <li wire:key="legacy-decision-{{ $legacy->id }}" class="text-xs p-3 rounded-xl {{ $loop->last ? 'bg-violet-50/60 border border-violet-100' : 'border border-transparent' }}">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2 py-0.5 font-bold rounded-full text-[10px] bg-violet-100 text-violet-900">{{ $legacy->stage }}</span>
                            <span class="font-bold text-slate-800">{{ $legacy->status }}</span>
                            @if ($legacy->cancelled_flag)
                                <span class="px-2 py-0.5 bg-slate-200 text-slate-700 font-bold rounded-full text-[10px]">Batal</span>
                            @endif
                            <span class="text-slate-600">Tarikh keputusan: {{ $legacy->decision_date?->format('d/m/Y') ?? '-' }}</span>
                            <span class="text-slate-400">• Direkodkan oleh: SPPICT v1</span>
                        </div>
                        <p class="mt-1 {{ $legacy->remarks ? 'text-slate-700 whitespace-pre-line' : 'text-slate-400 italic' }}">{{ $legacy->remarks ?: 'Tiada ulasan.' }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    @endif

    @if ($showPreJtictModal)
        @php($choice = \App\Enums\ApplicationDecision::tryFrom($preJtictDecision))
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm">
            <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg p-6 space-y-4 max-h-[90vh] overflow-y-auto">
                <h3 class="text-base font-bold text-slate-800 border-b pb-2">Rekod Keputusan Pra JTICT</h3>
                <p class="text-xs text-slate-600">{{ $application->reference_number }} — {{ $application->title }}</p>

                <fieldset>
                    <legend class="block text-xs font-medium text-gray-700">Keputusan <span class="text-red-500">*</span></legend>
                    <div class="mt-1 grid grid-cols-1 sm:grid-cols-3 gap-2">
                        @foreach (\App\Enums\DecisionStage::PreJtict->decisions() as $option)
                            @php($blocked = $option === \App\Enums\ApplicationDecision::Accepted && $this->preJtictAcceptanceBlocker)
                            <label class="flex items-center gap-2 p-2.5 border rounded-xl text-xs {{ $blocked ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer' }} {{ $preJtictDecision === $option->value ? 'border-green-700 bg-green-50' : 'border-slate-200' }}">
                                <input type="radio" wire:model.live="preJtictDecision" value="{{ $option->value }}" @disabled($blocked) class="text-green-700 focus:ring-green-700">
                                <span class="font-semibold">{{ $option->label() }}</span>
                            </label>
                        @endforeach
                    </div>
                    @if ($this->preJtictAcceptanceBlocker)
                        <p class="mt-1 text-[11px] text-amber-800">Diterima tidak dibenarkan: {{ $this->preJtictAcceptanceBlocker }}</p>
                    @endif
                    @error('preJtictDecision') <span class="text-red-500 text-xs block mt-1">{{ $message }}</span> @enderror
                </fieldset>

                <x-form.input label="Tarikh Keputusan" type="date" wire:model="preJtictDate" id="pre-jtict-date"
                    min="{{ $this->preJtictEarliestDate }}" max="{{ today()->toDateString() }}" :error="$errors->first('preJtictDate')" required />
                @if ($this->preJtictEarliestDate)
                    <p class="-mt-2 text-[11px] text-slate-500">Antara {{ \Illuminate\Support\Carbon::parse($this->preJtictEarliestDate)->format('d/m/Y') }} (tarikh disahkan Lengkap) hingga hari ini.</p>
                @endif

                <div>
                    <label for="pre-jtict-remarks" class="block text-xs font-medium text-gray-700">
                        Ulasan Keputusan @if ($choice?->requiresRemarks())<span class="text-red-500">*</span>@else<span class="text-slate-400">(pilihan)</span>@endif
                    </label>
                    <textarea id="pre-jtict-remarks" wire:model="preJtictRemarks" rows="5" maxlength="{{ \App\Services\ApplicationDecisionService::REMARKS_MAX }}" class="mt-1 block w-full rounded-md border-gray-300 text-xs shadow-sm focus:border-green-700 focus:ring-green-700"
                        placeholder="{{ $choice?->requiresRemarks() ? 'Nyatakan pindaan atau pembetulan yang perlu dibuat oleh pemohon.' : 'Catatan tambahan (jika ada).' }}"></textarea>
                    @error('preJtictRemarks') <span class="text-red-500 text-xs block mt-1">{{ $message }}</span> @enderror
                </div>

                <p class="text-[11px] text-slate-500">
                    @switch($choice)
                        @case(\App\Enums\ApplicationDecision::Accepted)
                            Permohonan akan dibawa ke peringkat Mesyuarat JTICT{{ $application->jtictMeeting ? ' (' . $application->jtictMeeting->label() . ')' : '' }}.
                            @break
                        @case(\App\Enums\ApplicationDecision::AmendmentRequired)
                            Permohonan akan dikembalikan kepada pemohon untuk dipinda dan dihantar semula (rekod permohonan yang sama), kemudian disemak semula melalui semakan kelengkapan.
                            @break
                        @case(\App\Enums\ApplicationDecision::Rejected)
                            Permohonan akan ditutup dan tidak boleh dipinda atau dihantar semula. Rekod kekal dalam sejarah permohonan agensi.
                            @break
                    @endswitch
                    Keputusan ini direkodkan dalam sejarah keputusan dan tidak boleh diubah atau dipadam.
                </p>

                <div class="flex justify-end gap-2 pt-2 border-t">
                    <button type="button" wire:click="closePreJtictModal" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">Batal</button>
                    <button type="button" wire:click="submitPreJtictDecision" wire:loading.attr="disabled" wire:target="submitPreJtictDecision" class="px-4 py-2 bg-green-800 hover:bg-green-900 text-white text-xs font-bold rounded-xl transition disabled:opacity-50">
                        <span wire:loading.remove wire:target="submitPreJtictDecision">Sahkan Keputusan</span>
                        <span wire:loading wire:target="submitPreJtictDecision">Menyimpan...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- PP4.3A: modal rekod keputusan Mesyuarat JTICT --}}
    @if ($showJtictModal && $application->jtictMeeting)
        @php($meetingDate = $application->jtictMeeting->meeting_date)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm">
            <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg p-6 space-y-4 max-h-[90vh] overflow-y-auto">
                <h3 class="text-base font-bold text-slate-800 border-b pb-2">Rekod Keputusan Mesyuarat JTICT</h3>
                <p class="text-xs text-slate-600">{{ $application->reference_number }} — {{ $application->title }}</p>
                <p class="text-xs text-slate-600">Mesyuarat: <strong>{{ $application->jtictMeeting->label() }}</strong> ({{ $meetingDate->format('d/m/Y') }})</p>

                <fieldset>
                    <legend class="block text-xs font-medium text-gray-700">Keputusan <span class="text-red-500">*</span></legend>
                    <div class="mt-1 grid grid-cols-1 sm:grid-cols-3 gap-2">
                        @foreach (\App\Enums\DecisionStage::Jtict->decisions() as $option)
                            <label class="flex items-center gap-2 p-2.5 border rounded-xl text-xs cursor-pointer {{ $jtictDecision === $option->value ? 'border-indigo-700 bg-indigo-50' : 'border-slate-200' }}">
                                <input type="radio" wire:model.live="jtictDecision" value="{{ $option->value }}" class="text-indigo-700 focus:ring-indigo-700">
                                <span class="font-semibold">{{ $option->label() }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('jtictDecision') <span class="text-red-500 text-xs block mt-1">{{ $message }}</span> @enderror
                </fieldset>

                <x-form.input label="Tarikh Keputusan" type="date" wire:model="jtictDate" id="jtict-date"
                    min="{{ $meetingDate->toDateString() }}" max="{{ today()->toDateString() }}" :error="$errors->first('jtictDate')" required />
                <p class="-mt-2 text-[11px] text-slate-500">Antara {{ $meetingDate->format('d/m/Y') }} (tarikh mesyuarat) hingga hari ini.</p>

                <div>
                    <label for="jtict-remarks" class="block text-xs font-medium text-gray-700">Ulasan Keputusan <span class="text-red-500">*</span></label>
                    <textarea id="jtict-remarks" wire:model="jtictRemarks" rows="5" maxlength="{{ \App\Services\ApplicationDecisionService::REMARKS_MAX }}" class="mt-1 block w-full rounded-md border-gray-300 text-xs shadow-sm focus:border-indigo-700 focus:ring-indigo-700"
                        placeholder="Nyatakan keputusan dan syor Mesyuarat JTICT (sekurang-kurangnya {{ \App\Services\ApplicationDecisionService::REMARKS_MIN }} aksara)."></textarea>
                    @error('jtictRemarks') <span class="text-red-500 text-xs block mt-1">{{ $message }}</span> @enderror
                </div>

                <p class="text-[11px] text-slate-500">
                    Rekod keputusan hanya selepas mesyuarat bersidang. Permohonan akan ditutup dengan keputusan yang dipilih.
                    Keputusan ini direkodkan dalam sejarah keputusan dan tidak boleh diubah atau dipadam.
                </p>

                <div class="flex justify-end gap-2 pt-2 border-t">
                    <button type="button" wire:click="closeJtictModal" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">Batal</button>
                    <button type="button" wire:click="submitJtictDecision" wire:loading.attr="disabled" wire:target="submitJtictDecision" class="px-4 py-2 bg-indigo-800 hover:bg-indigo-900 text-white text-xs font-bold rounded-xl transition disabled:opacity-50">
                        <span wire:loading.remove wire:target="submitJtictDecision">Simpan Keputusan</span>
                        <span wire:loading wire:target="submitJtictDecision">Menyimpan...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- PP2: Modal Pengesahan Semakan -->
    @if ($showReviewModal)
        @php($isIncomplete = $reviewDecision === \App\Enums\ApplicationStatus::NeedsAmendment->value)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm">
            <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg p-6 space-y-4 max-h-[90vh] overflow-y-auto">
                <h3 class="text-base font-bold text-slate-800 border-b pb-2">{{ $isIncomplete ? 'Tandakan Tidak Lengkap' : 'Tandakan Lengkap' }}</h3>
                <p class="text-xs text-slate-600">
                    {{ $application->reference_number }} — {{ $application->title }}
                </p>

                <div>
                    <label for="review-remarks" class="block text-xs font-medium text-gray-700">
                        Ulasan Semakan @if ($isIncomplete)<span class="text-red-500">*</span>@else<span class="text-slate-400">(pilihan)</span>@endif
                    </label>
                    <textarea id="review-remarks" wire:model="reviewRemarks" rows="5" maxlength="{{ \App\Services\ApplicationReviewService::REMARKS_MAX }}" class="mt-1 block w-full rounded-md border-gray-300 text-xs shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        placeholder="{{ $isIncomplete ? 'Nyatakan maklumat, dokumen atau bahagian yang perlu dipinda atau ditambah baik.' : 'Catatan tambahan (jika ada).' }}"></textarea>
                    @error('reviewRemarks') <span class="text-red-500 text-xs block mt-1">{{ $message }}</span> @enderror
                </div>

                <p class="text-[11px] text-slate-500">
                    @if ($isIncomplete)
                        Permohonan akan dikembalikan kepada pemohon untuk pindaan. Pemohon dan Pegawai Utama akan dimaklumkan melalui e-mel. Keputusan ini direkodkan dalam sejarah semakan dan tidak boleh diubah.
                    @else
                        Permohonan akan ditetapkan sebagai Lengkap dan menunggu proses Pra JTICT. Ini bukan keputusan kelulusan. Keputusan ini direkodkan dalam sejarah semakan dan tidak boleh diubah.
                    @endif
                </p>

                <div class="flex justify-end gap-2 pt-2 border-t">
                    <button type="button" wire:click="closeReviewModal" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">Batal</button>
                    <button type="button" wire:click="submitReview" wire:loading.attr="disabled" wire:target="submitReview" class="px-4 py-2 {{ $isIncomplete ? 'bg-purple-700 hover:bg-purple-800' : 'bg-cyan-700 hover:bg-cyan-800' }} text-white text-xs font-bold rounded-xl transition disabled:opacity-50">
                        <span wire:loading.remove wire:target="submitReview">Sahkan Keputusan</span>
                        <span wire:loading wire:target="submitReview">Menyimpan...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal Tukar Pegawai Bertanggungjawab -->
    @if ($showHandoverModal)
        @php($handoverRoleEnum = \App\Enums\OfficerRole::from($handoverRole))
        @php($currentOfficer = $activeOfficers->get($handoverRole))
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm">
            <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg p-6 space-y-4 max-h-[90vh] overflow-y-auto">
                <h3 class="text-base font-bold text-slate-800 border-b pb-2">
                    {{ $currentOfficer ? 'Kemaskini' : 'Tambah' }} {{ $handoverRoleEnum->label() }}
                </h3>

                @if ($currentOfficer)
                    <div class="p-3 bg-slate-50 rounded-xl text-xs">
                        <p class="text-[11px] text-slate-400">Pegawai semasa</p>
                        <p class="font-bold text-slate-800">{{ $currentOfficer->name }}</p>
                        <p class="text-slate-500">{{ $currentOfficer->position }}</p>
                    </div>
                @endif

                <x-form.select label="Pegawai Baharu" wire:model="newOfficerId" :error="$errors->first('newOfficerId')" :required="$handoverRoleEnum === \App\Enums\OfficerRole::Primary">
                    <option value="">
                        {{ $handoverRoleEnum === \App\Enums\OfficerRole::Secondary && $currentOfficer ? '-- Tiada (tamatkan tugasan Pegawai Kedua) --' : '-- Pilih pegawai berdaftar dalam agensi --' }}
                    </option>
                    @foreach ($this->officerCandidates as $candidate)
                        @continue($currentOfficer && (int) $currentOfficer->user_id === $candidate->id)
                        <option value="{{ $candidate->id }}">{{ $candidate->name }} ({{ $candidate->email }})</option>
                    @endforeach
                </x-form.select>

                <x-form.input label="Tarikh Berkuat Kuasa" type="date" wire:model="effectiveDate" max="{{ today()->toDateString() }}" :error="$errors->first('effectiveDate')" required />

                @if ($currentOfficer)
                    <x-form.select label="Sebab Pertukaran" wire:model="endReason" :error="$errors->first('endReason')" required>
                        @foreach (\App\Enums\OfficerEndReason::options() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </x-form.select>

                    <div>
                        <label class="block text-xs font-medium text-gray-700">Catatan Serahan Tugas</label>
                        <textarea wire:model="handoverRemarks" rows="3" class="mt-1 block w-full rounded-md border-gray-300 text-xs shadow-sm focus:border-blue-500 focus:ring-blue-500" placeholder="Contoh: Status semasa projek, dokumen yang telah diserahkan, isu tertunggak."></textarea>
                        @error('handoverRemarks') <span class="text-red-500 text-xs block mt-1">{{ $message }}</span> @enderror
                    </div>
                @endif

                <p class="text-[11px] text-slate-500">Pertukaran ini tidak memerlukan kelulusan. Urus Setia, pegawai baharu dan pegawai terdahulu akan dimaklumkan melalui e-mel. Rekod pegawai terdahulu kekal dalam sejarah projek.</p>

                <div class="flex justify-end gap-2 pt-2 border-t">
                    <button type="button" wire:click="closeHandoverModal" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">Batal</button>
                    <button type="button" wire:click="reassignOfficer" wire:loading.attr="disabled" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl transition">Simpan Pertukaran</button>
                </div>
            </div>
        </div>
    @endif
</div>