<?php

namespace App\Livewire\Admin;

use App\Models\Agency;
use App\Models\AgencyCategory;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Tetapan Kategori Agensi (Superadmin sahaja).
 * Peraturan (diluluskan 24/11/2026):
 *  a. kod dikunci selepas digunakan oleh mana-mana agensi; nama boleh diubah;
 *  b. padam dihalang jika masih digunakan, nyahaktif sahaja;
 *  c. kategori tidak aktif tidak boleh dipilih untuk agensi baharu, agensi sedia ada kekal;
 *  d. Superadmin sahaja; Urus Setia hanya memilih kategori dalam Pengurusan Agensi.
 */
#[Layout('layouts.app')]
class AgencyCategoryManagement extends Component
{
    use WithPagination;

    public string $search = '';
    public bool $showModal = false;
    public ?string $categoryUuid = null;
    public string $code = '';
    public string $name = '';
    public int|string $sort_order = 0;
    public bool $is_active = true;

    /** Kod dikunci kerana kategori sedang digunakan oleh agensi. */
    public bool $codeLocked = false;

    // Reka bentuk 30/11/2026: tab status dan dialog padam dalam sistem.
    public string $statusFilter = '';
    public ?string $deletingUuid = null;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function setStatusFilter(string $status): void
    {
        $this->statusFilter = in_array($status, ['active', 'inactive'], true) ? $status : '';
        $this->resetPage();
    }

    public function confirmDelete(string $uuid): void
    {
        $this->ensureSuperadmin();
        $this->deletingUuid = AgencyCategory::where('uuid', $uuid)->value('uuid');
    }

    public function cancelDelete(): void
    {
        $this->deletingUuid = null;
    }

    public function mount(): void
    {
        $this->ensureSuperadmin();
    }

    public function openModal(?string $uuid = null): void
    {
        $this->ensureSuperadmin();
        $this->resetErrorBag();
        $this->categoryUuid = $uuid;

        if ($uuid) {
            $category = AgencyCategory::where('uuid', $uuid)->firstOrFail();
            $this->code = $category->code;
            $this->name = $category->name;
            $this->sort_order = $category->sort_order;
            $this->is_active = $category->is_active;
            $this->codeLocked = $category->isInUse();
        } else {
            $this->reset(['code', 'name', 'categoryUuid', 'codeLocked']);
            $this->sort_order = ((int) AgencyCategory::withTrashed()->max('sort_order')) + 10;
            $this->is_active = true;
        }

        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->reset(['code', 'name', 'sort_order', 'is_active', 'categoryUuid', 'codeLocked']);
    }

    public function save(): void
    {
        $this->ensureSuperadmin();
        $this->resetErrorBag();

        $category = $this->categoryUuid
            ? AgencyCategory::where('uuid', $this->categoryUuid)->firstOrFail()
            : new AgencyCategory();

        // (a) Kod tidak boleh diubah jika kategori sedang digunakan (semakan semula di pelayan).
        if ($category->exists && $category->isInUse()) {
            $this->code = $category->code;
        }

        $this->code = strtoupper(preg_replace('/\s+/', '_', trim($this->code)));
        $this->name = trim($this->name);

        $this->validate([
            'code' => [
                'required',
                'string',
                'max:50',
                'regex:/^[A-Z0-9_]+$/',
                // Termasuk rekod soft-deleted kerana agensi lama mungkin masih merujuk kod tersebut.
                Rule::unique('agency_categories', 'code')->ignore($this->categoryUuid, 'uuid'),
            ],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('agency_categories', 'name')->ignore($this->categoryUuid, 'uuid')->whereNull('deleted_at'),
            ],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['boolean'],
        ], [
            'code.regex' => 'Kod hanya boleh mengandungi huruf besar, nombor dan garis bawah (_).',
            'code.unique' => 'Kod kategori ini telah digunakan.',
            'name.unique' => 'Nama kategori ini telah wujud.',
        ], [
            'code' => 'Kod Kategori',
            'name' => 'Nama Kategori',
            'sort_order' => 'Susunan',
        ]);

