<?php

namespace App\Livewire\Projects;

use App\Enums\ProjectStatus;
use App\Enums\ScheduleStatus;
use App\Services\DashboardStatisticsService;
use App\Models\Agency;
use App\Models\Application;
use App\Models\ApplicationOfficer;
use App\Models\Project;
use App\Services\ProjectQueryService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * SP2: Senarai Projek (audit SP0 G).
 *
 * - Pengguna biasa: projek agensi sendiri, dan permohonan Lulus JTICT agensi sendiri yang belum dipantau.
 * - Urus Setia (pantau) dan Pengurusan (baca sahaja): semua agensi, dengan penapis agensi.
 * - Superadmin tiada akses (I.9).
 */
#[Layout('layouts.app')]
class ProjectList extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $agency = '';

    /** Lampu jadual: '' | GREEN | AMBER | RED (reka bentuk diluluskan 14/12/2026). */
    #[Url(as: 'jadual', except: '')]
    public string $schedule = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', Project::class);
    }

    public function updating($property): void
    {
        if (in_array($property, ['search', 'status', 'agency', 'schedule'], true)) {
            $this->resetPage();
        }
    }

    /** Tab status: menukar status mengosongkan penapis lampu jadual. */
    public function setStatus(string $status): void
    {
        $this->status = ProjectStatus::tryFrom($status)?->value ?? '';
        $this->schedule = '';
        $this->resetPage();
    }

    /** Kad ringkasan: klik sekali menapis, klik semula mengosongkan. */
    public function setSchedule(string $schedule): void
    {
        $this->schedule = in_array($schedule, ProjectQueryService::SCHEDULES, true) && $this->schedule !== $schedule ? $schedule : '';
        $this->status = '';
        $this->resetPage();
    }

    /** @return array{search: string, status: string, agency: string, schedule: string} */
    public function filters(): array
    {
        return ['search' => $this->search, 'status' => $this->status, 'agency' => $this->agency, 'schedule' => $this->schedule];
    }

    public function render()
    {
        // Kebenaran disemak semula pada setiap permintaan (peranan / status akaun mungkin berubah).
        Gate::authorize('viewAny', Project::class);

        $user = Auth::user();
        $allAgencies = $user->hasAnyRole(['pentadbir_urus_setia', 'pengurusan']);
        $agencyId = $allAgencies ? ($this->agency !== '' ? (int) $this->agency : null) : $user->agency_id;
        $search = trim($this->search);

        // SP5: pertanyaan dikongsi dengan eksport Excel (skop & penapis sama).
        $projects = app(ProjectQueryService::class)->list($user, $this->filters())->paginate(20);

        // Permohonan Lulus JTICT yang belum mempunyai rekod pemantauan (termasuk projek dipadam).
        $awaiting = Application::approvedByJtict()
            ->with(['agency:id,code,name', 'latestJtictDecision'])
            // BP3: rekod SPPICT v1 tanpa pegawai berakaun v2 dilabel "Menunggu Pegawai v2"
            ->withExists(['officers as has_v2_officer' => fn (Builder $q) => $q->whereNull('ended_at')->whereNotNull('user_id')])
            ->whereNotIn('id', Project::withTrashed()->whereNotNull('application_id')->select('application_id'))
            ->when(! $allAgencies, fn (Builder $q) => $q->where('agency_id', $user->agency_id ?? 0))
            ->when($allAgencies && $agencyId, fn (Builder $q) => $q->where('agency_id', $agencyId))
            ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('reference_number', 'like', "%{$search}%")
                ->orWhere('title', 'like', "%{$search}%")))
            ->orderBy('id')
            ->get();

        $agencies = $allAgencies ? Agency::orderBy('name')->get(['id', 'name']) : collect();

        // BP3 (BP0 §F.1): projek SPPICT v1 yang masih berjalan tanpa Pegawai Utama / Kedua berakaun v2.
        $legacyActive = $projects->getCollection()
            ->filter(fn (Project $project) => $project->isLegacy() && ! $project->isReadOnly() && $project->application_id !== null);
        $withV2Officer = $legacyActive->isEmpty() ? [] : ApplicationOfficer::query()
            ->whereIn('application_id', $legacyActive->pluck('application_id'))
            ->whereNull('ended_at')
            ->whereNotNull('user_id')
            ->pluck('application_id')
            ->all();
        $awaitingOfficer = $legacyActive->reject(fn (Project $project) => in_array($project->application_id, $withV2Officer, true))
            ->pluck('id')->all();

        // Kiraan tab status dan kad lampu: skop + agensi + carian (tanpa status / jadual).
        $scoped = fn () => app(ProjectQueryService::class)->scoped($user, $this->filters());
        $statusCounts = $scoped()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $statusTabs = ['' => ['label' => 'Semua', 'count' => (int) $statusCounts->sum()]];
        foreach ([ProjectStatus::NotStarted, ProjectStatus::InProgress, ProjectStatus::PendingClosure, ProjectStatus::Completed, ProjectStatus::Closed] as $case) {
            $statusTabs[$case->value] = [
                'label' => $case === ProjectStatus::PendingClosure ? 'Menunggu Penutupan' : $case->label(),
                'count' => (int) ($statusCounts[$case->value] ?? 0),
            ];
        }

        $indicators = ['GREEN' => 0, 'AMBER' => 0, 'RED' => 0];
        $scoped()
            ->whereIn('status', array_map(fn (ProjectStatus $status) => $status->value, DashboardStatisticsService::ACTIVE_STATUSES))
            ->whereNotNull('variance_percent')
            ->pluck('variance_percent')
            ->each(function ($variance) use (&$indicators): void {
                $indicators[ScheduleStatus::indicatorFor((float) $variance)]++;
            });

        return view('livewire.projects.project-list', compact('projects', 'awaiting', 'agencies', 'allAgencies', 'awaitingOfficer', 'statusTabs', 'indicators'));
    }
}
