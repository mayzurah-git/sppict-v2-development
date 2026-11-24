<?php

namespace App\Services;

use App\Enums\ApplicationDecision;
use App\Enums\ProjectStatus;
use App\Models\Application;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * BP3: pertanyaan Bank Projek (rekod SPPICT v1) yang dikongsi oleh skrin dan eksport Excel (BP0 §H.1).
 *
 * Skop (BP0 §H.3, I.9): Urus Setia dan Pengurusan melihat semua agensi; pengguna biasa agensi sendiri.
 * Superadmin ditolak oleh ProjectPolicy@viewAny sebelum pertanyaan ini dipanggil.
 */
class BankProjectQueryService
{
    /** Penapis keputusan (selaras dengan DashboardStatisticsService::OUTCOMES). */
    public const DECISIONS = [
        'approved' => 'Lulus',
        'not_approved' => 'Tidak Lulus',
        'review' => 'Kaji Semula',
        'cancelled' => 'Dibatalkan (v1)',
        'no_decision' => 'Tiada Keputusan',
    ];

    /** Penapis status projek tambahan (selain ProjectStatus). */
    public const NOT_MONITORED = 'NOT_MONITORED';   // Lulus, belum dimulakan pemantauan (BP-17)

    public const NO_PROJECT = 'NO_PROJECT';         // permohonan sahaja (tidak lulus / batal tanpa kemajuan / tiada keputusan)

    public const FILTERS = ['search', 'year', 'agency', 'procurement', 'decision', 'project', 'cost_min', 'cost_max'];

    public function seesAllAgencies(User $user): bool
    {
        return $user->hasAnyRole(['pentadbir_urus_setia', 'pengurusan']);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function list(User $user, array $filters = []): Builder
    {
        $allAgencies = $this->seesAllAgencies($user);
        $search = trim((string) ($filters['search'] ?? ''));
        $year = (int) ($filters['year'] ?? 0);
        $agencyId = $allAgencies ? (int) ($filters['agency'] ?? 0) : 0;
        $procurement = (string) ($filters['procurement'] ?? '');
        $costMin = $this->amount($filters['cost_min'] ?? null);
        $costMax = $this->amount($filters['cost_max'] ?? null);

        $query = Application::legacy()
            ->with([
                'agency:id,code,name',
                'procurementType:id,name',
                'latestJtictDecision',
                'project:id,uuid,application_id,status,actual_progress_percent,planned_progress_percent,variance_percent',
            ])
            ->when(! $allAgencies, fn (Builder $q) => $q->where('agency_id', $user->agency_id ?? 0))
            ->when($agencyId > 0, fn (Builder $q) => $q->where('agency_id', $agencyId))
            ->when($year > 0, fn (Builder $q) => $q->where('legacy_year', $year))
            ->when($procurement === 'none', fn (Builder $q) => $q->whereNull('procurement_type_id'))
            ->when(ctype_digit($procurement) && $procurement !== '', fn (Builder $q) => $q->where('procurement_type_id', (int) $procurement))
            ->when($costMin !== null, fn (Builder $q) => $q->where('total_cost', '>=', $costMin))
            ->when($costMax !== null, fn (Builder $q) => $q->where('total_cost', '<=', $costMax))
            ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('reference_number', 'like', "%{$search}%")
                ->orWhere('title', 'like', "%{$search}%")
                ->orWhereHas('project', fn (Builder $p) => $p->where('legacy_reference', 'like', "%{$search}%"))));

        $this->applyDecision($query, (string) ($filters['decision'] ?? ''));
        $this->applyProject($query, (string) ($filters['project'] ?? ''));

        return $query->orderByDesc('legacy_year')->orderByDesc('legacy_id');
    }

    /** Tahun yang wujud dalam Bank Projek (untuk penapis). */
    public function years(User $user): array
    {
        return Application::legacy()
            ->when(! $this->seesAllAgencies($user), fn (Builder $q) => $q->where('agency_id', $user->agency_id ?? 0))
            ->whereNotNull('legacy_year')
            ->distinct()
            ->orderByDesc('legacy_year')
            ->pluck('legacy_year')
            ->map(fn ($year) => (int) $year)
            ->all();
    }

    /** Kod keputusan bagi satu rekod (untuk paparan dan eksport). */
    public static function decisionCode(Application $application): string
    {
        if ($application->legacy_outcome === Application::LEGACY_OUTCOME_CANCELLED) {
            return 'cancelled';
        }

        return match ($application->latestJtictDecision?->decision) {
            ApplicationDecision::Approved => 'approved',
            ApplicationDecision::NotApproved => 'not_approved',
            ApplicationDecision::Review => 'review',
            default => 'no_decision',
        };
    }

    /** Label status projek bagi satu rekod (termasuk "Belum Dimulakan Pemantauan" dan "Tiada Projek"). */
    public static function projectLabel(Application $application): string
    {
        if ($application->project) {
            return $application->project->status->label();
        }

        return self::decisionCode($application) === 'approved' ? 'Belum Dimulakan Pemantauan' : 'Tiada Projek';
    }

    private function applyDecision(Builder $query, string $decision): void
    {
        match ($decision) {
            'cancelled' => $query->where('legacy_outcome', Application::LEGACY_OUTCOME_CANCELLED),
            'no_decision' => $query->where(fn (Builder $q) => $q
                ->where('legacy_outcome', Application::LEGACY_OUTCOME_NO_DECISION)
                ->orWhere(fn (Builder $q) => $q->whereNull('legacy_outcome')->whereDoesntHave('latestJtictDecision'))),
            'approved' => $this->whereDecision($query, ApplicationDecision::Approved),
            'not_approved' => $this->whereDecision($query, ApplicationDecision::NotApproved),
            'review' => $this->whereDecision($query, ApplicationDecision::Review),
            default => null,
        };
    }

    private function whereDecision(Builder $query, ApplicationDecision $decision): void
    {
        $query->where(fn (Builder $q) => $q
            ->where(fn (Builder $q) => $q->whereNull('legacy_outcome')->orWhere('legacy_outcome', '!=', Application::LEGACY_OUTCOME_CANCELLED))
            ->whereHas('latestJtictDecision', fn (Builder $d) => $d->where('decision', $decision->value)));
    }

    private function applyProject(Builder $query, string $project): void
    {
        if ($project === self::NOT_MONITORED) {
            $this->whereDecision($query, ApplicationDecision::Approved);
            $query->whereDoesntHave('project');

            return;
        }

        if ($project === self::NO_PROJECT) {
            $query->whereDoesntHave('project')
                ->where(fn (Builder $q) => $q
                    ->where('legacy_outcome', Application::LEGACY_OUTCOME_CANCELLED)
                    ->orWhereDoesntHave('latestJtictDecision', fn (Builder $d) => $d->where('decision', ApplicationDecision::Approved->value)));

            return;
        }

        if ($status = ProjectStatus::tryFrom($project)) {
            $query->whereHas('project', fn (Builder $p) => $p->where('status', $status->value));
        }
    }

    private function amount(mixed $value): ?float
    {
        $value = str_replace([',', 'RM', ' '], '', (string) $value);

        return is_numeric($value) && (float) $value >= 0 ? (float) $value : null;
    }
}
