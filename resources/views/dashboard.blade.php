<x-app-layout>
    @php
        // Latar ikut peranan (App\Support\RoleTheme 'canvas').
        $dashboardRole = auth()->user()->hasRole('superadmin') ? 'superadmin'
            : (auth()->user()->hasRole('pengguna_biasa') ? 'pengguna'
            : (auth()->user()->hasRole('pengurusan') && ! auth()->user()->hasAnyRole(['superadmin', 'pentadbir_urus_setia']) ? 'pengurusan' : null));
    @endphp
    <div @class(['py-8 min-h-screen', 'bg-sky-50/60' => $dashboardRole === 'pengguna', 'bg-slate-100/70' => $dashboardRole === 'pengurusan', 'bg-indigo-50/50' => $dashboardRole === 'superadmin', 'bg-brand-canvas' => $dashboardRole === null])>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @hasrole('superadmin')
                @include('dashboard.superadmin')
            @else
                @if (auth()->user()->hasRole('pentadbir_urus_setia'))
                    @include('dashboard.urus-setia')
                @elseif (auth()->user()->hasRole('pengguna_biasa'))
                    @include('dashboard.pengguna')
                @elseif (auth()->user()->hasRole('pengurusan'))
                    @include('dashboard.pengurusan') {{-- SP5 --}}
                @else
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-6 rounded-2xl shadow-sm border border-slate-100">
                        <div><h2 class="text-2xl font-black text-slate-900 tracking-tight">Sistem Permohonan Projek ICT (SPPICT) v2</h2><p class="text-xs text-slate-500 mt-1">Sistem Permohonan dan Pemantauan Projek ICT.</p></div>
                        @can('create', \App\Models\Application::class)
                            <a href="{{ url('/application/new') }}" class="inline-flex items-center justify-center px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-md transition hover:scale-105"><span class="mr-1.5 text-base">+</span> Permohonan Baharu</a>
                        @endcan
                    </div>

                    @include('livewire.partials.jtict-status', ['meeting' => \App\Models\Meeting::currentJtict()])
                    <livewire:application-list />
                @endif
            @endhasrole
        </div>
    </div>
</x-app-layout>
