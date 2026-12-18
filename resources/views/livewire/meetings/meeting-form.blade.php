{{-- Daftar / Kemaskini Mesyuarat (reka bentuk diluluskan 14/12/2026). Tema Urus Setia: hijau #0c2a1f dan amber.
     Borang 4 kad di kiri; panel Ringkasan melekat di kanan (paparan sahaja). --}}
@php
    $focus = 'focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400';
    $greenFocus = 'focus:border-green-700 focus:ring-green-700/20';
    $card = 'bg-white rounded-2xl border border-slate-200';
    $cardHead = 'flex items-center gap-2.5 px-[22px] py-4 border-b border-[#edf2ef]';
    $step = 'w-[26px] h-[26px] shrink-0 rounded-full bg-[#e8f3ec] text-green-900 flex items-center justify-center text-xs font-black';
    $isActive = $is_active === '1';
    $done = collect($summary['checks'])->filter()->count();
    $total = count($summary['checks']);
    $timeline = collect([
        $summary['acceptsApplications'] ? [
            'title' => $isActive ? 'Permohonan dibuka' : 'Permohonan belum dibuka',
            'sub' => $isActive
                ? ($summary['opens'] ? $summary['opens']->format('d/m/Y') . ($summary['opens']->isToday() && ! $meeting?->is_active ? ' (hari ini, apabila disimpan)' : '') : '-')
                : 'Dibuka apabila status ditukar kepada Aktif',
            'on' => $isActive,
        ] : null,
        $summary['acceptsApplications'] ? [
            'title' => 'Tutup permohonan',
            'sub' => $summary['closes'] ? $summary['closes']->format('d/m/Y') . ($isActive && $summary['windowDays'] ? " · tempoh {$summary['windowDays']} hari" : '') : 'Belum ditetapkan',
            'on' => $isActive && $summary['closes'],
        ] : null,
        ['title' => 'Kemaskini kemajuan projek', 'sub' => $summary['progress'] ? 'Tarikh akhir ' . $summary['progress']->format('d/m/Y') : 'Belum ditetapkan', 'on' => (bool) $summary['progress']],
        ['title' => 'Mesyuarat', 'sub' => $summary['date'] ? $summary['date']->format('d/m/Y') . ($summary['timeLabel'] ? ", {$summary['timeLabel']}" : '') : 'Belum ditetapkan', 'on' => (bool) $summary['date'], 'last' => true],
    ])->filter()->values();
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
    <div>
        <nav aria-label="Laluan" class="text-[13px] font-semibold text-slate-500">
            <a href="{{ route('dashboard') }}" class="text-green-900 hover:text-green-950">Papan Pemuka</a> <span aria-hidden="true">/</span>
            <a href="{{ route('meetings.index') }}" class="text-green-900 hover:text-green-950">Senarai Mesyuarat</a> <span aria-hidden="true">/</span>
            {{ $meeting ? 'Kemaskini Mesyuarat' : 'Daftar Mesyuarat' }}
        </nav>
        <h1 class="mt-1.5 text-[26px] font-black tracking-tight text-slate-900">{{ $meeting ? 'Kemaskini Mesyuarat' : 'Daftar Mesyuarat' }}</h1>
        <p class="mt-1 text-sm text-slate-600">{{ $meeting ? $meeting->label() . ' · ' : '' }}Semua medan bertanda <span class="text-red-600">*</span> wajib diisi.</p>
    </div>

    <form wire:submit="save" class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_360px] gap-5 items-start">
        <div class="space-y-[18px] min-w-0">
            {{-- 1. Maklumat mesyuarat --}}
            <section class="{{ $card }}" aria-labelledby="kad-maklumat">
                <div class="{{ $cardHead }}"><span aria-hidden="true" class="{{ $step }}">1</span><h2 id="kad-maklumat" class="text-base font-black text-slate-900">Maklumat mesyuarat</h2></div>
                <div class="px-[22px] py-5 space-y-[18px]">
                    <fieldset>
                        <legend class="text-[13px] font-bold text-slate-700">Nama mesyuarat <span class="text-red-600">*</span></legend>
                        <div class="mt-1.5 grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            @foreach ($meetingNames as $meetingName)
                                @php
                                    $selected = (string) $meeting_name_id === (string) $meetingName->id;
                                @endphp
                                <label wire:key="nama-{{ $meetingName->id }}" @class(['flex gap-3 items-start px-3.5 py-3 rounded-xl cursor-pointer transition has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-amber-400', 'border-2 border-green-800 bg-green-50' => $selected, 'border border-[#cfe0d6] bg-white hover:bg-[#f7faf8]' => ! $selected])>
                                    <input type="radio" wire:model.live="meeting_name_id" value="{{ $meetingName->id }}" class="mt-0.5 shrink-0 text-green-800 border-slate-400 focus:ring-0 focus:ring-offset-0">
                                    <span class="min-w-0">
                                        <span class="block text-sm font-black text-slate-900">{{ $meetingName->code }}{{ $meetingName->is_active ? '' : ' (Tidak Aktif)' }}</span>
                                        <span class="block text-xs text-slate-600">{{ $meetingName->name }}</span>
                                        <span @class(['inline-block mt-1 px-[7px] py-px rounded-md text-[11px] font-extrabold', 'bg-[#e8f3ec] text-green-900' => $meetingName->accepts_applications, 'bg-slate-100 text-slate-600' => ! $meetingName->accepts_applications])>{{ $meetingName->accepts_applications ? 'Terima permohonan projek' : 'Tidak menerima permohonan' }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('meeting_name_id') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
                    </fieldset>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <x-form.select size="lg" :focus="$greenFocus" label="Bil. mesyuarat" wire:model.live="meeting_number_id" :error="$errors->first('meeting_number_id')" required>
                            <option value="">Pilih Bil.</option>
                            @foreach ($meetingNumbers as $meetingNumber)
                                <option value="{{ $meetingNumber->id }}">{{ $meetingNumber->label() }}{{ $meetingNumber->is_active ? '' : ' (Tidak Aktif)' }}</option>
                            @endforeach
                        </x-form.select>
                        <x-form.select size="lg" :focus="$greenFocus" label="Tahun" wire:model.live="meeting_year_id" :error="$errors->first('meeting_year_id')" required>
                            <option value="">Pilih tahun</option>
                            @foreach ($meetingYears as $meetingYear)
                                <option value="{{ $meetingYear->id }}">{{ $meetingYear->year }}{{ $meetingYear->is_active ? '' : ' (Tidak Aktif)' }}</option>
                            @endforeach
                        </x-form.select>
                    </div>

                    @if ($meeting_name_id && $meeting_year_id)
                        <p class="-mt-2 flex gap-2 items-start px-3 py-2.5 rounded-[10px] bg-[#f7faf8] border border-[#e2ece6] text-xs text-slate-700">
                            <svg aria-hidden="true" class="w-[15px] h-[15px] shrink-0 mt-px text-green-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9" /><path d="M12 8h.01M11 12h1v4h1" /></svg>
                            <span>
                                @if ($lastRegistered)
                                    {{ 'Bil. terakhir didaftarkan: ' . $lastRegistered->label() . ' (' . $lastRegistered->meeting_date->format('d/m/Y') . ').' . ($meeting ? '' : ' Bil. seterusnya dicadangkan secara automatik.') }}
                                @else
                                    Belum ada mesyuarat didaftarkan bagi Nama &amp; Tahun ini.
                                @endif
                            </span>
                        </p>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <x-form.date-picker size="lg" label="Tarikh" wire:model.live="meeting_date" :error="$errors->first('meeting_date')" required />
                        <x-form.time-picker size="lg" label="Masa" wire:model.live="meeting_time" :error="$errors->first('meeting_time')" required />
                    </div>

                    <div>
                        <label for="meeting-venue" class="block text-[13px] font-bold text-slate-700">Tempat <span class="text-red-600">*</span></label>
                        <input id="meeting-venue" type="text" wire:model.live.debounce.400ms="venue" placeholder="cth. Bilik Mesyuarat Utama, Wisma Negeri"
                            @class(['mt-1.5 block w-full h-11 rounded-xl text-sm', $greenFocus, 'border-red-400' => $errors->has('venue'), 'border-[#cfe0d6]' => ! $errors->has('venue')])>
                        @error('venue') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
                    </div>
                </div>
            </section>

            {{-- 2. Tempoh permohonan & kemajuan projek --}}
            <section class="{{ $card }}" aria-labelledby="kad-tempoh">
                <div class="{{ $cardHead }}"><span aria-hidden="true" class="{{ $step }}">2</span><h2 id="kad-tempoh" class="text-base font-black text-slate-900">Tempoh permohonan &amp; kemajuan projek</h2></div>
                <div class="px-[22px] py-5 space-y-[18px]">
                    <div class="flex items-center justify-between gap-3 px-3.5 py-3 rounded-xl bg-[#f7faf8] border border-[#e2ece6]">
                        <span>
                            <span id="status-label" class="block text-sm font-extrabold text-slate-900">Status mesyuarat: {{ $isActive ? 'Aktif' : 'Tidak aktif' }} <span class="text-red-600">*</span></span>
                            <span class="block text-xs text-slate-500">
                                {{ $meeting_name_id && ! $summary['acceptsApplications']
                                    ? 'Mesyuarat JPICT tidak menerima permohonan projek.'
                                    : ($isActive ? 'Tempoh permohonan dibuka apabila disimpan dan ditutup selepas tarikh tutup permohonan.' : 'Pemohon tidak boleh memilih mesyuarat ini sehingga ia diaktifkan.') }}
                            </span>
                        </span>
                        <button type="button" role="switch" aria-checked="{{ $isActive ? 'true' : 'false' }}" aria-labelledby="status-label" wire:click="$set('is_active', '{{ $isActive ? '0' : '1' }}')"
                            @class(['relative w-12 h-7 shrink-0 rounded-full transition', $focus, 'bg-green-800' => $isActive, 'bg-slate-300' => ! $isActive])>
                            <span aria-hidden="true" @class(['absolute top-[3px] left-[3px] w-[22px] h-[22px] rounded-full bg-white shadow transition', 'translate-x-5' => $isActive])></span>
                        </button>
                    </div>
                    @error('is_active') <span class="text-red-600 text-xs block -mt-3">{{ $message }}</span> @enderror

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <x-form.date-picker size="lg" label="Tarikh tutup permohonan projek" wire:model.live="submission_closes_at" :min-date="$meeting ? null : today()->toDateString()"
                            :hint="$meeting ? 'Mesti sebelum tarikh mesyuarat.' : 'Mesti sebelum tarikh mesyuarat dan tidak lebih awal daripada hari ini.'" :error="$errors->first('submission_closes_at')" required />
                    </div>
                    {{-- KP2 (K14): tempoh kemas kini kemajuan projek (Tanda Siap aktiviti hanya dalam tempoh ini) --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <x-form.date-picker size="lg" label="Tarikh buka kemaskini kemajuan projek" wire:model.live="progress_update_opens_at"
                            hint="Lalai: tarikh mesyuarat diwujudkan. Boleh diubah jika perlu. Mulai tarikh ini pegawai projek boleh merekod Tanda Siap." :error="$errors->first('progress_update_opens_at')" required />
                        <x-form.date-picker size="lg" label="Tarikh status kemaskini kemajuan projek" wire:model.live="progress_update_deadline"
                            hint="Tarikh akhir (tutup) pegawai projek mengemaskini status kemajuan." :error="$errors->first('progress_update_deadline')" required />
                    </div>
                </div>
            </section>

            {{-- 3. Dokumen mesyuarat --}}
            <section class="{{ $card }}" aria-labelledby="kad-dokumen">
                <div class="{{ $cardHead }}"><span aria-hidden="true" class="{{ $step }}">3</span><h2 id="kad-dokumen" class="text-base font-black text-slate-900">Dokumen mesyuarat</h2></div>
                <div class="px-[22px] py-5 space-y-[18px]">
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span id="minit-label" class="text-[13px] font-bold text-slate-700">Minit mesyuarat terdahulu <span class="text-red-600">*</span></span>
                            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 text-[11px] font-bold">PDF · Maks. 25MB</span>
                        </div>

                        @if ($meeting?->hasMinutes() && ! is_object($minutes))
                            <div class="flex items-center gap-3 px-3.5 py-3 rounded-xl border border-[#bbd7c6] bg-green-50">
                                <span aria-hidden="true" class="w-9 h-9 shrink-0 rounded-[10px] bg-white border border-[#bbd7c6] text-red-700 flex items-center justify-center text-[10px] font-black">PDF</span>
                                <span class="flex-1 min-w-0"><span class="block text-sm font-extrabold text-slate-900">Minit telah dimuat naik</span><span class="block text-xs text-slate-500">Pilih fail baharu di bawah untuk menggantikannya.</span></span>
                                <a href="{{ route('meetings.minutes', $meeting->uuid) }}" target="_blank" class="inline-flex items-center min-h-9 px-3 rounded-[10px] border border-[#cfe0d6] bg-white text-[13px] font-extrabold text-green-900 hover:bg-[#e8f3ec] {{ $focus }}">Lihat</a>
                            </div>
                        @endif

                        @if (is_object($minutes))
                            <div class="flex items-center gap-3 px-3.5 py-3 rounded-xl border border-[#bbd7c6] bg-green-50">
                                <span aria-hidden="true" class="w-9 h-9 shrink-0 rounded-[10px] bg-white border border-[#bbd7c6] text-red-700 flex items-center justify-center text-[10px] font-black">PDF</span>
                                <span class="flex-1 min-w-0">
                                    <span class="block text-sm font-extrabold text-slate-900 break-all">{{ $minutes->getClientOriginalName() }}</span>
                                    <span class="block text-xs text-slate-500">{{ number_format($minutes->getSize() / 1048576, 1) }} MB{{ $meeting?->hasMinutes() ? ' · akan menggantikan minit sedia ada' : '' }}</span>
                                </span>
                                <button type="button" wire:click="$set('minutes', null)" class="min-h-9 px-3 rounded-[10px] border border-[#cfe0d6] bg-white text-[13px] font-extrabold text-slate-700 hover:bg-slate-50 {{ $focus }}">Buang</button>
                            </div>
                        @else
                            <label class="flex flex-col items-center gap-1.5 p-[22px] rounded-[14px] border-2 border-dashed border-[#bbd7c6] bg-[#f9fbfa] hover:bg-[#f0f7f3] cursor-pointer has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-amber-400">
                                <svg aria-hidden="true" class="w-[26px] h-[26px] text-green-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4M7 9l5-5 5 5" /><path d="M4 16v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3" /></svg>
                                <span class="text-sm font-extrabold text-green-900">{{ $meeting?->hasMinutes() ? 'Pilih fail PDF baharu' : 'Pilih fail PDF' }}</span>
                                <span class="text-xs text-slate-500">Klik untuk memilih fail</span>
                                <input type="file" accept=".pdf,application/pdf" wire:model="minutes" aria-labelledby="minit-label" class="sr-only">
                            </label>
                        @endif
                        <div wire:loading wire:target="minutes" class="text-xs font-semibold text-green-800">Memuat naik dan mengesahkan fail...</div>
                        @error('minutes') <span class="text-red-600 text-xs block">{{ $message }}</span> @enderror
                    </div>

                    <x-form.rich-text size="lg" :focus="$greenFocus" label="Agenda mesyuarat" wire:model.live="agenda" :error="$errors->first('agenda')" required />
                </div>
            </section>

            {{-- 4. Makluman e-mel --}}
            <section class="{{ $card }}" aria-labelledby="kad-emel">
                <div class="{{ $cardHead }}"><span aria-hidden="true" class="{{ $step }}">4</span><h2 id="kad-emel" class="text-base font-black text-slate-900">Makluman e-mel</h2></div>
                <div class="px-[22px] py-5 space-y-2">
                    <div @class(['flex items-center justify-between gap-3 px-3.5 py-3 rounded-xl border', 'bg-green-50 border-[#bbd7c6]' => $send_notification, 'bg-[#f7faf8] border-[#e2ece6]' => ! $send_notification])>
                        <span>
                            <span id="emel-label" class="block text-sm font-extrabold text-slate-900">Hantar e-mel makluman kepada ahli mesyuarat</span>
                            <span class="block text-xs text-slate-500">{{ number_format($recipientCount) }} pengguna aktif (pengguna biasa, pengurusan dan urus setia) akan menerima e-mel selepas disimpan.</span>
                        </span>
                        <button type="button" role="switch" aria-checked="{{ $send_notification ? 'true' : 'false' }}" aria-labelledby="emel-label" wire:click="$toggle('send_notification')"
                            @class(['relative w-12 h-7 shrink-0 rounded-full transition', $focus, 'bg-green-800' => $send_notification, 'bg-slate-300' => ! $send_notification])>
                            <span aria-hidden="true" @class(['absolute top-[3px] left-[3px] w-[22px] h-[22px] rounded-full bg-white shadow transition', 'translate-x-5' => $send_notification])></span>
                        </button>
                    </div>
                    @if ($meeting?->notified_at)
                        <p class="text-xs text-slate-500">Notifikasi terakhir dihantar pada {{ $meeting->notified_at->format('d/m/Y g.i') }} {{ $meeting->notified_at->hour < 12 ? 'pagi' : 'petang' }}.</p>
                    @endif
                </div>
            </section>

            {{-- Amaran susunan Bil./tarikh --}}
            @if ($sequenceWarnings)
                <section role="alert" class="px-[18px] py-4 rounded-[14px] bg-amber-50 border border-amber-200 text-amber-900 space-y-2.5">
                    <p class="flex items-center gap-2 text-sm font-black">
                        <svg aria-hidden="true" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 2 21h20L12 3Z" /><path d="M12 10v4M12 17h.01" /></svg>Sila semak sebelum menyimpan
                    </p>
                    <ul class="list-disc pl-[22px] text-[13px] leading-relaxed">
                        @foreach ($sequenceWarnings as $warning)
                            <li>{{ $warning }}</li>
                        @endforeach
                    </ul>
                    <p class="text-xs">Jika ini Mesyuarat Khas atau susunan ini memang betul, tekan <strong>Teruskan simpan</strong>.</p>
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="$set('sequenceWarnings', [])" class="min-h-10 px-3.5 rounded-[10px] border border-amber-200 bg-white text-[13px] font-extrabold text-amber-900 hover:bg-amber-100 {{ $focus }}">Semak semula</button>
                        <button type="button" wire:click="save(true)" wire:loading.attr="disabled" wire:target="save" class="min-h-10 px-3.5 rounded-[10px] bg-amber-700 hover:bg-amber-800 disabled:opacity-60 text-white text-[13px] font-extrabold {{ $focus }}">Teruskan simpan</button>
                    </div>
                </section>
            @endif

            <div class="flex justify-end gap-2.5 pt-1">
                <a href="{{ route('meetings.index') }}" class="inline-flex items-center min-h-11 px-[18px] rounded-xl border border-[#cfe0d6] bg-white text-sm font-extrabold text-slate-700 hover:bg-slate-50 {{ $focus }}">Batal</a>
                <button type="submit" wire:loading.attr="disabled" wire:target="save,minutes" class="min-h-11 px-[22px] rounded-xl bg-green-800 hover:bg-green-900 disabled:opacity-60 text-white text-sm font-extrabold {{ $focus }}">
                    <span wire:loading.remove wire:target="save">{{ $meeting ? 'Simpan Kemaskini' : 'Daftar Mesyuarat' }}</span>
                    <span wire:loading wire:target="save">Menyimpan...</span>
                </button>
            </div>
        </div>

        {{-- Ringkasan (melekat) --}}
        <aside aria-labelledby="ringkasan" class="lg:sticky lg:top-4 space-y-3.5">
            <section class="{{ $card }} overflow-hidden">
                <div class="px-[18px] py-4 bg-[#0c2a1f] text-white space-y-1">
                    <p id="ringkasan" class="text-xs font-extrabold tracking-wider text-amber-400">RINGKASAN</p>
                    <p class="text-xl font-black">{{ $summary['label'] }}</p>
                    <p class="text-[13px] text-[#a7c4b5]">{{ $summary['when'] ?: 'Tarikh, masa dan tempat belum diisi' }}</p>
                </div>
                <ol class="px-[18px] py-4">
                    @foreach ($timeline as $item)
                        <li class="flex gap-3">
                            <span aria-hidden="true" class="flex flex-col items-center">
                                <span @class([
                                    'w-3 h-3 mt-[3px] rounded-full border-2',
                                    'bg-amber-400 border-amber-700' => $item['on'] && ($item['last'] ?? false),
                                    'bg-green-800 border-green-800' => $item['on'] && ! ($item['last'] ?? false),
                                    'bg-white border-slate-300' => ! $item['on'],
                                ])></span>
                                @unless ($item['last'] ?? false)<span class="flex-1 w-0.5 min-h-[22px] bg-[#d1e7dc]"></span>@endunless
                            </span>
                            <span class="pb-3">
                                <span @class(['block text-[13px] font-extrabold', 'text-slate-900' => $item['on'], 'text-slate-400' => ! $item['on']])>{{ $item['title'] }}</span>
                                <span class="block text-xs text-slate-500">{{ $item['sub'] }}</span>
                            </span>
                        </li>
                    @endforeach
                </ol>
                <p class="px-[18px] py-3 border-t border-[#edf2ef] bg-[#f9fbfa] text-xs leading-relaxed text-slate-600">
                    {{ $meeting_name_id && ! $summary['acceptsApplications']
                        ? 'Tarikh tutup permohonan tetap diperlukan tetapi tidak membuka permohonan bagi mesyuarat ini.'
                        : 'Hanya satu mesyuarat JTICT boleh menerima permohonan pada satu masa. Tempoh yang bertindih akan ditolak semasa disimpan.' }}
                </p>
            </section>

            <section class="{{ $card }} px-[18px] py-4 space-y-2.5">
                <p class="flex items-center justify-between"><span class="text-sm font-black text-slate-900">Semakan medan wajib</span><span class="text-[13px] font-extrabold text-green-900 tabular-nums">{{ $done }}/{{ $total }}</span></p>
                <div aria-hidden="true" class="h-1.5 rounded-full bg-[#e8f3ec] overflow-hidden"><div class="h-full rounded-full bg-green-800" style="width: {{ round($done / $total * 100) }}%"></div></div>
                <ul class="space-y-1.5 text-[13px]">
                    @foreach ($summary['checks'] as $checkLabel => $ok)
                        <li @class(['flex items-center gap-2', 'text-slate-700' => $ok, 'text-red-700' => ! $ok])>
                            <span aria-hidden="true" @class(['w-4 h-4 shrink-0 rounded-full flex items-center justify-center text-[10px] font-black text-white', 'bg-green-600' => $ok, 'bg-slate-200' => ! $ok])>{{ $ok ? '✓' : '' }}</span>
                            {{ $checkLabel }}<span class="sr-only">{{ $ok ? ': lengkap' : ': belum diisi' }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        </aside>
    </form>
</div>
