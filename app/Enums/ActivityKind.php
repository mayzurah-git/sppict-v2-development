<?php

namespace App\Enums;

/**
 * KP1: jenis aktiviti templat yang mempunyai peraturan khas.
 *
 * - Pra-SST (TENDER_DOC, PROCUREMENT, SST): dikecualikan daripada had Tempoh Projek (K2).
 * - SST: Tanda Siap merekod maklumat kontrak dan menetapkan Tempoh Projek (K4, K5).
 * - Medan tambahan pilihan (K11): Proses Perolehan (Tarikh Mula / Tutup Iklan), Dokumen Kontrak (Tarikh Duti Setem),
 *   Latihan (Tempat Latihan).
 */
enum ActivityKind: string
{
    case TenderDocument = 'TENDER_DOC';
    case Procurement = 'PROCUREMENT';
    case Sst = 'SST';
    case ContractDocument = 'CONTRACT_DOC';
    case Training = 'TRAINING';

    public function isPreSst(): bool
    {
        return in_array($this, [self::TenderDocument, self::Procurement, self::Sst], true);
    }

    /**
     * KP2 (K19): Penyediaan Dokumen Tender / Sebut Harga dan Proses Perolehan tidak memerlukan dokumen sokongan;
     * memadai tarikh dilaksanakan. Dokumen masih boleh dimuat naik secara pilihan.
     */
    public function isDocumentExempt(): bool
    {
        return in_array($this, [self::TenderDocument, self::Procurement], true);
    }

    /**
     * Medan tambahan pilihan: kunci => [label, jenis input].
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public function detailFields(): array
    {
        return match ($this) {
            self::Procurement => ['advert_start_date' => ['Tarikh Mula Iklan', 'date'], 'advert_end_date' => ['Tarikh Tutup Iklan', 'date']],
            self::ContractDocument => ['stamp_duty_date' => ['Tarikh Duti Setem', 'date']],
            self::Training => ['training_venue' => ['Tempat Latihan', 'text']],
            default => [],
        };
    }

    /** Jenis aktiviti daripada nama aktiviti templat (templat A–D). */
    public static function fromName(?string $name): ?self
    {
        $name = (string) $name;

        return match (true) {
            str_starts_with($name, 'Penyediaan Dokumen') => self::TenderDocument,
            str_starts_with($name, 'Proses Perolehan') => self::Procurement,
            str_starts_with($name, 'Surat Setuju Terima') => self::Sst,
            str_starts_with($name, 'Dokumen Kontrak') => self::ContractDocument,
            str_starts_with($name, 'Latihan') => self::Training,
            default => null,
        };
    }
}
