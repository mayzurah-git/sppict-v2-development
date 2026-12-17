<?php

namespace App\Support;

use App\Livewire\Admin\UserManagement;
use App\Models;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use OwenIt\Auditing\Models\Audit;

/**
 * Persembahan rekod Log Audit (reka bentuk diluluskan 24/11/2026): label modul/model dalam
 * Bahasa Melayu, nama rekod, ringkasan perubahan, jadual nilai lama → baharu dan pelayar.
 */
class AuditPresenter
{
    /** Modul penapis => [label, senarai model]. */
    public const MODULES = [
        'permohonan' => ['Permohonan', [Models\Application::class, Models\ApplicationDetail::class, Models\ApplicationDocument::class, Models\ApplicationOfficer::class, Models\MidTermReview::class]],
        'projek' => ['Projek', [Models\Project::class, Models\ProjectPhase::class, Models\ProjectProgressActivity::class, Models\ProjectProgressAttachment::class, Models\ProjectProgressReport::class]],
        'mesyuarat' => ['Mesyuarat', [Models\Meeting::class, Models\MeetingName::class, Models\MeetingNumber::class, Models\MeetingYear::class]],
        'pengguna' => ['Pengguna', [Models\User::class]],
        'data' => ['Data induk', [Models\AgencyCategory::class, Models\ApplicationCategory::class, Models\Grade::class, Models\Position::class, Models\ProcurementMethod::class, Models\ProcurementType::class, Models\ProgressTemplate::class, Models\ProgressTemplateActivity::class, Models\ProjectCategory::class, Models\ServiceScheme::class]],
    ];

    public const MODEL_LABELS = [
        Models\Application::class => 'Permohonan',
        Models\ApplicationDetail::class => 'Perincian Permohonan',
        Models\ApplicationDocument::class => 'Dokumen Permohonan',
        Models\ApplicationOfficer::class => 'Pegawai Permohonan',
        Models\MidTermReview::class => 'Kajian Separuh Penggal',
        Models\Project::class => 'Projek',
        Models\ProjectPhase::class => 'Fasa Projek',
        Models\ProjectProgressActivity::class => 'Aktiviti Projek',
        Models\ProjectProgressAttachment::class => 'Lampiran Kemajuan',
        Models\ProjectProgressReport::class => 'Laporan Kemajuan',
        Models\Meeting::class => 'Mesyuarat',
        Models\MeetingName::class => 'Nama Mesyuarat',
        Models\MeetingNumber::class => 'Bilangan Mesyuarat',
        Models\MeetingYear::class => 'Tahun Mesyuarat',
        Models\User::class => 'Pengguna',
        Models\AgencyCategory::class => 'Kategori Agensi',
        Models\ApplicationCategory::class => 'Kategori Permohonan',
        Models\Grade::class => 'Gred Jawatan',
        Models\Position::class => 'Jawatan',
        Models\ProcurementMethod::class => 'Kaedah Perolehan',
        Models\ProcurementType::class => 'Jenis Perolehan',
        Models\ProgressTemplate::class => 'Templat Kemajuan',
        Models\ProgressTemplateActivity::class => 'Aktiviti Templat',
        Models\ProjectCategory::class => 'Kategori Projek',
        Models\ServiceScheme::class => 'Skim Perkhidmatan',
    ];

    /** Peristiwa => [label, kelas lencana, kelas titik]. */
    public const EVENTS = [
        'created' => ['Cipta', 'bg-green-100 text-green-800', 'bg-green-600'],
        'updated' => ['Kemas kini', 'bg-indigo-100 text-indigo-800', 'bg-indigo-600'],
        'deleted' => ['Padam', 'bg-red-100 text-red-800', 'bg-red-600'],
        'restored' => ['Pulih', 'bg-amber-100 text-amber-800', 'bg-amber-600'],
    ];

    /** Kelas avatar ikut peranan (warna tema setiap peranan). */
    private const ROLE_AVATARS = [
        'superadmin' => 'bg-indigo-100 text-indigo-950',
        'pentadbir_urus_setia' => 'bg-emerald-100 text-emerald-950',
        'pengguna_biasa' => 'bg-sky-100 text-sky-900',
        'pengurusan' => 'bg-slate-200 text-slate-800',
    ];

    private const FIELD_LABELS = [
        'name' => 'Nama', 'title' => 'Tajuk', 'code' => 'Kod', 'status' => 'Status', 'email' => 'E-mel',
        'is_active' => 'Aktif', 'reference_number' => 'No. rujukan', 'description' => 'Keterangan',
        'phone' => 'Telefon', 'agency_id' => 'Agensi', 'grade_id' => 'Gred', 'position_id' => 'Jawatan',
        'estimated_cost' => 'Kos dianggar', 'total_cost' => 'Jumlah kos', 'deleted_at' => 'Dipadam pada',
        'meeting_date' => 'Tarikh mesyuarat', 'sort_order' => 'Susunan',
    ];

    private const HIDDEN_FIELDS = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    public static function modelLabel(?string $type): string
    {
        return self::MODEL_LABELS[$type] ?? Str::headline(class_basename((string) $type));
    }

