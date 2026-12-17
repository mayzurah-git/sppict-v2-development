{{-- Papan Pemuka Superadmin (reka bentuk diluluskan 24/11/2026). Skema warna indigo kekal (App\Support\RoleTheme 'superadmin'). --}}
@php
    $stats = [
        ['label' => 'Agensi Berdaftar', 'value' => \App\Models\Agency::count(), 'sub' => 'Jabatan dan agensi negeri'],
        ['label' => 'Pengguna Aktif', 'value' => \App\Models\User::active()->count(), 'sub' => 'Status aktif, tidak dipadam'],
        ['label' => 'Permohonan Direkodkan', 'value' => \App\Models\Application::count(), 'sub' => 'Semua status'],
        ['label' => 'Projek Direkodkan', 'value' => \App\Models\Project::count(), 'sub' => 'Dalam pemantauan dan selesai'],
    ];

    // Pengguna aktif mengikut peranan; seorang pengguna boleh memegang lebih daripada satu peranan.
    $roles = collect(['pengguna_biasa', 'pentadbir_urus_setia', 'pengurusan', 'superadmin'])
        ->map(fn (string $role) => [
            'label' => \App\Livewire\Admin\UserManagement::ROLE_LABELS[$role],
            'count' => \App\Models\User::active()->whereHas('roles', fn ($query) => $query->where('name', $role))->count(),
        ]);
    $roleMax = max(1, $roles->max('count'));

    $masterData = [
        ['label' => 'Jawatan', 'count' => \App\Models\Position::count(), 'href' => route('admin.positions')],
        ['label' => 'Skim Perkhidmatan', 'count' => \App\Models\ServiceScheme::count(), 'href' => route('admin.service-schemes')],
        ['label' => 'Gred Jawatan', 'count' => \App\Models\Grade::count(), 'href' => route('admin.grades')],
        ['label' => 'Kategori Agensi', 'count' => \App\Models\AgencyCategory::count(), 'href' => route('admin.agency-categories')],
    ];

    // Aktiviti terkini: 5 entri terbaru bagi setiap tapisan (ditukar di pelayar tanpa muat semula).
    $eventLabels = [
        'created' => ['Cipta', 'bg-green-100 text-green-800'],
        'updated' => ['Kemas kini', 'bg-indigo-100 text-indigo-800'],
        'deleted' => ['Padam', 'bg-red-100 text-red-800'],
        'restored' => ['Pulih', 'bg-amber-100 text-amber-800'],
    ];
    $auditFilters = ['all' => 'Semua', 'created' => 'Cipta', 'updated' => 'Kemas kini', 'deleted' => 'Padam'];
    $auditLists = collect($auditFilters)->map(fn ($label, $event) => \OwenIt\Auditing\Models\Audit::query()
        ->with('user')
        ->when($event !== 'all', fn ($query) => $query->where('event', $event))
        ->latest()
        ->limit(5)
        ->get());
@endphp

<div class="bg-gradient-to-r from-slate-900 to-indigo-900 p-6 sm:p-7 rounded-2xl shadow-sm text-white flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <p class="text-xs font-extrabold tracking-[0.2em] text-indigo-200 uppercase">SPPICT v2</p>
        <h2 class="mt-1.5 text-2xl font-black">Dashboard Induk</h2>
        <p class="text-sm text-slate-300 mt-1">Kawalan data asas, pengguna, peranan dan pemantauan keseluruhan sistem.</p>
    </div>
    <span class="self-start sm:self-center px-3.5 py-1.5 bg-white/10 border border-white/20 text-xs font-extrabold rounded-full">Akses Superadmin</span>
</div>

<section aria-label="Statistik ringkasan" class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    @foreach ($stats as $stat)
        <div class="bg-white p-5 rounded-2xl border border-indigo-100">
            <p class="text-sm font-bold text-slate-600">{{ $stat['label'] }}</p>
            <p class="mt-1.5 text-3xl font-black text-slate-900 tabular-nums">{{ number_format($stat['value']) }}</p>
            <p class="mt-1 text-xs font-semibold text-slate-500">{{ $stat['sub'] }}</p>
        </div>
    @endforeach
