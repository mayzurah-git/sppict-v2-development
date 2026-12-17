{{-- Dialog paparan permohonan: pengesahan keputusan Pra JTICT / JTICT, semakan kelengkapan (PP2) dan tukar pegawai.
     Dialog pengesahan keputusan (reka bentuk 15/12/2026) meringkaskan pilihan dalam panel sebelum direkodkan. --}}
@php $dialog = 'w-full max-w-lg bg-white rounded-[18px] shadow-xl overflow-hidden max-h-[90vh] flex flex-col'; @endphp

@foreach (['pre' => $showPreJtictModal, 'jtict' => $showJtictModal] as $stageKey => $open)
    @continue(! $open)
    @php
        $pre = $stageKey === 'pre';
        $choice = \App\Enums\ApplicationDecision::tryFrom($pre ? $preJtictDecision : $jtictDecision);
        $date = $pre ? $preJtictDate : $jtictDate;
        $remarks = trim($pre ? $preJtictRemarks : $jtictRemarks);
        $close = $pre ? 'closePreJtictModal' : 'closeJtictModal';
        $submit = $pre ? 'submitPreJtictDecision' : 'submitJtictDecision';
        $ink = match ($choice) {
            \App\Enums\ApplicationDecision::Accepted, \App\Enums\ApplicationDecision::Approved => 'text-green-800',
            \App\Enums\ApplicationDecision::AmendmentRequired => 'text-orange-800',
            \App\Enums\ApplicationDecision::Review => 'text-amber-800',
            default => 'text-red-700',
        };
    @endphp
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50" x-data x-on:keydown.escape.window="$wire.{{ $close }}()">
        <div role="dialog" aria-modal="true" aria-labelledby="tajuk-sah-{{ $stageKey }}" class="{{ $dialog }}">
            <div class="px-5 py-4 border-b border-[#edf2ef]">
                <h2 id="tajuk-sah-{{ $stageKey }}" class="text-lg font-black text-slate-900">Sahkan Keputusan {{ $pre ? 'Pra JTICT' : 'Mesyuarat JTICT' }}</h2>
                <p class="mt-1 text-[13px] text-slate-500">{{ $application->reference_number }} — {{ $application->title }}</p>
            </div>
            <div class="px-5 py-4 space-y-3 overflow-y-auto">
                <dl class="grid grid-cols-[120px_1fr] gap-x-3 gap-y-2.5 text-sm">
                    <dt class="font-semibold text-slate-500">Keputusan</dt><dd class="font-black {{ $ink }}">{{ $choice?->label() ?? '—' }}</dd>
                    <dt class="font-semibold text-slate-500">Tarikh</dt><dd class="font-bold text-slate-900">{{ $date !== '' ? \Illuminate\Support\Carbon::parse($date)->format('d/m/Y') : '—' }}</dd>
                    @if ($application->jtictMeeting)
                        <dt class="font-semibold text-slate-500">Mesyuarat</dt><dd class="text-slate-800">{{ $application->jtictMeeting->label() }} ({{ $application->jtictMeeting->meeting_date?->format('d/m/Y') }})</dd>
                    @endif
                    <dt class="font-semibold text-slate-500">Ulasan</dt><dd class="text-slate-700 whitespace-pre-line">{{ $remarks !== '' ? $remarks : 'Tiada ulasan.' }}</dd>
                </dl>
                {{-- Ralat semasa merekod (cth. keputusan direkod serentak): kembali ke panel untuk membetulkan. --}}
                @foreach (['Decision', 'Date', 'Remarks'] as $field)
                    @error(($pre ? 'preJtict' : 'jtict') . $field) <p role="alert" class="text-xs font-bold text-red-700">{{ $message }}</p> @enderror
                @endforeach
                <div role="note" class="px-3 py-2.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-[13px] leading-normal">
                    <strong>Tidak boleh diubah atau dipadam.</strong>
                    @if ($choice)
                        @include('livewire.partials.application-decision-effect', ['choice' => $choice, 'meeting' => $application->jtictMeeting])
                    @endif
                    Keputusan ini direkodkan dalam sejarah keputusan.
                </div>
            </div>
            <div class="flex justify-end gap-2 px-5 py-3 border-t border-[#edf2ef] bg-slate-50">
                <button type="button" wire:click="{{ $close }}" class="min-h-10 px-4 rounded-xl border border-slate-300 bg-white text-slate-700 text-sm font-extrabold hover:bg-slate-100 {{ $focus }}">Kembali</button>
                <button type="button" wire:click="{{ $submit }}" wire:loading.attr="disabled" wire:target="{{ $submit }}" class="min-h-10 px-4 rounded-xl bg-green-800 hover:bg-green-900 text-white text-sm font-extrabold disabled:opacity-50 {{ $focus }}">
                    <span wire:loading.remove wire:target="{{ $submit }}">Sahkan &amp; rekod</span>
                    <span wire:loading wire:target="{{ $submit }}">Menyimpan...</span>
                </button>
            </div>
        </div>
    </div>