    /** Model yang labelnya sepadan dengan carian (cth. "gred" → Grade). */
    public static function typesMatching(string $term): array
    {
        return array_keys(array_filter(self::MODEL_LABELS, fn (string $label) => Str::contains(Str::lower($label), Str::lower($term))));
    }

    public static function event(string $event): array
    {
        return self::EVENTS[$event] ?? [Str::headline($event), 'bg-slate-100 text-slate-700', 'bg-slate-500'];
    }

    public static function dayLabel(?Carbon $at): string
    {
        if (! $at) {
            return 'Tarikh tidak diketahui';
        }

        return match (true) {
            $at->isToday() => 'Hari ini · ' . $at->format('d/m/Y'),
            $at->isYesterday() => 'Semalam · ' . $at->format('d/m/Y'),
            default => $at->format('d/m/Y'),
        };
    }

    public static function userName(Audit $audit): string
    {
        return $audit->user?->name ?? 'Sistem / tidak diketahui';
    }

    public static function userRole(Audit $audit): string
    {
        $role = $audit->user?->roles?->first()?->name;

        return $role ? (UserManagement::ROLE_LABELS[$role] ?? Str::headline($role)) : ($audit->user ? 'Tiada peranan' : 'Sistem');
    }

    public static function avatarClass(Audit $audit): string
    {
        return self::ROLE_AVATARS[$audit->user?->roles?->first()?->name] ?? 'bg-slate-100 text-slate-600';
    }

    public static function initials(Audit $audit): string
    {
        if (! $audit->user) {
            return 'SYS';
        }

        return Str::upper(collect(preg_split('/\s+/', trim($audit->user->name)))->filter()->take(2)->map(fn ($word) => Str::substr($word, 0, 1))->implode(''));
    }

    /** Nama rekod: daripada rekod semasa, kemudian nilai audit (rekod dipadam), jika tiada: null. */
    public static function recordName(Audit $audit): ?string
    {
        $sources = [$audit->auditable?->getAttributes() ?? [], (array) $audit->new_values, (array) $audit->old_values];

        foreach ($sources as $values) {
            foreach (['reference_number', 'title', 'name', 'code'] as $key) {
                if (filled($values[$key] ?? null) && is_scalar($values[$key])) {
                    return Str::limit((string) $values[$key], 60);
                }
            }
        }

        return null;
    }

    /** @return list<array{field: string, old: ?string, new: ?string}> */
    public static function changes(Audit $audit): array
    {
        $old = (array) $audit->old_values;
        $new = (array) $audit->new_values;

        return collect(array_unique([...array_keys($old), ...array_keys($new)]))
            ->map(fn (string $key) => [
                'field' => self::FIELD_LABELS[$key] ?? Str::ucfirst(str_replace('_', ' ', preg_replace('/_id$/', '', $key))),
                'old' => self::value($key, $old, $new),
                'new' => self::value($key, $new, $old),
            ])
            ->values()
            ->all();
    }

    public static function summary(Audit $audit): string
    {
        $changes = self::changes($audit);

        return match ($audit->event) {
            'created' => 'Rekod baharu · ' . count($changes) . ' medan',
            'deleted' => 'Rekod dipadam',
            'restored' => 'Rekod dipulihkan',
            default => $changes === [] ? 'Tiada perubahan medan'
                : collect($changes)->take(2)->pluck('field')->implode(', ') . (count($changes) > 2 ? ' +' . (count($changes) - 2) : ''),
        };
    }

    /** Ringkasan pelayar daripada user agent, cth. "Chrome 131 · Windows". */
    public static function agent(?string $userAgent): string
    {
        if (blank($userAgent)) {
            return '—';
        }

        $browser = match (true) {
            (bool) preg_match('/Edg\/(\d+)/', $userAgent, $m) => 'Edge ' . $m[1],
            (bool) preg_match('/Firefox\/(\d+)/', $userAgent, $m) => 'Firefox ' . $m[1],
            (bool) preg_match('/Chrome\/(\d+)/', $userAgent, $m) => 'Chrome ' . $m[1],
            (bool) preg_match('/Version\/(\d+).*Safari/', $userAgent, $m) => 'Safari ' . $m[1],
            default => null,
        };
        $os = match (true) {
            str_contains($userAgent, 'Windows') => 'Windows',
            str_contains($userAgent, 'Android') => 'Android',
            str_contains($userAgent, 'iPhone') || str_contains($userAgent, 'iPad') => 'iOS',
            str_contains($userAgent, 'Mac OS X') => 'macOS',
            str_contains($userAgent, 'Linux') => 'Linux',
            default => null,
        };

        return $browser || $os ? collect([$browser, $os])->filter()->implode(' · ') : Str::limit($userAgent, 60);
    }

    private static function value(string $key, array $values, array $other): ?string
    {
        if (! array_key_exists($key, $values)) {
            return null;
        }
        if (in_array($key, self::HIDDEN_FIELDS, true)) {
            return '(disembunyikan)';
        }

        $value = $values[$key];

        return match (true) {
            $value === null || $value === '' => null,
            is_bool($value) => $value ? 'Ya' : 'Tidak',
            is_array($value) => Str::limit(json_encode($value, JSON_UNESCAPED_UNICODE), 120),
            default => Str::limit(strip_tags((string) $value), 120),
        };
    }
}
