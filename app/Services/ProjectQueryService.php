<?php

namespace App\Services;

use App\Enums\ProjectStatus;
use App\Enums\ScheduleStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * SP5: pertanyaan Senarai Projek yang dikongsi oleh skrin dan eksport (eksport A), supaya skop akses dan
 * penapis sentiasa sama.
 *
 * Skop: Urus Setia dan Pengurusan melihat semua agensi; pengguna lain hanya agensi sendiri (ProjectPolicy@view).
 */
class ProjectQueryService
{
    public function seesAllAgencies(User $user): bool
    {
        return $user->hasAnyRole(['pentadbir_urus_setia', 'pengurusan']);
    }

    /** Penapis lampu jadual (reka bentuk Pemantauan Projek diluluskan 14/12/2026). */
    public const SCHEDULES = ['GREEN', 'AMBER', 'RED'];

    /**
     * @param  array{search?: ?string, status?: ?string, agency?: int|string|null, schedule?: ?string}  $filters
     */
    public function list(User $user, array $filters = []): Builder
    {
        return $this->scoped($user, $filters)
            ->with(['application:id,uuid,reference_number,title,total_cost,estimated_cost', 'agency:id,code,name', 'progressTemplate:id,code,name'])
            ->withCount('phases')
            ->when(ProjectStatus::tryFrom((string) ($filters['status'] ?? '')), fn (Builder $q, ProjectStatus $status) => $q->where('status', $status->value))
            ->when($this->schedule($filters), fn (Builder $q, string $schedule) => $this->whereSchedule($q, $schedule))
            ->latest('id');
    }

    /**
     * Skop akses + penapis agensi dan carian sahaja (tanpa status / jadual), untuk kiraan tab dan kad ringkasan.
     *
     * @param  array{search?: ?string, agency?: int|string|null}  $filters
     */
    public function scoped(User $user, array $filters = []): Builder
    {
        $allAgencies = $this->seesAllAgencies($user);
        $agencyId = $allAgencies ? ((int) ($filters['agency'] ?? 0) ?: null) : null;
        $search = trim((string) ($filters['search'] ?? ''));

        return Project::query()
            ->when(! $allAgencies, fn (Builder $q) => $q->where('agency_id', $user->agency_id ?? 0))
            ->when($agencyId, fn (Builder $q) => $q->where('agency_id', $agencyId))
            ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('legacy_reference', 'like', "%{$search}%")
                ->orWhereHas('application', fn (Builder $a) => $a
                    ->where('reference_number', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%"))));
    }

    /**
     * Lampu jadual bagi projek aktif (Dalam Pelaksanaan / Menunggu Pengesahan Penutupan), sama seperti
     * papan pemuka: Hijau varians >= 0, Kuning −0.01 hingga −19.99, Merah <= −20.
     */
    private function whereSchedule(Builder $query, string $schedule): Builder
    {
        return $query
            ->whereIn('status', array_map(fn (ProjectStatus $status) => $status->value, DashboardStatisticsService::ACTIVE_STATUSES))
            ->whereNotNull('variance_percent')
            ->when($schedule === 'GREEN', fn (Builder $q) => $q->where('variance_percent', '>=', 0))
            ->when($schedule === 'AMBER', fn (Builder $q) => $q->where('variance_percent', '<', 0)->where('variance_percent', '>', ScheduleStatus::RED_THRESHOLD))
            ->when($schedule === 'RED', fn (Builder $q) => $q->where('variance_percent', '<=', ScheduleStatus::RED_THRESHOLD));
    }

    private function schedule(array $filters): ?string
    {
        $schedule = $filters['schedule'] ?? null;

        return is_string($schedule) && in_array($schedule, self::SCHEDULES, true) ? $schedule : null;
    }
}