        $category->fill([
            'code' => $this->code,
            'name' => $this->name,
            'sort_order' => (int) $this->sort_order,
            'is_active' => $this->is_active,
        ]);
        $category->save();

        session()->flash('message', $this->categoryUuid
            ? 'Kategori Agensi berjaya dikemaskini!'
            : 'Kategori Agensi berjaya didaftarkan!');

        $this->closeModal();
    }

    public function setStatus(string $uuid, bool $active): void
    {
        $this->ensureSuperadmin();

        $category = AgencyCategory::where('uuid', $uuid)->firstOrFail();
        $category->update(['is_active' => $active]);

        session()->flash('message', $active
            ? 'Kategori Agensi berjaya diaktifkan.'
            : 'Kategori Agensi berjaya dinyahaktifkan. Agensi sedia ada kekal dalam kategori ini.');
    }

    public function delete(string $uuid): void
    {
        $this->ensureSuperadmin();
        $this->deletingUuid = null;

        $category = AgencyCategory::where('uuid', $uuid)->firstOrFail();

        // (b) Padam dihalang jika masih digunakan.
        if ($category->isInUse()) {
            session()->flash('error', 'Kategori Agensi tidak boleh dipadam kerana masih digunakan oleh agensi. Sila nyahaktifkan sahaja.');

            return;
        }

        $category->delete();
        session()->flash('message', 'Kategori Agensi berjaya dipadamkan.');
    }

    protected function ensureSuperadmin(): void
    {
        abort_unless(auth()->user()?->hasRole('superadmin') && auth()->user()->canUseSystem(), 403);
    }

    public function render()
    {
        $base = fn () => AgencyCategory::query()
            ->when($this->search, function ($query): void {
                $query->where(function ($query): void {
                    $query->where('code', 'like', '%' . $this->search . '%')
                        ->orWhere('name', 'like', '%' . $this->search . '%');
                });
            });

        $statusCounts = $base()->toBase()->selectRaw('is_active, count(*) as total')->groupBy('is_active')->pluck('total', 'is_active');

        $categories = $base()
            ->when($this->statusFilter !== '', fn ($query) => $query->where('is_active', $this->statusFilter === 'active'))
            ->ordered()
            ->paginate(15);

        $codes = $categories->pluck('code');

        // Agensi (tidak termasuk dipadam) bagi setiap kod pada halaman semasa: bilangan dan contoh kod.
        $agencyCodes = Agency::query()
            ->whereIn('category', $codes)
            ->orderBy('code')
            ->get(['category', 'code'])
            ->groupBy('category')
            ->map(fn ($agencies) => $agencies->pluck('code'));

        // (a)/(b) Kod dikunci dan padam dihalang jika digunakan, termasuk agensi soft-deleted (selaras isInUse()).
        $inUse = Agency::withTrashed()->whereIn('category', $codes)->distinct()->pluck('category')->flip();

        $editing = $this->showModal && $this->categoryUuid
            ? AgencyCategory::where('uuid', $this->categoryUuid)->first()
            : null;

        return view('livewire.admin.agency-category-management', [
            'categories' => $categories,
            'agencyCodes' => $agencyCodes,
            'inUse' => $inUse,
            'counts' => [
                '' => $statusCounts->sum(),
                'active' => (int) ($statusCounts[1] ?? 0),
                'inactive' => (int) ($statusCounts[0] ?? 0),
            ],
            // Amaran dalam modal: kategori aktif hendak dinyahaktifkan (null = tiada amaran).
            'affectedAgencies' => $editing && $editing->is_active && ! $this->is_active
                ? $editing->agencies()->count()
                : null,
            'editingAgencyCount' => $editing && $this->codeLocked ? Agency::withTrashed()->where('category', $editing->code)->count() : 0,
            'deleting' => $this->deletingUuid ? AgencyCategory::where('uuid', $this->deletingUuid)->first() : null,
        ]);
    }
}
