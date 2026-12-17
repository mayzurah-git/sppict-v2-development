<?php

namespace App\Livewire;

use App\Enums\ApplicationStatus;
use App\Models\Agency;
use App\Models\Application;
use App\Models\ApplicationReview;
use App\Models\Meeting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * PP4.2: senarai permohonan Lengkap yang menunggu keputusan Pra JTICT (Urus Setia sahaja).
 * Keputusan direkodkan di halaman butiran permohonan (ViewApplication) melalui ApplicationDecisionService.
 * Reka bentuk diluluskan 15/12/2026: kad mengikut Mesyuarat JTICT sasaran, penapis agensi & susunan,
 * tempoh menunggu sejak disahkan Lengkap (amber >= 14 hari) dan sebab bagi rekod perlu semakan manual.
 */
#[Layout('layouts.app')]
class PreJtictList extends Component
{
    use WithPagination;

    /** Penanda visual sahaja; sama seperti Senarai Permohonan. */
    public const AGING_DAYS = 14;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $agency = '';

    #[Url(as: 'mesyuarat', except: '')]
    public string $meeting = '';

    #[Url(except: 'old')]
    public string $sort = 'old'; // old = paling lama menunggu | new = terkini disahkan Lengkap

    public function mount(): void
    {
        Gate::authorize('viewPreJtictQueue', Application::class);
    }

    public function updating($property): void
    {
        if (in_array($property, ['search', 'agency', 'sort'], true)) {
            $this->resetPage();
        }
    }

    public function setMeeting(string $meeting): void
    {
        $this->meeting = ctype_digit($meeting) ? $meeting : '';
        $this->resetPage();
    }

    /** Senarai menunggu + carian + agensi (tanpa penapis mesyuarat). */
    private function awaiting(): Builder
    {
        return Application::awaitingPreJtictDecision()
            ->when($this->search !== '', fn (Builder $query) => $query->where(fn (Builder $q) => $q
                ->where('reference_number', 'like', '%' . $this->search . '%')
                ->orWhere('title', 'like', '%' . $this->search . '%')))
            ->when(ctype_digit($this->agency), fn (Builder $query) => $query->where('agency_id', (int) $this->agency));
    }

    public function render()
    {
        // Kebenaran disemak semula pada setiap permintaan (peranan / status akaun mungkin berubah).
        Gate::authorize('viewPreJtictQueue', Application::class);

        $perMeeting = $this->awaiting()->toBase()->selectRaw('jtict_meeting_id, count(*) as total')->groupBy('jtict_meeting_id')->pluck('total', 'jtict_meeting_id');
        $meetings = Meeting::withTrashed()->with(['meetingName', 'meetingNumber', 'meetingYear'])
            ->whereIn('id', $perMeeting->keys())->get()
            ->sortBy(fn (Meeting $meeting) => [$meeting->preJtictAcceptanceBlocker() === null ? 0 : 1, $meeting->meeting_date?->timestamp ?? 0])
            ->values();
        $tiles = $meetings->map(fn (Meeting $meeting) => [
            'id' => (string) $meeting->id,
            'meeting' => $meeting,
            'count' => (int) $perMeeting[$meeting->id],
            'blocker' => $meeting->preJtictAcceptanceBlocker(),
            'daysUntil' => $meeting->meeting_date && $meeting->meeting_date->gte(today()) ? (int) today()->diffInDays($meeting->meeting_date) : null,
        ]);
        $blockedTotal = $tiles->whereNotNull('blocker')->sum('count');

        $completedAt = ApplicationReview::selectRaw('max(created_at)')
            ->whereColumn('application_id', 'applications.id')
            ->where('to_status', ApplicationStatus::Complete->value);

        $applications = $this->awaiting()
            // PP4.3A: relation mesyuarat untuk label & semakan PP42B-01 (Application::preJtictAcceptanceBlocker)
            ->with(['agency:id,code,name', 'applicant:id,name', 'applicationCategoryMaster', 'jtictMeeting.meetingName', 'jtictMeeting.meetingNumber', 'jtictMeeting.meetingYear', 'latestCompleteReview', 'latestPreJtictDecision'])
            ->when(ctype_digit($this->meeting), fn (Builder $query) => $query->where('jtict_meeting_id', (int) $this->meeting))
            ->select('applications.*')
            ->orderBy($completedAt, $this->sort === 'new' ? 'desc' : 'asc')
            ->orderBy('applications.id', $this->sort === 'new' ? 'desc' : 'asc')
            ->paginate(15);

        $manual = Application::needsManualPreJtictReview()
            ->with(['agency:id,code,name', 'jtictMeeting'])
            ->withExists([
                'reviews as has_complete_review' => fn (Builder $review) => $review->where('to_status', ApplicationStatus::Complete->value),
                'decisions as has_final_pre_jtict' => fn (Builder $decision) => $decision->finalPreJtict(),
            ])
            ->orderBy('created_at')
            ->get()
            ->each(fn (Application $app) => $app->setAttribute('manual_reason', match (true) {
                ! $app->jtict_meeting_id => 'tiada Mesyuarat JTICT',
                ! $app->has_complete_review => 'tiada rekod semakan kelengkapan (PP2)',
                default => 'telah mempunyai keputusan Pra JTICT',
            }));

        return view('livewire.pre-jtict-list', [
            'applications' => $applications,
            'tiles' => $tiles,
            'total' => (int) $perMeeting->sum(),
            'blockedTotal' => (int) $blockedTotal,
            'selectedTile' => $tiles->firstWhere('id', $this->meeting),
            'agencies' => Agency::orderBy('name')->get(['id', 'name']),
            'manual' => $manual,
        ]);
    }
}