@endforeach

{{-- PP2: modal semakan kelengkapan --}}
@if ($showReviewModal)
    @php $isIncomplete = $reviewDecision === \App\Enums\ApplicationStatus::NeedsAmendment->value; @endphp
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50" x-data x-on:keydown.escape.window="$wire.closeReviewModal()">
        <div role="dialog" aria-modal="true" aria-labelledby="tajuk-semakan" class="{{ $dialog }}">
            <div class="px-5 py-4 border-b border-[#edf2ef]">
                <h2 id="tajuk-semakan" class="text-lg font-black text-slate-900">{{ $isIncomplete ? 'Tandakan Tidak Lengkap' : 'Tandakan Lengkap' }}</h2>
                <p class="mt-1 text-[13px] text-slate-500">{{ $application->reference_number }} — {{ $application->title }}</p>
            </div>
            <div class="px-5 py-4 space-y-2.5 overflow-y-auto" x-data="{ count: {{ mb_strlen($reviewRemarks) }} }">
                <label for="review-remarks" class="block text-[13px] font-extrabold text-slate-700">
                    Ulasan Semakan
                    @if ($isIncomplete)
                        <span class="text-red-600 font-bold">* wajib, sekurang-kurangnya {{ \App\Services\ApplicationReviewService::REMARKS_MIN }} aksara</span>
                    @else
                        <span class="text-slate-400 font-bold">(pilihan)</span>
                    @endif
                </label>
                <textarea id="review-remarks" wire:model="reviewRemarks" x-on:input="count = $event.target.value.length" rows="5" maxlength="{{ \App\Services\ApplicationReviewService::REMARKS_MAX }}"
                    placeholder="{{ $isIncomplete ? 'Nyatakan maklumat, dokumen atau bahagian yang perlu dipinda atau ditambah baik.' : 'Catatan tambahan (jika ada).' }}"
                    @class(['block w-full rounded-xl text-sm leading-normal focus:border-green-700 focus:ring-green-700/20', 'border-red-400' => $errors->has('reviewRemarks'), 'border-[#cfe0d6]' => ! $errors->has('reviewRemarks')])></textarea>
                <div class="flex justify-between gap-2 text-xs">
                    <span class="font-bold text-red-700">@error('reviewRemarks'){{ $message }}@enderror</span>
                    <span class="text-slate-500 tabular-nums"><span x-text="count">{{ mb_strlen($reviewRemarks) }}</span> / {{ number_format(\App\Services\ApplicationReviewService::REMARKS_MAX) }}</span>
                </div>
                <div role="note" class="px-3 py-2.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-[13px] leading-normal">
                    @if ($isIncomplete)
                        Permohonan akan dikembalikan kepada pemohon untuk pindaan. Pemohon dan Pegawai Utama akan dimaklumkan melalui e-mel. Keputusan ini direkodkan dalam sejarah semakan dan tidak boleh diubah.
                    @else
                        Permohonan akan ditetapkan sebagai Lengkap dan menunggu proses Pra JTICT. Ini bukan keputusan kelulusan. Keputusan ini direkodkan dalam sejarah semakan dan tidak boleh diubah.
                    @endif
                </div>
            </div>
            <div class="flex justify-end gap-2 px-5 py-3 border-t border-[#edf2ef] bg-slate-50">
                <button type="button" wire:click="closeReviewModal" class="min-h-10 px-4 rounded-xl border border-slate-300 bg-white text-slate-700 text-sm font-extrabold hover:bg-slate-100 {{ $focus }}">Batal</button>
                <button type="button" wire:click="submitReview" wire:loading.attr="disabled" wire:target="submitReview" @class(['min-h-10 px-4 rounded-xl text-white text-sm font-extrabold disabled:opacity-50', $focus, 'bg-purple-700 hover:bg-purple-800' => $isIncomplete, 'bg-green-800 hover:bg-green-900' => ! $isIncomplete])>
                    <span wire:loading.remove wire:target="submitReview">Sahkan Keputusan</span>
                    <span wire:loading wire:target="submitReview">Menyimpan...</span>
                </button>
            </div>
        </div>
    </div>
