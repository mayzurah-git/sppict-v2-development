{{-- Pemilih tarikh Flatpickr: dipaparkan dd/mm/yyyy, nilai Livewire dalam format Y-m-d.
     size="lg": gaya borang Urus Setia (lebih besar, fokus hijau). --}}
@props(['label' => '', 'error' => null, 'required' => false, 'minDate' => null, 'id' => null, 'size' => 'sm', 'hint' => null])

@php
    $id ??= 'date-' . md5($attributes->wire('model')->value());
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
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'd/m/Y',
                allowInput: true,
                minDate: @js($minDate),
                defaultDate: value || null,
                onChange: (dates, dateStr) => { value = dateStr },
            });
            $watch('value', (newValue) => picker.setDate(newValue || null, false));
         ">
        <input x-ref="input" id="{{ $id }}" type="text" placeholder="dd/mm/yyyy" autocomplete="off" @if ($hint) aria-describedby="{{ $id }}-hint" @endif
               @class([
                   'block w-full bg-white',
                   'mt-1 rounded-md border-gray-300 text-xs shadow-sm focus:border-blue-500 focus:ring-blue-500' => $size !== 'lg',
                   'mt-1.5 h-11 rounded-xl border-[#cfe0d6] text-sm focus:border-green-700 focus:ring-green-700/20' => $size === 'lg',
                   '!border-red-400' => $error,
               ])>
    </div>

    @if ($hint)
        <span id="{{ $id }}-hint" class="block mt-1 text-xs text-slate-500">{{ $hint }}</span>
    @endif

    @if ($error)
        <span class="text-red-600 text-xs block mt-1">{{ $error }}</span>
    @endif
</div>
