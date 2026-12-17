{{-- UM11: modal Nyahaktif Akaun (sebab wajib + pengesahan). Memerlukan $deactivating, $inactiveReasonOptions.
     Dikongsi oleh Superadmin & Urus Setia: warna neutral (tidak ikut tema peranan). --}}
@if ($deactivating)
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm" wire:key="deactivate-{{ $deactivating->uuid }}">
        <div role="dialog" aria-modal="true" aria-labelledby="tajuk-nyahaktif" class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
            <div class="px-[22px] py-5 space-y-3.5">
                <div class="flex items-start gap-3">
                    <span aria-hidden="true" class="w-10 h-10 shrink-0 rounded-full bg-red-100 text-red-700 flex items-center justify-center">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="12" cy="12" r="9" /><path d="m6 6 12 12" /></svg>
                    </span>
                    <div>
                        <h3 id="tajuk-nyahaktif" class="text-lg font-black text-slate-900">Nyahaktif Akaun Pengguna</h3>
                        <p class="mt-1 text-sm leading-relaxed text-slate-600">
                            <span class="font-bold text-slate-900">{{ $deactivating->name }}</span> ({{ $deactivating->email }})
                            tidak akan dapat log masuk atau menggunakan sistem selepas akaun dinyahaktifkan.
                        </p>
                    </div>
                </div>

                <div>
                    <x-form.select label="Sebab Tidak Aktif" wire:model.live="inactiveReason" required>
                        <option value="">-- Pilih Sebab --</option>
                        @foreach ($inactiveReasonOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </x-form.select>
                    @error('inactiveReason') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
                </div>

                {{-- Urus Setia (diluluskan 15/12/2026): amaran Pegawai Bertanggungjawab sebelum nyahaktif; pilihan. --}}
                @if (isset($deactivatingOfficerRefs) && $deactivatingOfficerRefs->isNotEmpty())
                    <div role="note" class="flex gap-2.5 px-3 py-2.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-[13px] leading-normal">
                        <span aria-hidden="true" class="shrink-0 w-5 h-5 rounded-full bg-amber-600 text-white flex items-center justify-center text-xs font-black">!</span>
                        <span>Pengguna ini Pegawai Bertanggungjawab bagi {{ $deactivatingOfficerRefs->count() }} permohonan/projek ({{ $deactivatingOfficerRefs->implode(', ') }}). Selepas dinyahaktif, sila lantik pegawai baharu.</span>
                    </div>
                @endif
            </div>

            <div class="px-[22px] py-3.5 flex justify-end gap-2.5 bg-slate-50 border-t border-slate-100">
                <button type="button" wire:click="closeDeactivate" class="min-h-11 px-[18px] rounded-xl border border-slate-200 bg-white text-sm font-extrabold text-slate-700 hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400">Batal</button>
                <button type="button" wire:click="deactivate" wire:loading.attr="disabled" wire:target="deactivate"
                    wire:confirm="Nyahaktifkan akaun {{ $deactivating->name }}{{ $inactiveReason !== '' && isset($inactiveReasonOptions[$inactiveReason]) ? ' atas sebab ' . $inactiveReasonOptions[$inactiveReason] : '' }}? Akses ke sistem akan disekat serta-merta."
                    class="min-h-11 px-[18px] rounded-xl bg-red-700 hover:bg-red-800 disabled:opacity-60 text-white text-sm font-extrabold focus:outline-none focus-visible:ring-2 focus-visible:ring-red-400">Nyahaktif</button>
            </div>
        </div>
    </div>
@endif
