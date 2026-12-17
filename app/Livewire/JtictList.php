<?php

namespace App\Livewire;

use App\Models\Application;
use App\Models\Meeting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * PP4.3A: senarai permohonan Dalam Proses JTICT (Urus Setia sahaja), dibahagikan kepada
 * Sedia Diputuskan, Menunggu Mesyuarat dan Perlu Semakan Manual. Keputusan direkodkan di halaman
 * butiran permohonan (ViewApplication) melalui ApplicationDecisionService; tiada tindakan pukal.
 * Reka bentuk diluluskan 15/12/2026: kad mengikut Mesyuarat JTICT (kemajuan X/Y direkod), tab kumpulan
 * (lalai Sedia diputuskan) dan penanda amber jika mesyuarat telah bersidang >= 14 hari.
 */
#[Layout('layouts.app')]
class JtictList extends Component
{
    /** Penanda visual sahaja; sama seperti Keputusan Pra JTICT. */
    public const AGING_DAYS = 14;

    public const TABS = ['ready', 'waiting', 'manual'];

    #[Url(except: '')]
    public string $search = '';

    #[Url(as: 'mesyuarat', except: '')]
    public string $meeting = '';

    #[Url(as: 'kumpulan', except: 'ready')]
    public string $tab = 'ready';

    public function mount(): void
    {
        Gate::authorize('viewJtictQueue', Application::class);
    }

    public function setMeeting(string $meeting): void
    {
        $this->meeting = ctype_digit($meeting) ? $meeting : '';
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, self::TABS, true) ? $tab : 'ready';
    }

    public function render()
    {
        // Kebenaran disemak semula pada setiap permintaan (peranan / status akaun mungkin berubah).
        Gate::authorize('viewJtictQueue', Application::class);

        $tab = in_array($this->tab, self::TABS, true) ? $this->tab : 'ready';
        $filter = function (Builder $query): void {
            $query->when($this->search !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('reference_number', 'like', '%' . $this->search . '%')
                ->orWhere('title', 'like', '%' . $this->search . '%')))
                ->when(ctype_digit($this->meeting), fn (Builder $q) => $q->where('jtict_meeting_id', (int) $this->meeting));
        };
        $scopes = ['ready' => 'awaitingJtictDecision', 'waiting' => 'scheduledForJtict', 'manual' => 'needsManualJtictReview'];
        $counts = collect($scopes)->map(fn (string $scope) => Application::{$scope}()->tap($filter)->count());

        $applications = Application::{$scopes[$tab]}()
            ->with(['agency:id,code,name', 'applicant:id,name', 'applicationCategoryMaster', 'jtictMeeting.meetingName', 'jtictMeeting.meetingNumber', 'jtictMeeting.meetingYear', 'latestPreJtictDecision'])
            ->tap($filter)
            ->when($tab !== 'manual', fn (Builder $query) => $query->orderBy(
                Meeting::select('meeting_date')->whereColumn('meetings.id', 'applications.jtict_meeting_id')
            ))
            ->orderBy('created_at')->orderBy('id')
            ->get();

        // Kad mesyuarat: hanya mesyuarat sah (sedia diputuskan / menunggu), tidak dipengaruhi carian.
        $pending = Application::query()
            ->where(fn (Builder $q) => $q->awaitingJtictDecision()->orWhere(fn (Builder $q) => $q->scheduledForJtict()))
            ->toBase()->selectRaw('jtict_meeting_id, count(*) as total')->groupBy('jtict_meeting_id')->pluck('total', 'jtict_meeting_id');
        $decided = Application::whereIn('jtict_meeting_id', $pending->keys())
            ->has('latestJtictDecision')
            ->toBase()->selectRaw('jtict_meeting_id, count(*) as total')->groupBy('jtict_meeting_id')->pluck('total', 'jtict_meeting_id');

        $tiles = Meeting::with(['meetingName', 'meetingNumber', 'meetingYear'])
            ->whereIn('id', $pending->keys())->get()
            ->map(function (Meeting $meeting) use ($pending, $decided) {
                $sat = $meeting->meeting_date->lte(today());
                $done = (int) ($decided[$meeting->id] ?? 0);
                $open = (int) $pending[$meeting->id];

                return [
                    'id' => (string) $meeting->id,
                    'meeting' => $meeting,
                    'count' => $open,
                    'sat' => $sat,
                    'days' => (int) $meeting->meeting_date->copy()->startOfDay()->diffInDays(today(), true),
                    'decided' => $done,
                    'total' => $done + $open,
                ];
            })
            // Telah bersidang dahulu (terkini dahulu), kemudian akan datang (terdekat dahulu)
            ->sortBy(fn (array $tile) => [$tile['sat'] ? 0 : 1, $tile['sat'] ? -$tile['meeting']->meeting_date->timestamp : $tile['meeting']->meeting_date->timestamp])
            ->values();

        return view('livewire.jtict-list', [
            'applications' => $applications,
            'activeTab' => $tab,
            'counts' => $counts,
            'tiles' => $tiles,
            'total' => Application::pendingJtict()->count(),
            'readyTotal' => Application::awaitingJtictDecision()->count(),
        ]);
    }
}
