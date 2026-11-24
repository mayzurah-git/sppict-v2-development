<?php

namespace App\Services\LegacyImport;

/**
 * BP2: ringkasan import SPPICT v1 (bilangan dan amaran). Tiada data peribadi direkodkan.
 */
class ImportReport
{
    /** @var array<string, int> */
    public array $counts = [];

    /** @var array<string, list<string>> */
    public array $warnings = [];

    public function __construct(public readonly bool $dryRun)
    {
    }

    public function count(string $key, int $by = 1): void
    {
        $this->counts[$key] = ($this->counts[$key] ?? 0) + $by;
    }

    public function warn(string $group, string $message): void
    {
        $this->warnings[$group][] = $message;
    }

    public function get(string $key): int
    {
        return $this->counts[$key] ?? 0;
    }

    public function toText(): string
    {
        $lines = ['Import SPPICT v1 ' . ($this->dryRun ? '(DRY-RUN: tiada data disimpan)' : '(SEBENAR)') . ' · ' . now()->format('d/m/Y H:i'), ''];

        ksort($this->counts);
        $lines[] = 'Bilangan:';
        foreach ($this->counts as $key => $value) {
            $lines[] = sprintf('  %-32s %d', $key, $value);
        }

        $lines[] = '';
        $lines[] = 'Amaran:';
        if ($this->warnings === []) {
            $lines[] = '  (tiada)';
        }
        foreach ($this->warnings as $group => $messages) {
            $lines[] = "  [{$group}] " . count($messages);
            foreach ($messages as $message) {
                $lines[] = '    - ' . $message;
            }
        }

        return implode(PHP_EOL, $lines) . PHP_EOL;
    }
}
