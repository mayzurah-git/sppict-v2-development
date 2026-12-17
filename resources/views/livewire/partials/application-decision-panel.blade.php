{{-- Panel keputusan Urus Setia dalam paparan permohonan (reka bentuk 15/12/2026):
     review = Semakan Kelengkapan (Dihantar), pre = Keputusan Pra JTICT (Lengkap), jtict = Keputusan Mesyuarat JTICT (Dalam Proses JTICT).
     Paparan sahaja; kebenaran, validasi dan peralihan status disemak semula oleh komponen & ApplicationDecisionService. --}}
@php
    $ctx = $this->panelContext;
    $meeting = $application->jtictMeeting;
    $tones = [
        'purple' => 'border-purple-500 bg-purple-50 text-purple-800',
        'orange' => 'border-orange-500 bg-orange-50 text-orange-800',
        'green' => 'border-green-600 bg-green-50 text-green-800',
    ];
    $checkStyle = ['ok' => ['bg-green-100 text-green-800', '✓', 'Lulus semakan'], 'warn' => ['bg-amber-100 text-amber-900', '!', 'Perlu perhatian'], 'fail' => ['bg-red-100 text-red-800', '✕', 'Tidak dipenuhi']];
    $title = ['review' => 'Semakan Kelengkapan', 'pre' => 'Keputusan Pra JTICT', 'jtict' => 'Keputusan Mesyuarat JTICT'][$panel];
    $daysText = $ctx['days'] !== null ? $ctx['days'] . ' hari' : null;

    if ($panel !== 'review') {
        $pre = $panel === 'pre';
        $prefix = $pre ? 'preJtict' : 'jtict';
        $chosen = $pre ? $preJtictDecision : $jtictDecision;
        $locked = ! $pre && ! auth()->user()->can('decideJtict', $application);
        $choice = \App\Enums\ApplicationDecision::tryFrom($chosen);
        $dateMin = $pre ? $this->preJtictEarliestDate : $meeting?->meeting_date?->toDateString();
        $hints = [
            'ACCEPTED' => 'Dibawa ke Mesyuarat JTICT' . ($meeting ? ' (' . $meeting->label() . ')' : '') . '.',
            'AMENDMENT_REQUIRED' => 'Pemohon meminda dan menghantar semula.',
            'REJECTED' => 'Permohonan ditutup.',
            'APPROVED' => 'Permohonan ditutup; projek boleh mula dipantau.',
            'REVIEW' => 'Permohonan ditutup; boleh disalin sebagai Draf baharu.',
            'NOT_APPROVED' => 'Permohonan ditutup.',
        ];
        $optionInk = [
            'ACCEPTED' => ['text-green-800', 'border-green-700', 'bg-green-700'],
            'APPROVED' => ['text-green-800', 'border-green-700', 'bg-green-700'],
            'AMENDMENT_REQUIRED' => ['text-orange-800', 'border-orange-600', 'bg-orange-600'],
            'REVIEW' => ['text-amber-800', 'border-amber-600', 'bg-amber-600'],
            'REJECTED' => ['text-red-700', 'border-red-600', 'bg-red-600'],
            'NOT_APPROVED' => ['text-red-700', 'border-red-600', 'bg-red-600'],
        ];
    }
@endphp

