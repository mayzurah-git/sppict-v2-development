<?php

namespace App\Livewire\Meetings;

use App\Models\Application;
use App\Models\Meeting;
use App\Models\MeetingName;
use App\Models\MeetingYear;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Senarai Mesyuarat (reka bentuk diluluskan 14/12/2026): jalur tempoh permohonan JTICT semasa, tab status,
 * tempoh permohonan Dibuka/Ditutup, bilangan permohonan, menu ⋯ dan dialog padam.
 */
#[Layout('layouts.app')]
class MeetingList extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(as: 'nama', except: '')]
    public string $meetingNameId = '';

    #[Url(as: 'tahun', except: '')]
    public string $meetingYearId = '';

    #[Url(as: 'status', except: '')]
    public string $status = '';

    public ?string $deletingUuid = null;

    public function mount(): void
    {
        $this->ensureUrusSetia();
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['search', 'meetingNameId', 'meetingYearId', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function setStatusFilter(string $status): void
    {
        $this->status = in_array($status, ['1', '0'], true) ? $status : '';
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'meetingNameId', 'meetingYearId', 'status']);
        $this->resetPage();
    }

    public function confirmDelete(string $uuid): void
    {
        $this->ensureUrusSetia();
        $meeting = Meeting::where('uuid', $uuid)->firstOrFail();
        $this->deletingUuid = $meeting->hasLinkedApplications() ? null : $meeting->uuid;
    }

    public function cancelDelete(): void
    {
        $this->deletingUuid = null;
    }

    public function delete(string $uuid): void
    {
        $this->ensureUrusSetia();
        $this->deletingUuid = null;

        $meeting = Meeting::where('uuid', $uuid)->firstOrFail();

        if ($meeting->hasLinkedApplications()) {
            session()->flash('error', "Mesyuarat {$meeting->label()} tidak boleh dipadam kerana telah mempunyai permohonan projek. Sila tetapkan sebagai Tidak Aktif.");

            return;
        }

        $meeting->delete();
        session()->flash('message', "Mesyuarat {$meeting->label()} berjaya dipadamkan.");
    }

    protected function ensureUrusSetia(): void
    {
        abort_unless(auth()->user()?->hasRole('pentadbir_urus_setia') && auth()->user()->canUseSystem(), 403);
    }

    public function render()
    {
        $base = fn (): Builder => Meeting::query()
            ->when($this->search, fn ($query) => $query->where('venue', 'like', '%' . $this->search . '%'))
            ->when($this->meetingNameId, fn ($query) => $query->where('meeting_name_id', $this->meetingNameId))
            ->when($this->meetingYearId, fn ($query) => $query->where('meeting_year_id', $this->meetingYearId));

        $statusCounts = $base()->toBase()->selectRaw('is_active, count(*) as total')->groupBy('is_active')->pluck('total', 'is_active');
        $counts = ['1' => (int) ($statusCounts[1] ?? 0), '0' => (int) ($statusCounts[0] ?? 0)];
        $counts[''] = $counts['1'] + $counts['0'];

        $meetings = $base()
            ->with(['meetingName', 'meetingNumber', 'meetingYear'])
            ->withCount('applications')
            ->when($this->status !== '', fn ($query) => $query->where('is_active', $this->status === '1'))
            ->orderByDesc('meeting_date')
            ->orderByDesc('id')
            ->paginate(10);

        // Padam disekat jika ada permohonan (termasuk dipadam) dirujuk sebagai JTICT atau JPICT.
        $ids = $meetings->getCollection()->pluck('id');
        $linked = Application::withTrashed()
            ->where(fn ($query) => $query->whereIn('jtict_meeting_id', $ids)->orWhereIn('jpict_meeting_id', $ids))
            ->get(['jtict_meeting_id', 'jpict_meeting_id'])
            ->flatMap(fn (Application $application) => [$application->jtict_meeting_id, $application->jpict_meeting_id])
            ->filter()
            ->unique()
            ->flip();

        return view('livewire.meetings.meeting-list', [
            'meetings' => $meetings,
            'counts' => $counts,
            'linked' => $linked,
            'current' => $this->currentWindow(),
            'deleting' => $this->deletingUuid ? Meeting::with(['meetingName', 'meetingNumber', 'meetingYear'])->where('uuid', $this->deletingUuid)->first() : null,
            'meetingNames' => MeetingName::ordered()->get(),
            'meetingYears' => MeetingYear::orderByDesc('year')->get(),
        ]);
    }

    /**
     * Mesyuarat JTICT yang sedang menerima permohonan (sama seperti borang permohonan), untuk jalur di atas senarai.
     *
     * @return array{meeting: Meeting, daysLeft: int, percent: int, applications: int}|null
     */
    private function currentWindow(): ?array
    {
        $meeting = Meeting::currentJtict()?->load(['meetingName', 'meetingNumber', 'meetingYear']);

        if (! $meeting) {
            return null;
        }

        $opens = $meeting->submission_opens_at->copy()->startOfDay();
        $closes = $meeting->submission_closes_at->copy()->startOfDay();
        $totalDays = (int) $opens->diffInDays($closes) + 1;
        $elapsed = (int) $opens->diffInDays(today()) + 1;

        return [
            'meeting' => $meeting,
            'daysLeft' => (int) today()->diffInDays($closes),
            'percent' => (int) round(min(100, max(0, $elapsed / $totalDays * 100))),
            'applications' => $meeting->applications()->count(),
        ];
    }
}
