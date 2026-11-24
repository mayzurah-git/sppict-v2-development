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

    public function updatingSearch(): void
    {
        $this->resetPage();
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
        $categories = AgencyCategory::query()
            ->when($this->search, function ($query): void {
                $query->where(function ($query): void {
                    $query->where('code', 'like', '%' . $this->search . '%')
                        ->orWhere('name', 'like', '%' . $this->search . '%');
                });
            })
            ->ordered()
            ->paginate(15);

        // Bilangan agensi (tidak termasuk agensi dipadam) bagi setiap kod pada halaman semasa.
        $agencyCounts = Agency::query()
            ->whereIn('category', $categories->pluck('code'))
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        return view('livewire.admin.agency-category-management', [
            'categories' => $categories,
            'agencyCounts' => $agencyCounts,
        ]);
    }
}
