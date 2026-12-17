<?php

namespace App\Livewire\MasterData;

use App\Models\ProcurementType;

class ProcurementTypeManagement extends MasterDataManagement
{
    protected function modelClass(): string
    {
        return ProcurementType::class;
    }

    protected function label(): string
    {
        return 'Jenis Perolehan';
    }

    protected function description(): string
    {
        return 'Pilihan jenis perolehan dalam borang Permohonan Projek (Fasa 2), dipaparkan kepada pemohon mengikut susunan di bawah.';
    }
}
