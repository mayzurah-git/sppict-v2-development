<div class="max-w-7xl mx-auto p-6 space-y-6">
    <div class="flex flex-col md:flex-row justify-between md:items-center gap-4 bg-white p-6 rounded-2xl shadow-sm border border-slate-100">
        <div>
            <div class="flex items-center gap-2">
                <h2 class="text-xl font-black text-slate-900">Bank Projek</h2>
                <span class="inline-flex px-2 py-0.5 rounded-md text-[11px] font-bold bg-violet-50 text-violet-800 ring-1 ring-violet-200">SPPICT v1</span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">Rekod permohonan dan projek yang dipindahkan daripada SPPICT v1. Paparan baca sahaja.</p>
            @unless ($allAgencies)
                <p class="text-xs text-slate-500 mt-0.5">Rekod Jabatan/Agensi anda sahaja.</p>
            @endunless
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('bank-projects.export', array_filter($this->filters(), fn ($value) => $value !== '')) }}" class="px-4 py-2 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-xl transition">Eksport (Excel)</a>
            <a href="{{ route('dashboard') }}" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">← Kembali ke Dashboard</a>
        </div>
    </div>

    <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-100 space-y-3">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="md:col-span-2">
                <label for="bp-carian" class="block text-[11px] font-bold text-slate-600 mb-1">Carian</label>
                <input id="bp-carian" type="search" wire:model.live.debounce.300ms="search" placeholder="No. Rujukan / Nama Projek…"
                    class="w-full text-xs border-slate-200 rounded-xl shadow-sm focus:border-violet-700 focus:ring-violet-700/20">
            </div>
            <div>
                <label for="bp-tahun" class="block text-[11px] font-bold text-slate-600 mb-1">Tahun</label>
                <select id="bp-tahun" wire:model.live="year" class="w-full text-xs border-slate-200 rounded-xl shadow-sm focus:border-violet-700 focus:ring-violet-700/20">
                    <option value="">Semua Tahun</option>
                    @foreach ($years as $option)
                        <option value="{{ $option }}">{{ $option }}</option>
                    @endforeach
                </select>
            </div>
            @if ($allAgencies)
                <div>
                    <label for="bp-agensi" class="block text-[11px] font-bold text-slate-600 mb-1">Jabatan/Agensi</label>
                    <select id="bp-agensi" wire:model.live="agency" class="w-full text-xs border-slate-200 rounded-xl shadow-sm focus:border-violet-700 focus:ring-violet-700/20">
                        <option value="">Semua Jabatan/Agensi</option>
                        @foreach ($agencies as $option)
                            <option value="{{ $option->id }}">{{ $option->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div>
                <label for="bp-perolehan" class="block text-[11px] font-bold text-slate-600 mb-1">Jenis Perolehan</label>
                <select id="bp-perolehan" wire:model.live="procurement" class="w-full text-xs border-slate-200 rounded-xl shadow-sm focus:border-violet-700 focus:ring-violet-700/20">
                    <option value="">Semua Jenis Perolehan</option>
                    @foreach ($procurementTypes as $option)
                        <option value="{{ $option->id }}">{{ $option->name }}</option>
                    @endforeach
                    <option value="none">Tidak dinyatakan</option>
                </select>
            </div>
            <div>
                <label for="bp-keputusan" class="block text-[11px] font-bold text-slate-600 mb-1">Keputusan</label>
                <select id="bp-keputusan" wire:model.live="decision" class="w-full text-xs border-slate-200 rounded-xl shadow-sm focus:border-violet-700 focus:ring-violet-700/20">
                    <option value="">Semua Keputusan</option>
                    @foreach (\App\Services\BankProjectQueryService::DECISIONS as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="bp-projek" class="block text-[11px] font-bold text-slate-600 mb-1">Status Projek</label>
                <select id="bp-projek" wire:model.live="project" class="w-full text-xs border-slate-200 rounded-xl shadow-sm focus:border-violet-700 focus:ring-violet-700/20">
                    <option value="">Semua Status</option>
                    @foreach ($projectOptions as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <span class="block text-[11px] font-bold text-slate-600 mb-1">Julat Kos (RM)</span>
                <div class="flex items-center gap-2">
                    <label for="bp-kos-min" class="sr-only">Kos minimum</label>
                    <input id="bp-kos-min" type="number" min="0" step="1000" wire:model.live.debounce.500ms="cost_min" placeholder="Min"
                        class="w-full text-xs border-slate-200 rounded-xl shadow-sm focus:border-violet-700 focus:ring-violet-700/20">
                    <span class="text-slate-400 text-xs">–</span>
                    <label for="bp-kos-max" class="sr-only">Kos maksimum</label>
                    <input id="bp-kos-max" type="number" min="0" step="1000" wire:model.live.debounce.500ms="cost_max" placeholder="Maks"
                        class="w-full text-xs border-slate-200 rounded-xl shadow-sm focus:border-violet-700 focus:ring-violet-700/20">
                </div>
            </div>
        </div>
        @if ($hasFilters)
            <div class="flex justify-end">
                <button type="button" wire:click="resetFilters" class="text-xs font-bold text-violet-800 hover:underline">Set semula penapis</button>
            </div>
        @endif
    </div>

    <section aria-labelledby="bahagian-bank-projek" class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="p-4 border-b border-slate-100">
            <h3 id="bahagian-bank-projek" class="text-sm font-bold text-slate-800">Rekod SPPICT v1 ({{ number_format($applications->total()) }})</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1100px] text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 font-bold border-b border-slate-100">
                    <tr>
                        <th scope="col" class="p-3">No. Rujukan</th>
                        <th scope="col" class="p-3">Nama Projek</th>
                        <th scope="col" class="p-3">Jabatan/Agensi</th>
                        <th scope="col" class="p-3">Tahun</th>
                        <th scope="col" class="p-3">Jenis Perolehan</th>
                        <th scope="col" class="p-3 text-right">Kos (RM)</th>
                        <th scope="col" class="p-3">Keputusan</th>
                        <th scope="col" class="p-3">Status Projek</th>
                        <th scope="col" class="p-3"><span class="sr-only">Tindakan</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($applications as $application)
                        @php
                            $decisionCode = \App\Services\BankProjectQueryService::decisionCode($application);
                            $decisionClasses = match ($decisionCode) {
                                'approved' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
                                'not_approved' => 'bg-red-50 text-red-800 ring-red-200',
                                'review' => 'bg-amber-50 text-amber-800 ring-amber-200',
                                'cancelled' => 'bg-slate-100 text-slate-700 ring-slate-300',
                                default => 'bg-slate-50 text-slate-600 ring-slate-200',
                            };
                        @endphp
                        <tr wire:key="bp-{{ $application->id }}" class="hover:bg-slate-50 transition">
                            <td class="p-3 font-bold whitespace-nowrap tabular-nums">{{ $application->reference_number }}</td>
                            <td class="p-3 font-semibold text-slate-900 max-w-xs"><span class="block break-words">{{ $application->title }}</span></td>
                            <td class="p-3 text-slate-600 max-w-[14rem]"><span class="block break-words">{{ $application->agency?->name ?? '-' }}</span></td>
                            <td class="p-3 tabular-nums">{{ $application->legacy_year ?? '-' }}</td>
                            <td class="p-3 text-slate-600">{{ $application->procurementType?->name ?? 'Tidak dinyatakan' }}</td>
                            <td class="p-3 text-right tabular-nums">{{ number_format((float) $application->total_cost, 2) }}</td>
                            <td class="p-3 whitespace-nowrap">
                                <span class="inline-flex px-2 py-0.5 rounded-md text-[11px] font-bold ring-1 {{ $decisionClasses }}">{{ \App\Services\BankProjectQueryService::DECISIONS[$decisionCode] }}</span>
                            </td>
                            <td class="p-3">
                                <span class="inline-flex px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700">{{ \App\Services\BankProjectQueryService::projectLabel($application) }}</span>
                                @if ($application->project)
                                    <span class="block mt-1 text-[11px] text-slate-500 tabular-nums">Kemajuan {{ number_format((float) $application->project->actual_progress_percent, 2) }}%</span>
                                @endif
                            </td>
                            <td class="p-3 text-right whitespace-nowrap space-x-2">
                                <a href="{{ route('application.view', $application->uuid) }}" class="inline-flex items-center min-h-8 text-[13px] font-bold text-violet-800 hover:underline">Permohonan</a>
                                @if ($application->project)
                                    <a href="{{ route('projects.show', $application->project->uuid) }}" class="inline-flex items-center min-h-8 text-[13px] font-bold text-sky-800 hover:underline">Projek</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="p-6 text-center text-sm text-slate-500">Tiada rekod SPPICT v1 dijumpai.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($applications->hasPages())
            <div class="p-4 border-t border-slate-100">{{ $applications->links() }}</div>
        @endif
    </section>
</div>
