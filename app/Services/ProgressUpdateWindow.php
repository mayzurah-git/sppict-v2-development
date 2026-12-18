<?php

namespace App\Services;

use App\Models\Meeting;
use App\Models\Project;
use App\Models\ProjectUpdateOpening;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * KP2: tempoh kemas kini kemajuan projek (docs/audit/KP2-Tarikh-Dilaksanakan-dan-Tempoh-Kemas-Kini.md).
 *
 * - K14: dibuka apabila hari ini berada antara Tarikh Buka (progress_update_opens_at) dan Tarikh Tutup
 *   (progress_update_deadline) mana-mana mesyuarat JTICT yang tidak dipadam; tempoh bertindih dibenarkan.
 * - K18: atau Urus Setia membuka kemas kini secara khas bagi satu projek sehingga tarikh tertentu, dengan catatan.
 * - K15: hanya Tanda Siap / Batal Tanda Siap aktiviti dikunci di luar tempoh (dikuatkuasakan dalam ProjectProgressService).
 */
class ProgressUpdateWindow
{
    /** Had pembukaan khas (hari dari hari ini). */
    public const MAX_SPECIAL_DAYS = 60;

    /** Mesyuarat JTICT yang tempoh kemas kininya sedang dibuka (tarikh tutup paling awal dahulu). */
    public function currentMeeting(): ?Meeting
    {
        $today = today()->toDateString();

        return Meeting::jtict()
            ->whereNotNull('progress_update_opens_at')
            ->whereNotNull('progress_update_deadline')
            ->whereDate('progress_update_opens_at', '<=', $today)
            ->whereDate('progress_update_deadline', '>=', $today)
            ->orderBy('progress_update_deadline')
            ->first();
    }

    /** Tempoh kemas kini akan datang (untuk makluman apabila ditutup). */
    public function nextMeeting(): ?Meeting
    {
        return Meeting::jtict()
            ->whereNotNull('progress_update_opens_at')
            ->whereNotNull('progress_update_deadline')
            ->whereDate('progress_update_opens_at', '>', today()->toDateString())
            ->orderBy('progress_update_opens_at')
            ->first();
    }

    /** K18: pembukaan khas yang masih berkuat kuasa bagi projek ini. */
    public function specialOpening(Project $project): ?ProjectUpdateOpening
    {
        return ProjectUpdateOpening::where('project_id', $project->id)
            ->whereDate('open_until', '>=', today()->toDateString())
            ->latest('id')
            ->first();
    }

    public function isOpen(Project $project): bool
    {
        return $this->currentMeeting() !== null || $this->specialOpening($project) !== null;
    }

    /**
     * @throws ValidationException  jika tempoh kemas kini ditutup bagi projek ini
     */
    public function ensureOpen(Project $project, string $errorKey = 'activity'): void
    {
        if ($this->isOpen($project)) {
            return;
        }

        $next = $this->nextMeeting();
        throw ValidationException::withMessages([$errorKey => 'Tempoh kemas kini kemajuan projek ditutup. '
            . ($next
                ? "Tempoh seterusnya dibuka pada {$next->progress_update_opens_at->format('d/m/Y')} ({$next->label()})."
                : 'Tarikh kemas kini akan ditetapkan oleh Urus Setia bersama Mesyuarat JTICT.')
            . ' Hubungi Urus Setia jika pembetulan segera diperlukan.']);
    }

    /**
     * K18: Urus Setia membuka kemas kini secara khas bagi satu projek.
     *
     * @throws AuthorizationException|ValidationException
     */
    public function openForProject(Project $project, User $user, ?string $until, ?string $remarks): ProjectUpdateOpening
    {
        $opening = DB::transaction(function () use ($project, $user, $until, $remarks) {
            $locked = Project::lockForUpdate()->findOrFail($project->id);
            $actor = User::findOrFail($user->id);

            if ($actor->cannot('openProgressUpdate', $locked)) {
                throw new AuthorizationException('Anda tidak dibenarkan membuka kemas kini kemajuan bagi projek ini.');
            }

            $date = is_string($until) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $until) ? \Carbon\Carbon::createFromFormat('!Y-m-d', $until) : null;
            $remarks = trim(strip_tags((string) $remarks));
            $errors = [];

            if ($date === null || $date->format('Y-m-d') !== $until) {
                $errors['openUntil'] = 'Tarikh dibuka sehingga wajib diisi.';
            } elseif ($date->lt(today())) {
                $errors['openUntil'] = 'Tarikh dibuka sehingga tidak boleh lebih awal daripada hari ini.';
            } elseif ($date->gt(today()->addDays(self::MAX_SPECIAL_DAYS))) {
                $errors['openUntil'] = 'Pembukaan khas tidak boleh melebihi ' . self::MAX_SPECIAL_DAYS . ' hari.';
            }
            if ($remarks === '') {
                $errors['openRemarks'] = 'Catatan pembukaan khas wajib diisi.';
            } elseif (mb_strlen($remarks) > 2000) {
                $errors['openRemarks'] = 'Catatan tidak boleh melebihi 2000 aksara.';
            }
            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            return ProjectUpdateOpening::create([
                'project_id' => $locked->id,
                'open_until' => $date,
                'remarks' => $remarks,
                'opened_by' => $actor->id,
            ]);
        });

        Log::info("Kemas kini kemajuan dibuka secara khas bagi projek {$project->uuid} hingga {$opening->open_until->toDateString()} oleh ID Pengguna {$user->id}");

        return $opening;
    }
}
