{{-- Log Audit (reka bentuk diluluskan 24/11/2026). Tema Superadmin: indigo. --}}
@use('App\Support\AuditPresenter')
@php
    $chip = 'inline-flex items-center gap-2 min-h-9 px-3 rounded-full border text-[13px] font-extrabold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-300';
    $field = 'h-11 rounded-xl border-indigo-200 bg-white text-sm font-semibold text-slate-900 focus:border-indigo-700 focus:ring-indigo-700/20';
    $eventChips = ['' => ['Semua', 'bg-slate-500', $countAll]];
    foreach (AuditPresenter::EVENTS as $key => [$label, , $dot]) {
        $eventChips[$key] = [$label, $dot, $counts[$key] ?? 0];
    }
    $lastDay = null;
@endphp

<div class="min-h-screen bg-indigo-50/50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
        <div>
            <nav aria-label="Laluan" class="text-[13px] font-semibold text-slate-500">
                <a href="{{ route('dashboard') }}" class="text-indigo-800 hover:text-indigo-950">Papan Pemuka</a> <span aria-hidden="true">/</span> Log Audit
            </nav>
            <h1 class="mt-1.5 text-[26px] font-black tracking-tight text-slate-900">Log Audit</h1>
            <p class="mt-1 text-sm text-slate-600">Rekod setiap perubahan data dalam sistem: siapa, bila, rekod mana dan apa yang berubah.</p>
        </div>

        <section aria-label="Penapis" class="bg-white rounded-2xl border border-indigo-100 p-4 sm:px-5 space-y-3.5">
            <div class="flex flex-wrap items-end gap-3">
                <label class="flex-[1_1_320px] flex flex-col gap-1.5 text-xs font-extrabold text-slate-600">Carian
                    <span class="relative">
                        <svg aria-hidden="true" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></svg>
                        <input wire:model.live.debounce.300ms="search" type="search" placeholder="Nama pengguna, rekod, medan atau URL" class="{{ $field }} w-full pl-9 font-medium">
                    </span>
                </label>
                <label class="flex-[0_1_220px] flex flex-col gap-1.5 text-xs font-extrabold text-slate-600">Modul
                    <select wire:model.live="module" class="{{ $field }}">
                        <option value="">Semua modul</option>
                        @foreach ($modules as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="flex-[0_1_180px] flex flex-col gap-1.5 text-xs font-extrabold text-slate-600">Tempoh
                    <select wire:model.live="period" class="{{ $field }}">
                        @foreach ($periods as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="button" wire:click="resetFilters" class="h-11 px-4 rounded-xl border border-indigo-200 bg-white text-[13px] font-extrabold text-indigo-800 hover:bg-indigo-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-300">Set semula</button>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-2.5">
                <div role="group" aria-label="Jenis peristiwa" class="flex flex-wrap gap-2">
                    @foreach ($eventChips as $key => [$label, $dot, $count])
                        <button type="button" wire:click="setEvent('{{ $key }}')" aria-pressed="{{ $event === $key ? 'true' : 'false' }}"
                            @class([$chip, 'bg-indigo-950 border-indigo-950 text-white' => $event === $key, 'bg-white border-indigo-200 text-slate-700 hover:border-indigo-300' => $event !== $key])>
                            <span aria-hidden="true" class="w-2 h-2 rounded-full {{ $dot }}"></span>{{ $label }}
                            <span @class(['px-2 rounded-full text-xs tabular-nums', 'bg-white/20' => $event === $key, 'bg-indigo-50' => $event !== $key])>{{ number_format($count) }}</span>
                        </button>
                    @endforeach
                </div>
                <span class="text-[13px] font-semibold text-slate-600">{{ number_format($audits->total()) }} rekod sepadan</span>
            </div>
        </section>

        <section aria-label="Rekod audit" class="bg-white rounded-2xl border border-indigo-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] text-sm">
                    <thead class="bg-indigo-50/40 text-xs text-slate-600 text-left">
                        <tr>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold w-[110px]">Masa</th>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold">Pengguna</th>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold">Peristiwa</th>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold">Rekod</th>
                            <th scope="col" class="px-[18px] py-2.5 font-extrabold">Perubahan</th>
                            <th scope="col" class="px-[18px] py-2.5"><span class="sr-only">Butiran</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($audits as $audit)
                            @php
                                $day = AuditPresenter::dayLabel($audit->created_at);
                                [$eventLabel, $eventClass, $eventDot] = AuditPresenter::event($audit->event);
                                $recordName = AuditPresenter::recordName($audit);
                                $isOpen = $open === $audit->id;
                            @endphp
                            @if ($day !== $lastDay)
                                <tr><th colspan="6" scope="colgroup" class="px-[18px] pt-2.5 pb-1.5 text-left text-xs font-extrabold tracking-[0.06em] uppercase text-indigo-800 bg-indigo-50/30 border-t border-indigo-50">{{ $day }}</th></tr>
                                @php $lastDay = $day; @endphp
                            @endif
                            <tr wire:key="audit-{{ $audit->id }}" @class(['border-t border-indigo-50/80', 'bg-indigo-50/30' => $isOpen])>
                                <td class="px-[18px] py-3 whitespace-nowrap font-bold tabular-nums">{{ $audit->created_at?->format('H:i') }}</td>
                                <td class="px-[18px] py-3">
                                    <span class="flex items-center gap-2.5">
                                        <span aria-hidden="true" class="w-[30px] h-[30px] shrink-0 rounded-full flex items-center justify-center text-[11px] font-extrabold {{ AuditPresenter::avatarClass($audit) }}">{{ AuditPresenter::initials($audit) }}</span>
                                        <span class="leading-tight">
                                            <span class="block font-bold text-slate-900">{{ AuditPresenter::userName($audit) }}</span>
                                            <span class="block text-xs text-slate-500">{{ AuditPresenter::userRole($audit) }}</span>
                                        </span>
                                    </span>
                                </td>
                                <td class="px-[18px] py-3">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-extrabold {{ $eventClass }}"><span aria-hidden="true" class="w-1.5 h-1.5 rounded-full {{ $eventDot }}"></span>{{ $eventLabel }}</span>
                                </td>
                                <td class="px-[18px] py-3 leading-tight">
                                    <span class="block font-bold text-slate-900">{{ AuditPresenter::modelLabel($audit->auditable_type) }}</span>
                                    <span class="block text-xs text-slate-500">@if ($recordName){{ $recordName }} · @endif<span class="font-mono">#{{ $audit->auditable_id }}</span></span>
                                </td>
                                <td class="px-[18px] py-3 text-slate-700">{{ AuditPresenter::summary($audit) }}</td>
                                <td class="px-[18px] py-3 text-right">
                                    <button type="button" wire:click="toggle({{ $audit->id }})" aria-expanded="{{ $isOpen ? 'true' : 'false' }}" aria-controls="audit-detail-{{ $audit->id }}"
                                        class="inline-flex items-center gap-1.5 min-h-9 px-3 rounded-[10px] border border-indigo-200 bg-white text-xs font-extrabold text-indigo-800 hover:bg-indigo-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-300">
                                        {{ $isOpen ? 'Tutup' : 'Butiran' }}
                                        <svg aria-hidden="true" @class(['w-3.5 h-3.5 transition', 'rotate-180' => $isOpen]) viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6" /></svg>
                                    </button>
                                </td>
                            </tr>
                            @if ($isOpen)
                                <tr id="audit-detail-{{ $audit->id }}" wire:key="audit-detail-{{ $audit->id }}" class="bg-indigo-50/30">
                                    <td colspan="6" class="px-[18px] pt-1 pb-[18px]">
                                        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                                            <div class="lg:col-span-2 min-w-0 rounded-xl border border-indigo-100 bg-white overflow-hidden">
                                                <table class="w-full text-[13px]">
                                                    <thead class="bg-indigo-50/40 text-xs text-slate-600 text-left">
                                                        <tr>
                                                            <th scope="col" class="px-3 py-2 font-extrabold w-[28%]">Medan</th>
                                                            <th scope="col" class="px-3 py-2 font-extrabold">Nilai lama</th>
                                                            <th scope="col" class="px-3 py-2 font-extrabold">Nilai baharu</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @forelse (AuditPresenter::changes($audit) as $change)
                                                            <tr class="border-t border-indigo-50">
                                                                <th scope="row" class="px-3 py-2 text-left font-bold text-slate-700">{{ $change['field'] }}</th>
                                                                <td class="px-3 py-2">
                                                                    @if ($change['old'] === null)<span class="text-slate-400">—</span>@else<span class="px-1.5 py-0.5 rounded-md bg-red-100 text-red-800 line-through break-words">{{ $change['old'] }}</span>@endif
                                                                </td>
                                                                <td class="px-3 py-2">
                                                                    @if ($change['new'] === null)<span class="text-slate-400">—</span>@else<span class="px-1.5 py-0.5 rounded-md bg-green-100 text-green-800 font-bold break-words">{{ $change['new'] }}</span>@endif
                                                                </td>
                                                            </tr>
                                                        @empty
                                                            <tr><td colspan="3" class="px-3 py-4 text-center text-slate-500">Tiada nilai direkodkan.</td></tr>
                                                        @endforelse
                                                    </tbody>
                                                </table>
                                            </div>
                                            <dl class="grid grid-cols-[90px_1fr] gap-x-3 gap-y-2 content-start text-[13px]">
                                                <dt class="font-extrabold text-slate-600">Tarikh</dt><dd class="tabular-nums">{{ $audit->created_at?->format('d/m/Y H:i:s') }}</dd>
                                                <dt class="font-extrabold text-slate-600">URL</dt><dd class="font-mono text-xs break-all">{{ $audit->url ?: '—' }}</dd>
                                                <dt class="font-extrabold text-slate-600">Alamat IP</dt><dd class="font-mono text-xs">{{ $audit->ip_address ?: '—' }}</dd>
                                                <dt class="font-extrabold text-slate-600">Pelayar</dt><dd class="text-slate-700">{{ AuditPresenter::agent($audit->user_agent) }}</dd>
                                                <dt class="font-extrabold text-slate-600">ID rekod</dt><dd class="font-mono text-xs break-all">{{ $audit->auditable?->uuid ?? '#' . $audit->auditable_id }}</dd>
                                            </dl>
                                        </div>
                                    </td>
                                </tr>
                            @endif
                        @empty
                            <tr><td colspan="6" class="px-[18px] py-12 text-center text-slate-500">Tiada rekod audit sepadan dengan penapis.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($audits->total() > 0)
                <div class="px-[18px] py-3 flex flex-wrap items-center justify-between gap-2.5 border-t border-indigo-50 text-[13px] text-slate-600">
                    <span>Memaparkan <strong class="text-slate-900">{{ $audits->firstItem() }}–{{ $audits->lastItem() }}</strong> daripada <strong class="text-slate-900">{{ number_format($audits->total()) }}</strong> rekod</span>
                    <span class="flex gap-1.5">
                        <button type="button" wire:click="previousPage" @disabled($audits->onFirstPage()) class="min-h-9 px-3 rounded-[10px] border border-indigo-200 bg-white font-extrabold text-indigo-800 hover:bg-indigo-50 disabled:bg-indigo-50/40 disabled:text-slate-400 disabled:border-indigo-100 disabled:cursor-not-allowed focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-300">← Sebelum</button>
                        <button type="button" wire:click="nextPage" @disabled(! $audits->hasMorePages()) class="min-h-9 px-3 rounded-[10px] border border-indigo-200 bg-white font-extrabold text-indigo-800 hover:bg-indigo-50 disabled:bg-indigo-50/40 disabled:text-slate-400 disabled:border-indigo-100 disabled:cursor-not-allowed focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-300">Seterusnya →</button>
                    </span>
                </div>
            @endif
        </section>
    </div>
</div>
