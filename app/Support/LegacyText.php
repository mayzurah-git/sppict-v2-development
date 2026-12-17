<?php

namespace App\Support;

/**
 * BP2: pembersihan teks SPPICT v1 semasa import (laporan BP1 §2.10).
 *
 * - fix(): membaiki aksara rosak akibat pengekodan berganda (contoh "Ã‚Â", "â€™"). Teks UTF-8 yang telah
 *   dikodkan semula sebagai Windows-1252 dinyahkod berulang (maksimum 3 lapisan). Jika hasil tidak sah,
 *   teks asal dikekalkan.
 * - toPlain(): HTML v1 ditukar kepada teks biasa berbaris (untuk ulasan keputusan, spesifikasi, tajuk).
 * - months(): tempoh teks bebas ("3 bulan", "2 tahun", "12 Bulan") ditukar kepada bilangan bulan.
 */
class LegacyText
{
    private const MOJIBAKE = '/Ã|Â|â€/u';

    public static function hasMojibake(?string $text): bool
    {
        return $text !== null && preg_match(self::MOJIBAKE, $text) === 1;
    }

    public static function fix(?string $text): string
    {
        $text = (string) $text;

        for ($i = 0; $i < 3 && self::hasMojibake($text); $i++) {
            $decoded = @mb_convert_encoding($text, 'Windows-1252', 'UTF-8');

            if (! is_string($decoded) || ! mb_check_encoding($decoded, 'UTF-8') || str_contains($decoded, '?') && ! str_contains($text, '?')) {
                break;
            }

            $text = $decoded;
        }

        // Sandaran: urutan rosak biasa yang tidak dapat dinyahkod sepenuhnya (contoh NBSP asal telah menjadi
        // ruang biasa, jadi "Ã‚Â " tidak lagi sah sebagai UTF-8 berganda).
        if (self::hasMojibake($text)) {
            $text = strtr($text, [
                'Ã‚Â' => '', 'â€“' => '–', 'â€”' => '—', 'â€™' => '’', 'â€˜' => '‘',
                'â€œ' => '“', 'â€¢' => '•', 'â€¦' => '…', 'â€' => '”', 'Â' => '',
            ]);
        }

        // Ruang tidak putus (NBSP) daripada editor v1
        return preg_replace('/ {2,}/', ' ', str_replace("\u{00A0}", ' ', $text));
    }

    /**
     * HTML kepada teks biasa: perenggan / baris / item senarai menjadi baris baharu.
     */
    public static function toPlain(?string $html): string
    {
        $text = self::fix($html);
        $text = preg_replace('#<\s*li[^>]*>#i', '- ', $text);
        $text = preg_replace('#<\s*br\s*/?>|</\s*(p|div|li|tr|h[1-6])\s*>#i', "\n", $text);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace(["\r\n", "\r", "\u{00A0}", "\t"], ["\n", "\n", ' ', ' '], $text);

        $lines = array_map(fn ($line) => trim(preg_replace('/ {2,}/', ' ', $line)), explode("\n", $text));
        $text = implode("\n", $lines);

        return trim(preg_replace("/\n{3,}/", "\n\n", $text));
    }

    /**
     * Teks satu baris (contoh tajuk projek).
     */
    public static function line(?string $text): string
    {
        return trim(preg_replace('/\s+/', ' ', self::toPlain($text)));
    }

    /**
     * Tempoh dalam bulan; null jika tidak dapat ditafsir.
     */
    public static function months(?string $text): ?int
    {
        $text = strtolower(trim((string) $text));

        // Perkataan nombor (contoh "Setahun", "dua tahun", "enam bulan")
        $text = preg_replace(['/\bse(tahun|bulan|minggu)\b/u', '/\bsatu\b/u', '/\bdua\b/u', '/\btiga\b/u', '/\bempat\b/u', '/\blima\b/u', '/\benam\b/u', '/\btujuh\b/u', '/\blapan\b/u', '/\bsembilan\b/u', '/\bsepuluh\b/u'],
            ['1 $1', '1', '2', '3', '4', '5', '6', '7', '8', '9', '10'], $text);

        if (! preg_match('/(\d+(?:[.,]\d+)?)\s*(bulan|tahun|minggu|hari)?/u', $text, $m)) {
            return null;
        }

        $value = (float) str_replace(',', '.', $m[1]);
        $months = match ($m[2] ?? 'bulan') {
            'tahun' => $value * 12,
            'minggu' => $value / 4.345,
            'hari' => $value / 30.437,
            default => $value,
        };

        return $months > 0 ? max(1, (int) round($months)) : null;
    }
}
