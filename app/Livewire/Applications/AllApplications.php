<?php

namespace App\Livewire\Applications;

use App\Enums\ApplicationStatus;
use App\Enums\ProjectSource;
use App\Models\Agency;
use App\Models\Application;
use App\Models\ApplicationCategory;
use App\Models\ApplicationReview;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Senarai Permohonan Urus Setia (reka bentuk diluluskan 14/12/2026): semua permohonan SPPICT v2, semua agensi,
 * mengikut aliran status. Peraturan sedia ada dikekalkan: draf pemohon lain tidak dipaparkan (PP3, hanya
 * "Draf saya"), dan rekod SPPICT v1 kekal dalam Bank Projek (BP3).
 */
#[Layout('layouts.app')]
class AllApplications extends Component
{
    use WithPagination;

    /** Tempoh (hari) dalam status yang menunggu Urus Setia sebelum ditanda amber. Penanda visual sahaja. */
    public const AGING_DAYS = 14;

    /** Status yang menunggu tindakan Urus Setia. */
    public const URUS_SETIA_STAGES = [ApplicationStatus::Submitted, ApplicationStatus::Complete, ApplicationStatus::InJtict];

    /** Status yang menunggu pemohon. */
    public const APPLICANT_STAGES = [ApplicationStatus::NeedsAmendment, ApplicationStatus::PreJtictAmendment];

    #[Url(as: 'status', except: 'SUBMITTED')]
    public string $stage = 'SUBMITTED'; // 'ALL' atau nilai ApplicationStatus (kecuali Draf)

    #[Url(as: 'draf', except: false)]
    public bool $mine = false;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $agency = '';

    #[Url(except: '')]
    public string $category = '';

    #[Url(except: 'new')]
    public string $sort = 'new'; // new | old

    public function mount(): void
    {
        $this->ensureUrusSetia();
        $this->stage = $this->validStage($this->stage);
    }

    public function updating($property): void
    {
        if (in_array($property, ['search', 'agency', 'category', 'sort'], true)) {
            $this->resetPage();
        }
    }

    public function setStage(string $stage): void
    {
        $this->stage = $this->validStage($stage);
        $this->mine = false;
        $this->resetPage();
    }

    public function toggleMine(): void
    {
        $this->mine = ! $this->mine;
        $this->resetPage();
    }

    protected function ensureUrusSetia(): void
    {
        abort_unless(Auth::user()?->hasRole('pentadbir_urus_setia') && Auth::user()->canUseSystem(), 403);
    }

    private function validStage(string $stage): string
    {
        $status = ApplicationStatus::tryFrom($stage);

        return $stage === 'ALL' || ($status && $status !== ApplicationStatus::Draft) ? $stage : ApplicationStatus::Submitted->value;
    }

    /** Skop asas: permohonan v2 + carian + agensi + kategori (tanpa status). */
    private function filtered(): Builder
    {
        return Application::query()
            ->where('source', '!=', ProjectSource::V1->value)
            ->when($this->search !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('reference_number', 'like', '%' . $this->search . '%')
                ->orWhere('title', 'like', '%' . $this->search . '%')))
            ->when(ctype_digit($this->agency), fn (Builder $q) => $q->where('agency_id', (int) $this->agency))
            ->when($this->category !== '', fn (Builder $q) => $q->where('application_category', $this->category));
    }

    /**
     * Tarikh permohonan memasuki status semasa: rekod keputusan (Pra JTICT / JTICT) atau semakan terkini ke status
     * itu; jika tiada (cth. penghantaran pertama), tarikh kemaskini terakhir.
     */
    private function sinceSql(): string
    {
        return 'COALESCE('
            . '(select max(d.created_at) from application_decisions d where d.application_id = applications.id and d.to_status = applications.status), '
            . '(select max(r.created_at) from application_reviews r where r.application_id = applications.id and r.to_status = applications.status), '
            . 'applications.updated_at)';
    }

    public function render()
    {
        $this->ensureUrusSetia();
        $user = Auth::user();

        $statusCounts = $this->filtered()
            ->where('status', '!=', ApplicationStatus::Draft->value)
            ->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $draftCount = $this->filtered()->where('status', ApplicationStatus::Draft->value)->where('applicant_id', $user->id)->count();

        $stages = ['ALL' => ['label' => 'Semua', 'hint' => 'Semua status kecuali draf', 'who' => 'none', 'count' => (int) $statusCounts->sum()]];
        foreach ([ApplicationStatus::Submitted, ApplicationStatus::NeedsAmendment, ApplicationStatus::Complete, ApplicationStatus::PreJtictAmendment, ApplicationStatus::InJtict, ApplicationStatus::Closed] as $status) {
            $stages[$status->value] = [
                'label' => $status->label(),
                'hint' => match ($status) {
                    ApplicationStatus::Submitted => 'Menunggu semakan',
                    ApplicationStatus::NeedsAmendment, ApplicationStatus::PreJtictAmendment => 'Pindaan oleh pemohon',
                    ApplicationStatus::Complete => 'Menunggu keputusan Pra JTICT',
                    ApplicationStatus::InJtict => 'Menunggu keputusan JTICT',
                    default => 'Proses telah selesai',
                },
                'who' => in_array($status, self::URUS_SETIA_STAGES, true) ? 'us' : (in_array($status, self::APPLICANT_STAGES, true) ? 'pemohon' : 'none'),
                'count' => (int) ($statusCounts[$status->value] ?? 0),
            ];
        }

        $since = $this->sinceSql();
        $applications = $this->filtered()
            ->with(['applicationCategoryMaster', 'agency:id,code,name', 'latestPreJtictDecision', 'latestJtictDecision'])
            ->select('applications.*')
            ->selectRaw("{$since} as status_since")
            // Tanda "Dihantar semula" sama seperti senarai semakan papan pemuka (PP2 / PP4.2A).
            ->withExists(['reviews as was_returned' => fn ($review) => $review->where(fn ($returned) => $returned
                ->where('to_status', ApplicationStatus::NeedsAmendment->value)
                ->orWhere(fn ($resubmitted) => $resubmitted
                    ->where('from_status', ApplicationStatus::PreJtictAmendment->value)
                    ->where('to_status', ApplicationStatus::Submitted->value)))])
            ->addSelect(['last_resubmitted_from' => ApplicationReview::select('from_status')
                ->whereColumn('application_id', 'applications.id')
                ->where('to_status', ApplicationStatus::Submitted->value)
                ->whereIn('from_status', [ApplicationStatus::NeedsAmendment->value, ApplicationStatus::PreJtictAmendment->value])
                ->latest('id')
                ->limit(1)])
            ->when($this->mine,
                fn (Builder $q) => $q->where('status', ApplicationStatus::Draft->value)->where('applicant_id', $user->id),
                fn (Builder $q) => $q->where('status', '!=', ApplicationStatus::Draft->value)
                    ->when($this->stage !== 'ALL', fn (Builder $q) => $q->where('status', $this->stage)))
            ->orderByRaw($since . ($this->sort === 'old' ? ' asc' : ' desc'))
            ->orderBy('applications.id', $this->sort === 'old' ? 'asc' : 'desc')
            ->paginate(15);

        return view('livewire.applications.all-applications', [
            'applications' => $applications,
            'stages' => $stages,
            'draftCount' => $draftCount,
            'agencies' => Agency::orderBy('name')->get(['id', 'name']),
            'categories' => ApplicationCategory::query()->ordered()->get(['code', 'name']),
        ]);
    }
}
