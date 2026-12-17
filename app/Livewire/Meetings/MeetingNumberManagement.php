<?php

namespace App\Livewire\Meetings;

use App\Models\Meeting;
use App\Models\MeetingName;
use App\Models\MeetingNumber;
use App\Models\MeetingYear;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class MeetingNumberManagement extends Component
{
    use WithPagination;

    public bool $showModal = false;
    public ?string $meetingNumberUuid = null;
    public ?int $number = null;
    public bool $is_active = true;
    public string $statusFilter = ''; // '' | 'active' | 'inactive'
    public ?string $deletingUuid = null;

    public function setStatusFilter(string $status): void
    {
        $this->statusFilter = in_array($status, ['active', 'inactive'], true) ? $status : '';
        $this->resetPage();
    }

    public function confirmDelete(string $uuid): void
    {
        $this->ensureUrusSetia();
        $meetingNumber = MeetingNumber::where('uuid', $uuid)->firstOrFail();
        $this->deletingUuid = $meetingNumber->meetings()->withTrashed()->exists() ? null : $meetingNumber->uuid;
    }

    public function cancelDelete(): void
    {
        $this->deletingUuid = null;
    }

    public function mount(): void
    {
        $this->ensureUrusSetia();
    }

    public function openModal(?string $uuid = null): void
    {
        $this->ensureUrusSetia();
        $this->resetErrorBag();
        $this->meetingNumberUuid = $uuid;

        if ($uuid) {
            $meetingNumber = MeetingNumber::where('uuid', $uuid)->firstOrFail();
            $this->number = $meetingNumber->number;
            $this->is_active = $meetingNumber->is_active;
        } else {
            $this->reset(['meetingNumberUuid']);
            $this->number = $this->nextNumber();
            $this->is_active = true;
        }

        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->reset(['number', 'is_active', 'meetingNumberUuid']);
    }

    public function save(): void
    {
        $this->ensureUrusSetia();

        $this->validate([
            'number' => [
                'required',
                'integer',
                'min:1',
                'max:99',
                Rule::unique('meeting_numbers', 'number')->ignore($this->meetingNumberUuid, 'uuid'),
            ],
            'is_active' => ['boolean'],
        ], [
            'number.unique' => 'Bilangan Mesyuarat ini telah wujud.',
        ], [
            'number' => 'Bilangan Mesyuarat',
        ]);

        $meetingNumber = $this->meetingNumberUuid
            ? MeetingNumber::where('uuid', $this->meetingNumberUuid)->firstOrFail()
            : new MeetingNumber();

        $meetingNumber->fill([
            'number' => $this->number,
            'is_active' => $this->is_active,
        ]);
        $meetingNumber->save();

        session()->flash('message', $this->meetingNumberUuid
            ? 'Bilangan Mesyuarat berjaya dikemaskini!'
            : 'Bilangan Mesyuarat baharu berjaya didaftarkan!');

        $this->closeModal();
    }

    public function setStatus(string $uuid, bool $active): void
    {
        $this->ensureUrusSetia();

        MeetingNumber::where('uuid', $uuid)->firstOrFail()->update(['is_active' => $active]);

        session()->flash('message', $active
            ? 'Bilangan Mesyuarat berjaya diaktifkan.'
            : 'Bilangan Mesyuarat berjaya dinyahaktifkan.');
    }

    public function delete(string $uuid): void
    {
        $this->ensureUrusSetia();
        $this->deletingUuid = null;

        $meetingNumber = MeetingNumber::where('uuid', $uuid)->firstOrFail();

        if ($meetingNumber->meetings()->withTrashed()->exists()) {
            session()->flash('error', 'Bilangan Mesyuarat tidak boleh dipadam kerana telah digunakan oleh rekod mesyuarat. Sila nyahaktifkan sahaja.');

            return;
        }

        $meetingNumber->delete();

        session()->flash('message', 'Bilangan Mesyuarat berjaya dipadamkan.');
    }

    /**
     * Bilangan tertinggi + 1, termasuk yang telah dipadam (peraturan sedia ada).
     */
    private function nextNumber(): int
    {
        return (int) MeetingNumber::withTrashed()->max('number') + 1;
    }

    protected function ensureUrusSetia(): void
    {
        abort_unless(auth()->user()?->hasRole('pentadbir_urus_setia') && auth()->user()->canUseSystem(), 403);
    }

    public function render()
    {
        $statusCounts = MeetingNumber::query()->toBase()->selectRaw('is_active, count(*) as total')->groupBy('is_active')->pluck('total', 'is_active');
        $counts = ['active' => (int) ($statusCounts[1] ?? 0), 'inactive' => (int) ($statusCounts[0] ?? 0)];
        $counts[''] = $counts['active'] + $counts['inactive'];

        // Reka bentuk diluluskan 14/12/2026: bilangan mesyuarat, mesyuarat terkini dan nama mesyuarat yang
        // memakai bilangan ini; Padam disekat jika dirujuk oleh mana-mana mesyuarat (termasuk dipadam).
        $meetingNumbers = MeetingNumber::query()
            ->withCount(['meetings', 'meetings as all_meetings_count' => fn ($query) => $query->withTrashed()])
            ->when($this->statusFilter !== '', fn ($query) => $query->where('is_active', $this->statusFilter === 'active'))
            ->orderBy('number')
            ->paginate(10);

        $usage = Meeting::with(['meetingName', 'meetingNumber', 'meetingYear'])
            ->whereIn('meeting_number_id', $meetingNumbers->getCollection()->pluck('id'))
            ->orderByDesc('meeting_date')
            ->orderByDesc('id')
            ->get()
            ->groupBy('meeting_number_id')
            ->map(fn ($meetings) => [
                'latest' => $meetings->first(),
                'names' => $meetings->pluck('meetingName.code')->filter()->unique()->sort()->values(),
            ]);

        $editing = $this->showModal && $this->meetingNumberUuid
            ? MeetingNumber::withCount('meetings')->where('uuid', $this->meetingNumberUuid)->first()
            : null;

        $typed = is_numeric($this->number) ? (int) $this->number : null;
        $duplicate = $this->showModal && $typed !== null && MeetingNumber::withTrashed()
            ->where('number', $typed)
            ->when($this->meetingNumberUuid, fn ($query) => $query->where('uuid', '!=', $this->meetingNumberUuid))
            ->exists();

        // Contoh label: utamakan nama yang menerima permohonan (JTICT).
        $sampleName = MeetingName::query()->active()->orderByDesc('accepts_applications')->ordered()->value('code') ?? 'JTICTNS';
        $sampleYear = MeetingYear::query()->where('is_active', true)->max('year') ?? now()->year;

        return view('livewire.meetings.meeting-number-management', [
            'meetingNumbers' => $meetingNumbers,
            'counts' => $counts,
            'usage' => $usage,
            'next' => $this->nextNumber(),
            'preview' => MeetingNumber::query()->active()->orderBy('number')->pluck('number'),
            'inactiveTotal' => $counts['inactive'],
            'editing' => $editing,
            'typed' => $typed,
            'duplicate' => $duplicate,
            'sample' => $typed ? "{$sampleName} Bil. {$typed}/{$sampleYear}" : '—',
            'deleting' => $this->deletingUuid ? MeetingNumber::where('uuid', $this->deletingUuid)->first() : null,
        ]);
    }
}
