{{-- Pemilih masa Flatpickr: dipaparkan 12 jam (contoh "9.30 pagi"), nilai Livewire dalam format H:i.
     size="lg": gaya borang Urus Setia (lebih besar, fokus hijau). --}}
@props(['label' => '', 'error' => null, 'required' => false, 'id' => null, 'size' => 'sm'])

@php
    $id ??= 'time-' . md5($attributes->wire('model')->value());
@endphp

<div>
    @if ($label)
        <label for="{{ $id }}" @class(['block', 'text-xs font-medium text-gray-700' => $size !== 'lg', 'text-[13px] font-bold text-slate-700' => $size === 'lg'])>
            {{ $label }} @if($required)<span class="text-red-600">*</span>@endif
        </label>
    @endif

    <div wire:ignore
         x-data="{ value: @entangle($attributes->wire('model')), picker: null }"
         x-init="
            picker = window.flatpickr($refs.input, {
                enableTime: true,
                noCalendar: true,
                time_24hr: false,
                dateFormat: 'H:i',
                altInput: true,
                altFormat: 'h.i K',
                minuteIncrement: 15,
                defaultDate: value || null,
                onChange: (dates, timeStr) => { value = timeStr },
            });
            $watch('value', (newValue) => picker.setDate(newValue || null, false));
         ">
        <input x-ref="input" id="{{ $id }}" type="text" placeholder="Pilih masa" autocomplete="off"
               @class([
                   'block w-full bg-white',
                   'mt-1 rounded-md border-gray-300 text-xs shadow-sm focus:border-blue-500 focus:ring-blue-500' => $size !== 'lg',
                   'mt-1.5 h-11 rounded-xl border-[#cfe0d6] text-sm focus:border-green-700 focus:ring-green-700/20' => $size === 'lg',
                   '!border-red-400' => $error,
               ])>
    </div>

    @if ($error)
        <span class="text-red-600 text-xs block mt-1">{{ $error }}</span>
    @endif
</div>
