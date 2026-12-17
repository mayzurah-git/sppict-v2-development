<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Agency;
use App\Models\AgencyCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

/**
 * Pengurusan Agensi (Urus Setia). Reka bentuk diluluskan 14/12/2026: tab status, penapis kategori, bilangan
 * pengguna/permohonan, nyahaktif agensi, dan padam hanya bagi agensi yang tidak dirujuk oleh mana-mana rekod.
 */
class AgencyManagement extends Component
{
    use WithPagination;

    public string $search = '';
    public string $statusFilter = '';
    public string $categoryFilter = '';
    public bool $showModal = false;
    public ?int $agencyId = null;
    public ?string $deletingUuid = null;

    // Form Properties
    public string $name = '';
    public string $code = '';
    public string $category = '';
    public bool $is_active = true;

    public function mount(): void
    {
        $this->ensureUrusSetia();
    }

    protected function rules()
    {
        return [
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:agencies,code,' . $this->agencyId,
            'category' => ['required', 'string', Rule::in(array_keys($this->categoryOptions()))],
            'is_active' => ['boolean'],
        ];
    }

    protected function validationAttributes(): array
    {
        return ['category' => 'Kategori Agensi'];
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function setStatusFilter(string $status): void
    {
        $this->statusFilter = in_array($status, ['active', 'inactive'], true) ? $status : '';
        $this->resetPage();
    }

    /**
     * Pilihan kategori (tetapan Superadmin): kategori aktif ikut susunan. Semasa kemas kini, kategori semasa agensi
     * dikekalkan dalam senarai walaupun telah dinyahaktifkan (peraturan c: agensi sedia ada kekal dalam kategorinya).
     *
     * @return array<string, string> kod => nama
     */
    public function categoryOptions(): array
    {
        $current = $this->agencyId ? Agency::withTrashed()->whereKey($this->agencyId)->value('category') : null;

        return AgencyCategory::query()
            ->where(fn ($query) => $query->where('is_active', true)->when($current, fn ($q) => $q->orWhere('code', $current)))
            ->ordered()
            ->get()
            ->mapWithKeys(fn (AgencyCategory $category) => [
                $category->code => $category->name . ($category->is_active ? '' : ' (Tidak Aktif)'),
            ])
            ->all();
    }

    public function openModal(?int $id = null)
    {
        $this->ensureUrusSetia();
        $this->resetErrorBag();
        $this->agencyId = $id;

        if ($id) {
            $agency = Agency::findOrFail($id);
            $this->name = $agency->name;
            $this->code = $agency->code;
            $this->is_active = (bool) $agency->is_active;
            // Rekod lama (contoh "Agensi Negeri") tiada dalam tetapan kategori, jadi pengguna perlu memilih semula.
            $this->category = array_key_exists((string) $agency->category, $this->categoryOptions())
                ? $agency->category
                : '';
        } else {
            $this->reset(['name', 'code', 'is_active']);
            $this->category = (string) array_key_first($this->categoryOptions());
        }

        $this->showModal = true;
    }

    public function closeModal()
    {
        $this->showModal = false;
        $this->reset(['name', 'code', 'category', 'is_active', 'agencyId']);
    }

    public function saveAgency()
    {
        $this->ensureUrusSetia();
        $this->validate();

        Agency::updateOrCreate(
            ['id' => $this->agencyId],
            [
                'name' => $this->name,
                'code' => strtoupper($this->code),
                'category' => $this->category,
                'is_active' => $this->is_active,
            ]
        );

        session()->flash('message', $this->agencyId ? 'Agensi berjaya dikemaskini!' : 'Agensi baharu berjaya didaftarkan!');
        $this->closeModal();
    }

    public function setStatus(string $uuid, bool $active): void
    {
        $this->ensureUrusSetia();
        $agency = Agency::where('uuid', $uuid)->firstOrFail();
        $agency->update(['is_active' => $active]);

        session()->flash('message', 'Agensi ' . $agency->code . ($active ? ' berjaya diaktifkan.' : ' berjaya dinyahaktifkan.'));
    }

    public function confirmDelete(string $uuid): void
    {
        $this->ensureUrusSetia();
        $agency = Agency::where('uuid', $uuid)->firstOrFail();
        $this->deletingUuid = $this->isReferenced($agency) ? null : $agency->uuid;
    }

    public function cancelDelete(): void
    {
        $this->deletingUuid = null;
    }

    public function deleteAgency(string $uuid): void
    {
        $this->ensureUrusSetia();
        $agency = Agency::where('uuid', $uuid)->firstOrFail();
        $this->deletingUuid = null;

        // Agensi yang masih dirujuk (termasuk rekod dipadam) dinyahaktif sahaja supaya sejarah kekal lengkap.
        if ($this->isReferenced($agency)) {
            session()->flash('error', 'Agensi ' . $agency->code . ' masih dirujuk oleh pengguna atau permohonan; nyahaktif sahaja.');

            return;
        }

        $agency->delete();

        session()->flash('message', 'Agensi berjaya dipadamkan.');
    }

    public function render()
    {
        $base = fn (): Builder => Agency::query()
            ->when(trim($this->search) !== '', fn (Builder $query) => $query->where(fn (Builder $q) => $q
                ->where('name', 'like', '%' . trim($this->search) . '%')
                ->orWhere('code', 'like', '%' . trim($this->search) . '%')))
            ->when($this->categoryFilter !== '', fn (Builder $query) => $query->where('category', $this->categoryFilter));

        $statusCounts = $base()->toBase()->selectRaw('is_active, count(*) as total')->groupBy('is_active')->pluck('total', 'is_active');
        $counts = [
            'active' => (int) ($statusCounts[1] ?? 0),
            'inactive' => (int) ($statusCounts[0] ?? 0),
        ];
        $counts[''] = $counts['active'] + $counts['inactive'];

        $agencies = $base()
            ->with('agencyCategory')
            ->withCount($this->referenceCounts())
            ->when($this->statusFilter !== '', fn (Builder $query) => $query->where('is_active', $this->statusFilter === 'active'))
            ->latest()
            ->paginate(10);

        $editing = $this->showModal && $this->agencyId
            ? Agency::withCount($this->referenceCounts())->find($this->agencyId)
            : null;

        return view('livewire.admin.agency-management', [
            'agencies' => $agencies,
            'counts' => $counts,
            'categoryOptions' => $this->showModal ? $this->categoryOptions() : [],
            'categoryFilterOptions' => AgencyCategory::query()->ordered()->get(['code', 'name', 'is_active']),
            // Amaran hanya apabila agensi aktif sedang dinyahaktifkan dalam borang.
            'deactivating' => $editing && $editing->is_active && ! $this->is_active ? $editing : null,
            'deleting' => $this->deletingUuid ? Agency::where('uuid', $this->deletingUuid)->first() : null,
        ])->layout('layouts.app');
    }

    /**
     * Bilangan semasa untuk paparan, dan bilangan termasuk rekod dipadam untuk menentukan sama ada agensi boleh dipadam.
     */
    private function referenceCounts(): array
    {
        return [
            'users',
            'applications',
            'users as all_users_count' => fn (Builder $query) => $query->withTrashed(),
            'applications as all_applications_count' => fn (Builder $query) => $query->withTrashed(),
            'projects as all_projects_count' => fn (Builder $query) => $query->withTrashed(),
        ];
    }

    private function isReferenced(Agency $agency): bool
    {
        return $agency->users()->withTrashed()->exists()
            || $agency->applications()->withTrashed()->exists()
            || $agency->projects()->withTrashed()->exists();
    }

    protected function ensureUrusSetia(): void
    {
        abort_unless(auth()->user()?->hasRole('pentadbir_urus_setia') && auth()->user()->canUseSystem(), 403);
    }
}
