<?php

namespace App\Console\Commands;

use App\Services\LegacyImport\SppictV1Importer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * BP2 (Bank Projek): import data SPPICT v1 ke v2. Jalankan --dry-run dahulu dan semak laporan.
 *
 *   php artisan sppict:import-v1 --dry-run
 *   php artisan sppict:import-v1            (meminta pengesahan sandaran)
 *   php artisan sppict:import-v1 --force    (tanpa soalan; selepas sandaran disahkan)
 *
 * Sumber: sambungan `sppict_v1` (lalai pangkalan data sppict_v1_staging). Jadual padanan: database/data/sppict-v1.
 * Laporan disimpan dalam storage/app/private/import-v1/.
 */
class ImportSppictV1 extends Command
{
    protected $signature = 'sppict:import-v1
        {--dry-run : Semak dan simulasi import tanpa menyimpan data}
        {--mappings= : Folder jadual padanan (lalai database/data/sppict-v1)}
        {--connection=sppict_v1 : Sambungan pangkalan data SPPICT v1}
        {--force : Langkau soalan pengesahan (gunakan hanya selepas sandaran dibuat)}';

    protected $description = 'Import permohonan dan kemajuan projek SPPICT v1 ke Bank Projek v2';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $importer = new SppictV1Importer($this->option('mappings') ?: database_path('data/sppict-v1'), $this->option('connection'));

        if (! $dryRun && ! $this->option('force') && ! $this->confirm('Import SEBENAR akan menulis data SPPICT v1 ke pangkalan data v2. Sandaran telah dibuat?', false)) {
            $this->warn('Dibatalkan.');

            return self::FAILURE;
        }

        try {
            $report = $importer->run($dryRun);
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $text = $report->toText();
        $file = 'import-v1/laporan-' . now()->format('Ymd-His') . ($dryRun ? '-dry-run' : '') . '.txt';
        Storage::disk('local')->put($file, $text);

        $this->line($text);
        $this->info('Laporan disimpan: ' . Storage::disk('local')->path($file));

        return $report->get('gagal') > 0 ? self::FAILURE : self::SUCCESS;
    }
}
