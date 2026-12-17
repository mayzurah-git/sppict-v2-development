<?php

namespace App\Livewire\Admin;

use App\Models\ServiceScheme;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class ServiceSchemeManagement extends Component
{
    use WithPagination;

    public string $search = '';
    public bool $showModal = false;
    public ?string $serviceSchemeUuid = null;
    public string $code = '';
    public string $name = '';
    public string $description = '';
    public bool $is_active = true;

    // Reka bentuk 24/11/2026: tab status dan dialog padam dalam sistem.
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
        $this->deletingUuid = ServiceScheme::where('uuid', $uuid)->value('uuid');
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
        $this->serviceSchemeUuid = $uuid;

        if ($uuid) {
            $scheme = ServiceScheme::where('uuid', $uuid)->firstOrFail();
            $this->code = $scheme->code;
            $this->name = $scheme->name;
            $this->description = $scheme->description ?? '';
            $this->is_active = $scheme->is_active;
        } else {
            $this->reset(['code', 'name', 'description', 'serviceSchemeUuid']);
            $this->is_active = true;
        }

        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->reset(['code', 'name', 'description', 'is_active', 'serviceSchemeUuid']);
    }

    public function save(): void
    {
        $this->ensureSuperadmin();

        $this->code = strtoupper(trim($this->code));
        $this->name = trim($this->name);

        $this->validate([
            'code' => [
                'required',
                'string',
                'max:255',
                Rule::unique('service_schemes', 'code')->ignore($this->serviceSchemeUuid, 'uuid'),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        $scheme = $this->serviceSchemeUuid
            ? ServiceScheme::where('uuid', $this->serviceSchemeUuid)->firstOrFail()
            : new ServiceScheme();

        $scheme->fill([
            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description !== '' ? $this->description : null,
            'is_active' => $this->is_active,
        ]);
        $scheme->save();

        session()->flash('message', $this->serviceSchemeUuid
            ? 'Skim Perkhidmatan berjaya dikemaskini!'
            : 'Skim Perkhidmatan berjaya didaftarkan!');

        $this->closeModal();
    }

    public function setStatus(string $uuid, bool $active): void
    {
        $this->ensureSuperadmin();

        $scheme = ServiceScheme::where('uuid', $uuid)->firstOrFail();
        $scheme->update(['is_active' => $active]);

        session()->flash('message', $active
            ? 'Skim Perkhidmatan berjaya diaktifkan.'
            : 'Skim Perkhidmatan berjaya dinyahaktifkan.');
    }

    public function delete(string $uuid): void
    {
        $this->ensureSuperadmin();
        $this->deletingUuid = null;

        $scheme = ServiceScheme::where('uuid', $uuid)->firstOrFail();

        if ($scheme->positions()->withTrashed()->exists()) {
            session()->flash('error', 'Skim Perkhidmatan tidak boleh dipadam kerana masih mempunyai rekod Jawatan berkaitan.');

            return;
        }

        $scheme->delete();
        session()->flash('message', 'Skim Perkhidmatan berjaya dipadamkan secara soft delete.');
    }

    protected function ensureSuperadmin(): void
    {
        abort_unless(auth()->user()?->hasRole('superadmin') && auth()->user()->canUseSystem(), 403);
    }

    public function render()
    {
        $base = fn () => ServiceScheme::query()
            ->when($this->search, function ($query): void {
                $query->where(function ($query): void {
                    $query->where('code', 'like', '%' . $this->search . '%')
                        ->orWhere('name', 'like', '%' . $this->search . '%');
                });
            });

        $statusCounts = $base()->toBase()->selectRaw('is_active, count(*) as total')->groupBy('is_active')->pluck('total', 'is_active');

        $schemes = $base()
            ->with(['positions' => fn ($query) => $query->select('id', 'service_scheme_id', 'title')->orderBy('title')])
            ->withCount([
                'positions',
                'positions as active_positions_count' => fn ($query) => $query->where('is_active', true),
                // Padam disekat jika ada Jawatan, termasuk yang telah dipadam (selaras dengan delete()).
                'positions as all_positions_count' => fn ($query) => $query->withTrashed(),
            ])
            ->when($this->statusFilter !== '', fn ($query) => $query->where('is_active', $this->statusFilter === 'active'))
            ->orderBy('code')
            ->paginate(10);

        $editing = $this->showModal && $this->serviceSchemeUuid
            ? ServiceScheme::where('uuid', $this->serviceSchemeUuid)->withCount(['positions as active_positions_count' => fn ($query) => $query->where('is_active', true)])->first()
            : null;

        return view('livewire.admin.service-scheme-management', [
            'schemes' => $schemes,
            'counts' => [
                '' => $statusCounts->sum(),
                'active' => (int) ($statusCounts[1] ?? 0),
                'inactive' => (int) ($statusCounts[0] ?? 0),
            ],
            // Amaran dalam modal: skim aktif dengan Jawatan aktif hendak dinyahaktifkan.
            'affectedPositions' => $editing && $editing->is_active && ! $this->is_active ? $editing->active_positions_count : 0,
            'deleting' => $this->deletingUuid ? ServiceScheme::where('uuid', $this->deletingUuid)->first() : null,
        ]);
    }
}
