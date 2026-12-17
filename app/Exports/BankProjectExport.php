<?php

namespace App\Exports;

use App\Models\Application;
use App\Services\BankProjectQueryService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * BP3: eksport Bank Projek (rekod SPPICT v1) ke Excel mengikut penapis dan skop skrin (BP0 §H.1).
 * Tiada data peribadi pegawai dieksport.
 */
class BankProjectExport implements FromArray, WithHeadings, ShouldAutoSize, WithTitle
{
    /** @param  Collection<int, Application>  $applications */
    public function __construct(private Collection $applications)
    {
    }

    public function headings(): array
    {
        return [
            'No. Rujukan', 'Nama Projek', 'Kod Agensi', 'Jabatan/Agensi', 'Tahun', 'Mesyuarat', 'Tarikh Mesyuarat',
            'Jenis Perolehan', 'Kos (RM)', 'Sumber Peruntukan', 'Keputusan', 'Status Projek', 'Kemajuan Sebenar (%)',
        ];
    }

    public function array(): array
    {
        return $this->applications->map(fn (Application $application) => [
            $application->reference_number,
            $application->title,
            $application->agency?->code ?? '',
            $application->agency?->name ?? '',
            $application->legacy_year ?? '',
            $application->legacy_meeting ?? '',
            $application->legacy_meeting_date?->format('d/m/Y') ?? '',
            $application->procurementType?->name ?? 'Tidak dinyatakan',
            (float) $application->total_cost,
            $application->legacy_funding_source ?? '',
            BankProjectQueryService::DECISIONS[BankProjectQueryService::decisionCode($application)],
            BankProjectQueryService::projectLabel($application),
            $application->project ? (float) $application->project->actual_progress_percent : '',
        ])->all();
    }

    public function title(): string
    {
        return 'Bank Projek';
    }
}