@endif

{{-- Modal Tukar Pegawai Bertanggungjawab --}}
@if ($showHandoverModal)
    @php $handoverRoleEnum = \App\Enums\OfficerRole::from($handoverRole); @endphp
    @php $currentOfficer = $activeOfficers->get($handoverRole); @endphp
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50" x-data x-on:keydown.escape.window="$wire.closeHandoverModal()">
        <div role="dialog" aria-modal="true" aria-labelledby="tajuk-pegawai" class="{{ $dialog }}">
            <div class="px-5 py-4 border-b border-[#edf2ef]">
                <h2 id="tajuk-pegawai" class="text-lg font-black text-slate-900">{{ $currentOfficer ? 'Kemaskini' : 'Tambah' }} {{ $handoverRoleEnum->label() }}</h2>
            </div>
            <div class="px-5 py-4 space-y-4 overflow-y-auto">
                @if ($currentOfficer)
                    <div class="p-3 bg-slate-50 rounded-xl text-xs">
                        <p class="text-[11px] text-slate-500">Pegawai semasa</p>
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
                        @foreach (\App\Enums\OfficerEndReason::options() as $value => $optionLabel)
                            <option value="{{ $value }}">{{ $optionLabel }}</option>
                        @endforeach
                    </x-form.select>

                    <div>
                        <label for="catatan-serahan" class="block text-xs font-medium text-gray-700">Catatan Serahan Tugas</label>
                        <textarea id="catatan-serahan" wire:model="handoverRemarks" rows="3" class="mt-1 block w-full rounded-md border-gray-300 text-xs shadow-sm focus:border-green-700 focus:ring-green-700" placeholder="Contoh: Status semasa projek, dokumen yang telah diserahkan, isu tertunggak."></textarea>
                        @error('handoverRemarks') <span class="text-red-500 text-xs block mt-1">{{ $message }}</span> @enderror
                    </div>
                @endif

                <p class="text-[11px] text-slate-500">Pertukaran ini tidak memerlukan kelulusan. Urus Setia, pegawai baharu dan pegawai terdahulu akan dimaklumkan melalui e-mel. Rekod pegawai terdahulu kekal dalam sejarah projek.</p>
            </div>
            <div class="flex justify-end gap-2 px-5 py-3 border-t border-[#edf2ef] bg-slate-50">
                <button type="button" wire:click="closeHandoverModal" class="min-h-10 px-4 rounded-xl border border-slate-300 bg-white text-slate-700 text-sm font-extrabold hover:bg-slate-100 {{ $focus }}">Batal</button>
                <button type="button" wire:click="reassignOfficer" wire:loading.attr="disabled" class="min-h-10 px-4 rounded-xl bg-green-800 hover:bg-green-900 text-white text-sm font-extrabold disabled:opacity-50 {{ $focus }}">Simpan Pertukaran</button>
            </div>
        </div>
    </div>
@endif