<aside aria-label="{{ $title }}" class="lg:sticky lg:top-4 space-y-3.5">
    <section class="bg-white rounded-2xl border-2 border-green-800 overflow-hidden">
        <div class="px-4 py-3.5 bg-[#e8f3ec] border-b border-[#cfe0d6]">
            <h2 class="text-base font-black text-[#0c2a1f]">{{ $title }}</h2>
            @if ($ctx['since'])
                <p class="mt-0.5 text-xs text-[#335b47]">
                    @if ($panel === 'review')
                        Menunggu semakan <strong>{{ $daysText }}</strong> · {{ $ctx['sinceText'] }}
                    @else
                        {{ $ctx['sinceText'] }} · menunggu <strong>{{ $daysText }}</strong>
                    @endif
                </p>
            @endif
        </div>

        <div class="px-4 py-3.5 space-y-3">
            {{-- Mesyuarat --}}
            @if ($panel === 'pre')
                @if ($this->preJtictAcceptanceBlocker)
                    <div role="note" class="flex gap-2.5 p-3 rounded-xl bg-amber-50 border border-amber-200 text-[13px] leading-snug">
                        <span aria-hidden="true" class="shrink-0 w-5 h-5 rounded-full bg-amber-600 text-white flex items-center justify-center text-xs font-black">!</span>
                        <span>
                            <strong class="block text-amber-900">Keputusan Diterima tidak dibenarkan: {{ $this->preJtictAcceptanceBlocker }}</strong>
                            <span class="text-slate-700">Gunakan Ditolak dengan Pindaan supaya pemohon meminda dan menghantar semula permohonan ke Mesyuarat JTICT yang dibuka, atau Ditolak.</span>
                        </span>
                    </div>
                @elseif ($meeting)
                    <div class="flex gap-2.5 p-3 rounded-xl bg-green-50 border border-green-200 text-[13px] leading-snug">
                        <span aria-hidden="true" class="shrink-0 w-5 h-5 rounded-full bg-green-600 text-white flex items-center justify-center text-xs font-black">✓</span>
                        <span><strong class="block text-green-900">Mesyuarat JTICT sasaran: {{ $meeting->label() }}</strong><span class="text-slate-700">Tarikh mesyuarat {{ $meeting->meeting_date?->format('d/m/Y') ?? '-' }} · aktif, belum berlangsung.</span></span>
                    </div>
                @endif
            @elseif ($panel === 'jtict')
                @if ($locked)
                    <div role="note" class="flex gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-300 text-[13px] leading-snug">
                        <span aria-hidden="true" class="shrink-0 w-5 h-5 rounded-full bg-slate-500 text-white flex items-center justify-center text-[11px] font-black">i</span>
                        <span><strong class="block text-slate-800">Keputusan Mesyuarat JTICT belum boleh direkodkan.</strong><span class="text-slate-700">{{ $this->jtictPendingReason }}</span></span>
                    </div>
                @else
                    <div class="flex gap-2.5 p-3 rounded-xl bg-green-50 border border-green-200 text-[13px] leading-snug">
                        <span aria-hidden="true" class="shrink-0 w-5 h-5 rounded-full bg-green-600 text-white flex items-center justify-center text-xs font-black">✓</span>
                        <span><strong class="block text-green-900">{{ $meeting->label() }} · bersidang {{ $meeting->meeting_date->format('d/m/Y') }}</strong><span class="text-slate-700">Rekod keputusan hanya selepas Mesyuarat JTICT benar-benar bersidang, berdasarkan keputusan mesyuarat.</span></span>
                    </div>
                @endif
            @endif

            {{-- Ulasan peringkat terdahulu --}}
            @if ($ctx['prev'])
                <div class="px-3 py-2.5 border-l-4 rounded-[10px] {{ $tones[$ctx['prev']['tone']] }}">
                    <p class="text-xs font-extrabold">{{ $ctx['prev']['title'] }}</p>
                    <p class="mt-1 text-[13px] leading-normal text-slate-800 whitespace-pre-line {{ $ctx['prev']['text'] ? '' : 'italic text-slate-500' }}">{{ $ctx['prev']['text'] ?: 'Tiada ulasan.' }}</p>
                    @if ($panel === 'review')
                        <p class="mt-1 text-[11px]">Pastikan perkara di atas telah ditangani.</p>
                    @endif
                </div>
            @endif

            {{-- Semakan pantas --}}
            <div>
                <p class="mb-1.5 text-xs font-extrabold text-slate-700">Semakan pantas <span class="font-semibold text-slate-500">(dijana sistem, rujukan sahaja)</span></p>
                <ul class="space-y-1.5">
                    @foreach ($this->quickChecks as $check)
                        <li class="flex gap-2 text-[13px] leading-snug">
                            <span class="shrink-0 w-[18px] h-[18px] rounded-full flex items-center justify-center text-[11px] font-black {{ $checkStyle[$check['state']][0] }}"><span aria-hidden="true">{{ $checkStyle[$check['state']][1] }}</span><span class="sr-only">{{ $checkStyle[$check['state']][2] }}:</span></span>
                            <span><span class="font-bold text-slate-800">{{ $check['label'] }}</span> <span class="text-slate-500">{{ $check['detail'] }}</span></span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="pt-3 border-t border-[#edf2ef] space-y-2.5">
                @if ($panel === 'review')
                    <button type="button" wire:click="openReviewModal('COMPLETE')" class="w-full min-h-11 rounded-xl bg-green-800 hover:bg-green-900 text-white text-sm font-extrabold transition {{ $focus }}">✓ Tandakan Lengkap</button>
                    <button type="button" wire:click="openReviewModal('NEEDS_AMENDMENT')" class="w-full min-h-11 rounded-xl border border-purple-300 bg-purple-50 hover:bg-purple-100 text-purple-800 text-sm font-extrabold transition {{ $focus }}">Tandakan Tidak Lengkap</button>
                    <p class="text-xs leading-snug text-slate-500">"Lengkap" bukan keputusan kelulusan. Permohonan akan menunggu keputusan Pra JTICT.</p>
                @else
                    <fieldset>
                        <legend class="mb-1.5 text-xs font-extrabold text-slate-700">Keputusan <span class="text-red-600">*</span></legend>
                        <div role="radiogroup" class="space-y-2">
                            @foreach (($pre ? \App\Enums\DecisionStage::PreJtict : \App\Enums\DecisionStage::Jtict)->decisions() as $option)
                                @php
                                    $blocked = $locked || ($option === \App\Enums\ApplicationDecision::Accepted && $this->preJtictAcceptanceBlocker);
                                    $on = $chosen === $option->value;
                                    [$ink, $ring, $dot] = $optionInk[$option->value];
                                @endphp
                                <button type="button" role="radio" aria-checked="{{ $on ? 'true' : 'false' }}" @unless ($locked)wire:click="{{ $pre ? 'choosePreJtict' : 'chooseJtict' }}('{{ $option->value }}')"@endunless @disabled($blocked)
                                    @class(['w-full flex items-start gap-2.5 px-3 py-2.5 rounded-xl text-left transition disabled:opacity-55 disabled:cursor-not-allowed', $focus, "border-2 {$ring} bg-slate-50" => $on, 'border border-slate-200 bg-white hover:border-slate-300' => ! $on])>
                                    <span aria-hidden="true" @class(['mt-0.5 shrink-0 w-4 h-4 rounded-full border-2 flex items-center justify-center', $ring => $on, 'border-slate-400' => ! $on])>
                                        @if ($on)<span class="w-2 h-2 rounded-full {{ $dot }}"></span>@endif
                                    </span>
                                    <span class="flex flex-col gap-0.5">
                                        <span @class(['text-sm font-extrabold', $ink => ! $blocked, 'text-slate-500' => $blocked])>{{ $option->label() }}</span>
                                        <span class="text-xs leading-snug text-slate-500">{{ $blocked && ! $locked ? 'Tidak dibenarkan: ' . $this->preJtictAcceptanceBlocker : $hints[$option->value] }}</span>
                                    </span>
                                </button>
                            @endforeach
                        </div>
                        @error($prefix . 'Decision') <span class="mt-1.5 block text-xs font-bold text-red-700">{{ $message }}</span> @enderror
                    </fieldset>

                    @if ($choice && ! $locked)
                        <div class="space-y-2.5">
                            <div>
                                <label for="{{ $pre ? 'pre-jtict-date' : 'jtict-date' }}" class="block text-xs font-extrabold text-slate-700">Tarikh Keputusan <span class="text-red-600">*</span></label>
                                <input id="{{ $pre ? 'pre-jtict-date' : 'jtict-date' }}" type="date" wire:model="{{ $prefix }}Date" @if ($dateMin) min="{{ $dateMin }}" @endif max="{{ today()->toDateString() }}" required
                                    @class(['mt-1 block w-full h-10 rounded-[10px] text-sm focus:border-green-700 focus:ring-green-700/20', 'border-red-400' => $errors->has($prefix . 'Date'), 'border-[#cfe0d6]' => ! $errors->has($prefix . 'Date')])>
                                <p class="mt-1 text-xs text-slate-500">
                                    @if ($dateMin)
                                        Antara {{ \Illuminate\Support\Carbon::parse($dateMin)->format('d/m/Y') }} ({{ $pre ? 'tarikh disahkan Lengkap' : 'tarikh mesyuarat' }}) hingga hari ini.
                                    @else
                                        Tidak melebihi hari ini.
                                    @endif
                                </p>
                                @error($prefix . 'Date') <span class="block text-xs font-bold text-red-700">{{ $message }}</span> @enderror
                            </div>
                            <div x-data="{ count: {{ mb_strlen($pre ? $preJtictRemarks : $jtictRemarks) }} }">
                                <label for="{{ $pre ? 'pre-jtict-remarks' : 'jtict-remarks' }}" class="block text-xs font-extrabold text-slate-700">
                                    Ulasan Keputusan
                                    @if ($choice->requiresRemarks())
                                        <span class="text-red-600 font-bold">* wajib, sekurang-kurangnya {{ \App\Services\ApplicationDecisionService::REMARKS_MIN }} aksara</span>
                                    @else
                                        <span class="text-slate-400 font-bold">(pilihan)</span>
                                    @endif
                                </label>
                                <textarea id="{{ $pre ? 'pre-jtict-remarks' : 'jtict-remarks' }}" wire:model="{{ $prefix }}Remarks" x-on:input="count = $event.target.value.length" rows="4" maxlength="{{ \App\Services\ApplicationDecisionService::REMARKS_MAX }}"
                                    placeholder="{{ $choice->requiresRemarks() ? ($pre ? 'Nyatakan pindaan atau pembetulan yang perlu dibuat oleh pemohon.' : 'Nyatakan keputusan dan syor Mesyuarat JTICT.') : 'Catatan tambahan (jika ada).' }}"
                                    @class(['mt-1 block w-full rounded-xl text-[13px] leading-normal focus:border-green-700 focus:ring-green-700/20', 'border-red-400' => $errors->has($prefix . 'Remarks'), 'border-[#cfe0d6]' => ! $errors->has($prefix . 'Remarks')])></textarea>
                                <div class="mt-1 flex justify-between gap-2 text-xs">
                                    <span class="font-bold text-red-700">@error($prefix . 'Remarks'){{ $message }}@enderror</span>
                                    <span class="text-slate-500 tabular-nums"><span x-text="count">{{ mb_strlen($pre ? $preJtictRemarks : $jtictRemarks) }}</span> / {{ number_format(\App\Services\ApplicationDecisionService::REMARKS_MAX) }}</span>
                                </div>
                            </div>
                            <div role="note" class="px-3 py-2.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs leading-normal">
                                @include('livewire.partials.application-decision-effect', ['choice' => $choice, 'meeting' => $meeting])
                            </div>
                        </div>
                    @endif

                    <button type="button" wire:click="{{ $pre ? 'confirmPreJtict' : 'confirmJtict' }}" @disabled($locked || ! $choice)
                        class="w-full min-h-11 rounded-xl bg-green-800 hover:bg-green-900 text-white text-sm font-extrabold transition disabled:bg-slate-200 disabled:text-slate-500 disabled:cursor-not-allowed {{ $focus }}">Rekod keputusan…</button>
                    <p class="text-xs leading-snug text-slate-500">Keputusan yang direkodkan tidak boleh diubah atau dipadam.</p>
                @endif
            </div>
        </div>
    </section>

    @if ($panel === 'review' && $meeting)
        <section class="bg-white rounded-2xl border border-slate-200 px-4 py-3 space-y-1 text-[13px]">
            <p class="text-xs font-extrabold text-slate-700">Mesyuarat sasaran</p>
            <p><strong>{{ $meeting->label() }}</strong> · {{ $meeting->meeting_date?->format('d/m/Y') ?? '-' }}</p>
            <p class="text-slate-500">Keputusan Pra JTICT perlu direkod sebelum tarikh mesyuarat.</p>
        </section>
    @endif
</aside>
