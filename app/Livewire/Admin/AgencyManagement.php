<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Agency;
use App\Models\AgencyCategory;
use Illuminate\Validation\Rule;

class AgencyManagement extends Component
{
    use WithPagination;

    public string $search = '';
    public bool $showModal = false;
    public ?int $agencyId = null;

    // Form Properties
    public string $name = '';
    public string $code = '';
    public string $category = '';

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
        ];
    }

    protected function validationAttributes(): array
    {
        return ['category' => 'Kategori Agensi'];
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
            // Rekod lama (contoh "Agensi Negeri") tiada dalam tetapan kategori, jadi pengguna perlu memilih semula.
            $this->category = array_key_exists((string) $agency->category, $this->categoryOptions())
                ? $agency->category
                : '';
        } else {
            $this->reset(['name', 'code']);
            $this->category = (string) array_key_first($this->categoryOptions());
        }

        $this->showModal = true;
    }

    public function closeModal()
    {
        $this->showModal = false;
        $this->reset(['name', 'code', 'category', 'agencyId']);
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
            ]
        );

        session()->flash('message', $this->agencyId ? 'Agensi berjaya dikemaskini!' : 'Agensi baharu berjaya didaftarkan!');
        $this->closeModal();
    }

    public function deleteAgency(string $uuid): void
    {
        $this->ensureUrusSetia();
        $agency = Agency::where('uuid', $uuid)->firstOrFail();
        $agency->delete();

        session()->flash('message', 'Agensi berjaya dihapuskan.');
    }

    public function render()
    {
        $agencies = Agency::with('agencyCategory')
            ->where(fn ($query) => $query->where('name', 'like', '%' . $this->search . '%')
                ->orWhere('code', 'like', '%' . $this->search . '%'))
            ->latest()
            ->paginate(10);

        return view('livewire.admin.agency-management', [
            'agencies' => $agencies,
            'categoryOptions' => $this->showModal ? $this->categoryOptions() : [],
        ])->layout('layouts.app');
    }

    protected function ensureUrusSetia(): void
    {
        abort_unless(auth()->user()?->hasRole('pentadbir_urus_setia') && auth()->user()->canUseSystem(), 403);
    }
}
