<?php

namespace App\Livewire\Admin;

use App\Models\User;
use App\Support\AuditPresenter;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use Livewire\WithPagination;
use OwenIt\Auditing\Models\Audit;

/**
 * Log Audit (reka bentuk diluluskan 24/11/2026): carian, penapis modul/tempoh/peristiwa
 * dengan bilangan, rekod dikumpul ikut hari dan butiran nilai lama → baharu.
 */
class AuditLog extends Component
{
    use WithPagination;

    public const PERIODS = ['today' => 'Hari ini', '7' => '7 hari lepas', '30' => '30 hari lepas', 'all' => 'Semua'];

    public string $search = '';

    public string $event = '';

    public string $module = '';

    public string $period = '7';

    public ?int $open = null;

    /**
     * UM7: `boot()` dijalankan pada setiap permintaan (paparan awal & setiap `/livewire/update`),
     * jadi data audit tidak boleh dibaca semula tanpa peranan Superadmin yang aktif.
     */
    public function boot(): void
    {
        abort_unless(auth()->user()?->hasRole('superadmin') && auth()->user()->canUseSystem(), 403);
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'event', 'module', 'period'], true)) {
            $this->resetPage();
            $this->open = null;
        }
    }

    public function setEvent(string $event): void
    {
        $this->event = $event === '' || array_key_exists($event, AuditPresenter::EVENTS) ? $event : '';
        $this->resetPage();
        $this->open = null;
    }

    public function toggle(int $id): void
    {
        $this->open = $this->open === $id ? null : $id;
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'event', 'module', 'period', 'open');
        $this->resetPage();
    }

    /** Pertanyaan dengan semua penapis kecuali peristiwa (untuk bilangan setiap cip). */
    private function baseQuery(): Builder
    {
        $search = trim($this->search);
        $types = AuditPresenter::MODULES[$this->module][1] ?? null;

        return Audit::query()
            ->when($types, fn (Builder $query) => $query->whereIn('auditable_type', $types))
            ->when($this->period !== 'all', fn (Builder $query) => $query->where('created_at', '>=', match ($this->period) {
                'today' => today(),
                '30' => today()->subDays(29),
                default => today()->subDays(6),
            }))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
                $query->where(function (Builder $query) use ($like, $search): void {
                    $query->where('event', 'like', $like)
                        ->orWhere('auditable_type', 'like', $like)
                        ->orWhere('url', 'like', $like)
                        ->orWhere('old_values', 'like', $like)
                        ->orWhere('new_values', 'like', $like)
                        ->orWhere(fn (Builder $query) => $query->where('user_type', User::class)
                            ->whereIn('user_id', User::withTrashed()->where('name', 'like', $like)->select('id')));

                    if ($types = AuditPresenter::typesMatching($search)) {
                        $query->orWhereIn('auditable_type', $types);
                    }
                });
            });
    }

    public function render()
    {
        if (! array_key_exists($this->period, self::PERIODS)) {
            $this->period = '7';
        }

        $counts = $this->baseQuery()->selectRaw('event, count(*) as total')->groupBy('event')->pluck('total', 'event');

        $audits = $this->baseQuery()
            ->when($this->event !== '', fn (Builder $query) => $query->where('event', $this->event))
            ->with(['user.roles', 'auditable'])
            ->latest()
            ->latest('id')
            ->paginate(20);

        return view('livewire.admin.audit-log', [
            'audits' => $audits,
            'counts' => $counts,
            'countAll' => $counts->sum(),
            'modules' => collect(AuditPresenter::MODULES)->map(fn ($module) => $module[0]),
            'periods' => self::PERIODS,
        ])->layout('layouts.app');
    }
}
