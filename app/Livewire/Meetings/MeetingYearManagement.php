<?php

namespace App\Livewire\Meetings;

use App\Models\Meeting;
use App\Models\MeetingName;
use App\Models\MeetingYear;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class MeetingYearManagement extends Component
{
    use WithPagination;

    public bool $showModal = false;
    public ?string $meetingYearUuid = null;
    public ?int $year = null;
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
        $meetingYear = MeetingYear::where('uuid', $uuid)->firstOrFail();
        $this->deletingUuid = $meetingYear->meetings()->withTrashed()->exists() ? null : $meetingYear->uuid;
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
        $this->meetingYearUuid = $uuid;

        if ($uuid) {
            $meetingYear = MeetingYear::where('uuid', $uuid)->firstOrFail();
            $this->year = $meetingYear->year;
            $this->is_active = $meetingYear->is_active;
        } else {
            $this->reset(['meetingYearUuid']);
            $this->year = $this->nextYear();
            $this->is_active = true;
        }

        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->reset(['year', 'is_active', 'meetingYearUuid']);
    }

    public function save(): void
    {
        $this->ensureUrusSetia();

        $this->validate([
            'year' => [
                'required',
                'integer',
                'min:2000',
                'max:2100',
                Rule::unique('meeting_years', 'year')->ignore($this->meetingYearUuid, 'uuid'),
            ],
            'is_active' => ['boolean'],
        ], [
            'year.unique' => 'Tahun Mesyuarat ini telah wujud.',
        ], [
            'year' => 'Tahun Mesyuarat',
        ]);

        $meetingYear = $this->meetingYearUuid
            ? MeetingYear::where('uuid', $this->meetingYearUuid)->firstOrFail()
            : new MeetingYear();

        $meetingYear->fill([
            'year' => $this->year,
            'is_active' => $this->is_active,
        ]);
        $meetingYear->save();

        session()->flash('message', $this->meetingYearUuid
            ? 'Tahun Mesyuarat berjaya dikemaskini!'
            : 'Tahun Mesyuarat baharu berjaya didaftarkan!');

        $this->closeModal();
    }

    public function setStatus(string $uuid, bool $active): void
    {
        $this->ensureUrusSetia();

        MeetingYear::where('uuid', $uuid)->firstOrFail()->update(['is_active' => $active]);

        session()->flash('message', $active
            ? 'Tahun Mesyuarat berjaya diaktifkan.'
            : 'Tahun Mesyuarat berjaya dinyahaktifkan.');
    }

    public function delete(string $uuid): void
    {
        $this->ensureUrusSetia();
        $this->deletingUuid = null;

        $meetingYear = MeetingYear::where('uuid', $uuid)->firstOrFail();

        if ($meetingYear->meetings()->withTrashed()->exists()) {
            session()->flash('error', 'Tahun Mesyuarat tidak boleh dipadam kerana telah digunakan oleh rekod mesyuarat. Sila nyahaktifkan sahaja.');

            return;
        }

        $meetingYear->delete();

        session()->flash('message', 'Tahun Mesyuarat berjaya dipadamkan.');
    }

    /**
     * Tahun tertinggi + 1, termasuk yang telah dipadam; tahun semasa jika tiada rekod (peraturan sedia ada).
     */
    private function nextYear(): int
    {
        $latest = MeetingYear::withTrashed()->max('year');

        return $latest ? (int) $latest + 1 : now()->year;
    }

    protected function ensureUrusSetia(): void
    {
        abort_unless(auth()->user()?->hasRole('pentadbir_urus_setia') && auth()->user()->canUseSystem(), 403);
    }

    public function render()
    {
        $statusCounts = MeetingYear::query()->toBase()->selectRaw('is_active, count(*) as total')->groupBy('is_active')->pluck('total', 'is_active');
        $counts = ['active' => (int) ($statusCounts[1] ?? 0), 'inactive' => (int) ($statusCounts[0] ?? 0)];
        $counts[''] = $counts['active'] + $counts['inactive'];

        // Reka bentuk diluluskan 14/12/2026 (tanpa lajur siri mesyuarat): bilangan mesyuarat dan yang terkini;
        // Padam disekat jika tahun dirujuk oleh mana-mana mesyuarat (termasuk dipadam).
        $meetingYears = MeetingYear::query()
            ->withCount(['meetings', 'meetings as all_meetings_count' => fn ($query) => $query->withTrashed()])
            ->when($this->statusFilter !== '', fn ($query) => $query->where('is_active', $this->statusFilter === 'active'))
            ->orderByDesc('year')
            ->paginate(10);

        $latest = Meeting::with(['meetingName', 'meetingNumber', 'meetingYear'])
            ->whereIn('meeting_year_id', $meetingYears->getCollection()->pluck('id'))
            ->orderByDesc('meeting_date')
            ->orderByDesc('id')
            ->get()
            ->unique('meeting_year_id')
            ->keyBy('meeting_year_id');

        $editing = $this->showModal && $this->meetingYearUuid
            ? MeetingYear::withCount('meetings')->where('uuid', $this->meetingYearUuid)->first()
            : null;

        $typed = is_numeric($this->year) ? (int) $this->year : null;
        $duplicate = $this->showModal && $typed !== null && MeetingYear::withTrashed()
            ->where('year', $typed)
            ->when($this->meetingYearUuid, fn ($query) => $query->where('uuid', '!=', $this->meetingYearUuid))
            ->exists();

        // Contoh label: utamakan nama yang menerima permohonan (JTICT).
        $sampleName = MeetingName::query()->active()->orderByDesc('accepts_applications')->ordered()->value('code') ?? 'JTICTNS';

        // Semakan tahun semasa dan tahun hadapan (paparan sahaja).
        $currentYear = now()->year;
        $known = MeetingYear::query()->whereIn('year', [$currentYear, $currentYear + 1])->pluck('is_active', 'year');
        $checks = collect([[$currentYear, 'Tahun semasa'], [$currentYear + 1, 'Tahun hadapan']])->map(function (array $item) use ($known): array {
            [$year, $label] = $item;
            $registered = $known->has($year);
            $active = $registered && $known[$year];

            return [
                'ok' => $active,
                'title' => "{$label} ({$year}) " . ($active ? 'aktif' : ($registered ? 'tidak aktif' : 'belum didaftarkan')),
                'hint' => $active
                    ? 'Boleh dipilih dalam borang Daftar Mesyuarat.'
                    : "Mesyuarat tahun {$year} tidak dapat didaftarkan sehingga tahun ini " . ($registered ? 'diaktifkan.' : 'ditambah.'),
            ];
        });

        return view('livewire.meetings.meeting-year-management', [
            'meetingYears' => $meetingYears,
            'counts' => $counts,
            'latest' => $latest,
            'next' => $this->nextYear(),
            'currentYear' => $currentYear,
            'checks' => $checks,
            'preview' => MeetingYear::query()->active()->orderBy('year')->pluck('year'),
            'inactiveTotal' => $counts['inactive'],
            'editing' => $editing,
            'typed' => $typed,
            'duplicate' => $duplicate,
            'sample' => $typed ? "{$sampleName} Bil. 1/{$typed}" : '—',
            'deleting' => $this->deletingUuid ? MeetingYear::where('uuid', $this->deletingUuid)->first() : null,
        ]);
    }
}