</section>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    <section aria-labelledby="tajuk-peranan" class="bg-white p-5 rounded-2xl border border-indigo-100 flex flex-col gap-4">
        <div class="flex items-baseline justify-between gap-3">
            <h3 id="tajuk-peranan" class="text-base font-extrabold text-slate-900">Pengguna mengikut peranan</h3>
            <a href="{{ route('admin.users') }}" class="text-sm font-bold text-indigo-800 hover:text-indigo-950">Urus pengguna →</a>
        </div>
        <ul class="flex flex-col gap-3">
            @foreach ($roles as $role)
                <li class="grid grid-cols-[150px_1fr_48px] items-center gap-3">
                    <span class="text-sm font-bold text-slate-700">{{ $role['label'] }}</span>
                    <span class="h-3 rounded-r bg-indigo-50 overflow-hidden" aria-hidden="true">
                        <span class="block h-3 rounded-r bg-indigo-700" style="width: {{ max(2, round($role['count'] / $roleMax * 100)) }}%"></span>
                    </span>
                    <span class="text-sm font-extrabold text-right tabular-nums">{{ number_format($role['count']) }}</span>
                </li>
            @endforeach
        </ul>
        <p class="text-xs text-slate-500">Pengguna aktif sahaja. Seorang pengguna boleh memegang lebih daripada satu peranan.</p>
    </section>

    <section aria-labelledby="tajuk-data-induk" class="bg-white p-5 rounded-2xl border border-indigo-100 flex flex-col gap-4">
        <h3 id="tajuk-data-induk" class="text-base font-extrabold text-slate-900">Data induk</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            @foreach ($masterData as $item)
                <a href="{{ $item['href'] }}" class="flex items-center justify-between gap-3 min-h-16 px-3.5 py-3 rounded-xl border border-indigo-100 bg-indigo-50/30 hover:border-indigo-300 hover:bg-indigo-50 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-300">
                    <span>
                        <span class="block text-sm font-extrabold text-slate-900">{{ $item['label'] }}</span>
                        <span class="block text-xs font-semibold text-slate-500">{{ number_format($item['count']) }} rekod</span>
                    </span>
                    <svg aria-hidden="true" class="w-4 h-4 text-indigo-800 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 6 6 6-6 6" /></svg>
                </a>
            @endforeach
        </div>
    </section>
</div>

<section aria-labelledby="tajuk-audit" class="bg-white rounded-2xl border border-indigo-100 overflow-hidden" x-data="{ event: 'all' }">
    <div class="px-5 py-4 flex flex-wrap items-center justify-between gap-3 border-b border-indigo-50">
        <h3 id="tajuk-audit" class="text-base font-extrabold text-slate-900">Aktiviti terkini</h3>
        <div class="flex flex-wrap items-center gap-3">
            <div role="group" aria-label="Jenis peristiwa" class="flex p-[3px] rounded-[10px] bg-indigo-50">
                @foreach ($auditFilters as $event => $label)
                    <button type="button" x-on:click="event = '{{ $event }}'" x-bind:aria-pressed="event === '{{ $event }}'"
                        x-bind:class="event === '{{ $event }}' ? 'bg-white text-indigo-950 shadow-sm' : 'text-slate-600'"
                        class="min-h-8 px-3 rounded-lg text-xs font-extrabold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-300 {{ $event === 'all' ? 'bg-white text-indigo-950 shadow-sm' : 'text-slate-600' }}">{{ $label }}</button>
                @endforeach
            </div>
            <a href="{{ route('admin.audit-logs') }}" class="text-sm font-bold text-indigo-800 hover:text-indigo-950">Semua log audit →</a>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[680px] text-sm">
            <thead class="bg-indigo-50/40 text-xs text-slate-600 text-left">
                <tr>
                    <th scope="col" class="px-5 py-2.5 font-extrabold">Masa</th>
                    <th scope="col" class="px-5 py-2.5 font-extrabold">Pengguna</th>
                    <th scope="col" class="px-5 py-2.5 font-extrabold">Peristiwa</th>
                    <th scope="col" class="px-5 py-2.5 font-extrabold">Rekod</th>
                </tr>
            </thead>
            @foreach ($auditLists as $event => $audits)
                <tbody x-show="event === '{{ $event }}'" @if ($event !== 'all') x-cloak style="display: none" @endif>
                    @forelse ($audits as $audit)
                        <tr class="border-t border-indigo-50">
                            <td class="px-5 py-3 whitespace-nowrap text-slate-600 tabular-nums">{{ $audit->created_at?->format('d/m/Y H:i') }}</td>
                            <td class="px-5 py-3 font-bold text-slate-900">{{ $audit->user?->name ?? 'Sistem / tidak diketahui' }}</td>
                            <td class="px-5 py-3"><span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-extrabold {{ $eventLabels[$audit->event][1] ?? 'bg-slate-100 text-slate-700' }}">{{ $eventLabels[$audit->event][0] ?? ucfirst($audit->event) }}</span></td>
                            <td class="px-5 py-3 text-slate-700">{{ class_basename($audit->auditable_type) }} #{{ $audit->auditable_id }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-8 text-center text-slate-500">Tiada aktiviti.</td></tr>
                    @endforelse
                </tbody>
            @endforeach
        </table>
    </div>
</section>
