<?php

namespace App\Livewire\BankProjects;

use App\Enums\ProjectStatus;
use App\Models\Agency;
use App\Models\ProcurementType;
use App\Models\Project;
use App\Services\BankProjectQueryService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * BP3: Bank Projek, iaitu senarai permohonan dan projek SPPICT v1 (BP0 §H.1). Baca sahaja.
 *
 * Akses ikut ProjectPolicy@viewAny: pengguna biasa (agensi sendiri), Urus Setia dan Pengurusan (semua agensi).
 * Superadmin tiada akses (I.9).
 */
#[Layout('layouts.app')]
class BankProjectList extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $year = '';

    #[Url(except: '')]
    public string $agency = '';

    #[Url(except: '')]
    public string $procurement = '';

    #[Url(except: '')]
    public string $decision = '';

    #[Url(except: '')]
    public string $project = '';

    #[Url(except: '')]
    public string $cost_min = '';

    #[Url(except: '')]
    public string $cost_max = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', Project::class);
    }

    public function updating($property): void
    {
        if (in_array($property, BankProjectQueryService::FILTERS, true)) {
            $this->resetPage();
        }
    }

    /** Tab keputusan (reka bentuk diluluskan 14/12/2026). */
    public function setDecision(string $decision): void
    {
        $this->decision = array_key_exists($decision, BankProjectQueryService::DECISIONS) ? $decision : '';
        $this->resetPage();
    }

    /** Kad ringkasan: tapis status projek; klik semula mengosongkan. */
    public function toggleProject(string $project): void
    {
        $this->project = in_array($project, [ProjectStatus::InProgress->value, BankProjectQueryService::NOT_MONITORED], true) && $this->project !== $project ? $project : '';
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(BankProjectQueryService::FILTERS);
        $this->resetPage();
    }

    /** @return array<string, string> */
    public function filters(): array
    {
        return collect(BankProjectQueryService::FILTERS)->mapWithKeys(fn ($key) => [$key => $this->{$key}])->all();
    }

    public function render(BankProjectQueryService $query)
    {
        // Kebenaran disemak semula pada setiap permintaan (peranan / status akaun mungkin berubah).
        Gate::authorize('viewAny', Project::class);

        $user = Auth::user();
        $allAgencies = $query->seesAllAgencies($user);
        $filters = $this->filters();

        // Kiraan tab keputusan: semua penapis lain kekal, keputusan ditukar.
        $decisionCounts = ['' => $query->list($user, ['decision' => ''] + $filters)->count()];
        foreach (array_keys(BankProjectQueryService::DECISIONS) as $code) {
            $decisionCounts[$code] = $query->list($user, ['decision' => $code] + $filters)->count();
        }

        // Kad ringkasan mengikut penapis semasa; kad status projek menggantikan penapis status projek sahaja.
        $summary = [
            'total' => $query->list($user, $filters)->count(),
            'cost' => (float) $query->list($user, $filters)->reorder()->sum('total_cost'),
            'in_progress' => $query->list($user, ['project' => ProjectStatus::InProgress->value] + $filters)->count(),
            'not_monitored' => $query->list($user, ['project' => BankProjectQueryService::NOT_MONITORED] + $filters)->count(),
        ];

        $agencies = $allAgencies ? Agency::orderBy('name')->get(['id', 'name']) : collect();
        $procurementTypes = ProcurementType::orderBy('name')->get(['id', 'name']);

        return view('livewire.bank-projects.bank-project-list', [
            'applications' => $query->list($user, $filters)->paginate(20),
            'decisionCounts' => $decisionCounts,
            'summary' => $summary,
            'allAgencies' => $allAgencies,
            'years' => $query->years($user),
            'agencies' => $agencies,
            'procurementTypes' => $procurementTypes,
            'projectOptions' => [
                ...collect(ProjectStatus::cases())
                    ->reject(fn (ProjectStatus $status) => in_array($status, [ProjectStatus::NotStarted], true))
                    ->mapWithKeys(fn (ProjectStatus $status) => [$status->value => $status->label()])
                    ->all(),
                BankProjectQueryService::NOT_MONITORED => 'Belum Dimulakan Pemantauan',
                BankProjectQueryService::NO_PROJECT => 'Tiada Projek (permohonan sahaja)',
            ],
            'hasFilters' => collect($this->filters())->filter(fn ($value) => $value !== '')->isNotEmpty(),
        ]);
    }
}
