<?php

namespace App\Livewire;

use App\Enums\ApplicationDecision;
use App\Enums\ApplicationStatus;
use App\Enums\DecisionStage;
use App\Enums\OfficerEndReason;
use App\Enums\OfficerRole;
use App\Models\Application;
use App\Models\ApplicationDecision as ApplicationDecisionRecord;
use App\Models\ApplicationReview;
use App\Models\User;
use App\Services\ApplicationCopyService;
use App\Services\ApplicationDecisionService;
use App\Services\ApplicationReviewService;
use App\Services\OfficerHandoverService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use App\Services\LegacyDocumentService;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithFileUploads;

class ViewApplication extends Component
{
    use WithFileUploads;

    public Application $application;

    // --- BP4: DOKUMEN MANUAL REKOD SPPICT v1 (URUS SETIA) ---
    public string $legacyDocumentType = 'PROPOSAL_PAPER';
    public $legacyDocument = null;

    // --- MODAL TUKAR PEGAWAI BERTANGGUNGJAWAB ---
    public bool $showHandoverModal = false;
    public string $handoverRole = '';
    public $newOfficerId = '';
    public string $effectiveDate = '';
    public string $endReason = '';
    public string $handoverRemarks = '';

    // --- PP2: SEMAKAN KELENGKAPAN (URUS SETIA) ---
    public bool $showReviewModal = false;
    public string $reviewDecision = '';
    public string $reviewRemarks = '';

    // --- PP4.2: KEPUTUSAN PRA JTICT (URUS SETIA) ---
    public bool $showPreJtictModal = false;
    public string $preJtictDecision = '';
    public string $preJtictDate = '';
    public string $preJtictRemarks = '';

    // --- PP4.3A: KEPUTUSAN MESYUARAT JTICT (URUS SETIA) ---
    public bool $showJtictModal = false;
    public string $jtictDecision = '';
    public string $jtictDate = '';
    public string $jtictRemarks = '';

    public function mount(string $uuid): void
    {
        $this->application = Application::with(['details.projectCategory', 'documents', 'applicant', 'agency', 'applicationCategoryMaster', 'procurementType', 'procurementMethod'])
            ->where('uuid', $uuid)
            ->firstOrFail();

        // Pemohon, pegawai bertanggungjawab, urus setia, atau pengguna dari jabatan/agensi yang sama
        $this->authorize('view', $this->application);
    }

    /**
     * Sejarah pegawai: aktif dahulu, kemudian terkini ke terdahulu.
     */
    #[Computed]
    public function officerHistory(): Collection
    {
        return $this->application->officers()
            ->with(['assigner', 'ender'])
            ->orderByRaw('ended_at IS NOT NULL')
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * PP2: sejarah semakan & penghantaran semula, terkini dahulu.
     */
    #[Computed]
    public function reviews(): Collection
    {
        return $this->application->reviews()
            ->with('user:id,name')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Ulasan Tidak Lengkap terkini (rekod lama tanpa sejarah: review_remarks).
     */
    #[Computed]
    public function amendmentRemarks(): ?string
    {
        if ($this->application->statusEnum() !== ApplicationStatus::NeedsAmendment) {
            return null;
        }

        return $this->reviews->first(fn (ApplicationReview $review) => $review->toStatus() === ApplicationStatus::NeedsAmendment)?->remarks
            ?? $this->application->review_remarks;
    }

    public function openReviewModal(string $decision): void
    {
        $this->authorize('review', $this->application);

        $this->reviewDecision = $this->decisionFrom($decision)->value;
        $this->reviewRemarks = '';
        $this->resetErrorBag();
        $this->showReviewModal = true;
    }

    public function closeReviewModal(): void
    {
        $this->showReviewModal = false;
        $this->resetErrorBag();
    }

    public function submitReview(ApplicationReviewService $service): void
    {
        $decision = $this->decisionFrom($this->reviewDecision);

        // Status mungkin telah berubah (klik berganda / Urus Setia lain): kemas kini paparan, tiada rekod pendua.
        $this->application->refresh();
        if (Auth::user()->hasRole('pentadbir_urus_setia') && $this->application->statusEnum() !== ApplicationStatus::Submitted) {
            $this->finishReview(error: 'Permohonan ini telah disemak dan tidak lagi menunggu semakan.');

            return;
        }

        $this->authorize('review', $this->application);

        try {
            $service->review($this->application, $decision, $this->reviewRemarks, Auth::user());
        } catch (AuthorizationException) {
            $this->finishReview(error: 'Permohonan ini tidak lagi menunggu semakan.');

            return;
        }

        $this->finishReview(message: $decision === ApplicationStatus::NeedsAmendment
            ? 'Permohonan ditetapkan sebagai Tidak Lengkap. Pemohon dan Pegawai Utama akan dimaklumkan melalui e-mel.'
            : 'Permohonan ditetapkan sebagai Lengkap.');
    }

    private function decisionFrom(string $value): ApplicationStatus
    {
        $decision = ApplicationStatus::tryFrom($value);
        abort_unless(in_array($decision, ApplicationReviewService::DECISIONS, true), 422);

        return $decision;
    }

    private function finishReview(?string $message = null, ?string $error = null): void
    {
        $this->application->refresh();
        unset($this->reviews, $this->amendmentRemarks, $this->panelContext);
        $this->showReviewModal = false;
        $this->reviewDecision = '';
        $this->reviewRemarks = '';

        if ($message) {
            session()->flash('review_message', $message);
        }
        if ($error) {
            session()->flash('review_error', $error);
        }
    }

    /**
     * PP4.2: sejarah keputusan Pra JTICT (application_decisions, peringkat PRE_JTICT), terkini dahulu.
     */
    #[Computed]
    public function preJtictDecisions(): Collection
    {
        return $this->application->decisions()
            ->where('stage', DecisionStage::PreJtict->value)
            ->with('decidedBy:id,name')
            ->orderByDesc('decision_date')
            ->orderByDesc('id')
            ->get();
    }

    /** BP4 (BP-3): Urus Setia memuat naik dokumen PDF pada rekod SPPICT v1. */
    public function uploadLegacyDocument(LegacyDocumentService $service): void
    {
        $this->resetErrorBag();
        $this->authorize('manageLegacyDocuments', $this->application);

        try {
            $document = $service->upload($this->application, Auth::user(), $this->legacyDocumentType, $this->legacyDocument);
        } catch (AuthorizationException $e) {
            session()->flash('document_error', $e->getMessage());

            return;
        }

        $this->reset('legacyDocument');
        $this->application->load('documents');
        session()->flash('document_message', "{$document->typeLabel()} berjaya dimuat naik.");
    }

    /** BP4: padam (soft delete) dokumen yang dimuat naik secara manual pada rekod SPPICT v1. */
    public function deleteLegacyDocument(string $documentUuid, LegacyDocumentService $service): void
    {
        $this->authorize('manageLegacyDocuments', $this->application);

        try {
            $service->delete($this->application, Auth::user(), $documentUuid);
        } catch (AuthorizationException $e) {
            session()->flash('document_error', $e->getMessage());

            return;
        }

        $this->application->load('documents');
        session()->flash('document_message', 'Dokumen berjaya dipadam.');
    }

    /** BP3: sejarah keputusan SPPICT v1 seperti asal (termasuk "Batal"), baca sahaja. */
    #[Computed]
    public function legacyDecisionHistory(): Collection
    {
        return $this->application->isLegacy() ? $this->application->legacyDecisions()->get() : new Collection();
    }

    /**
     * BP3 (BP0 §F): rekod v1 yang belum mempunyai Pegawai Utama berakaun v2 ("Menunggu Pegawai v2").
     */
    #[Computed]
    public function awaitingV2Officer(): bool
    {
        return $this->application->isLegacy()
            && ! $this->officerHistory->whereNull('ended_at')->contains(fn ($officer) => $officer->user_id !== null);
    }

    /**
     * PP4.3B: sejarah keputusan permohonan (Pra JTICT dan Mesyuarat JTICT) daripada application_decisions,
     * mengikut kronologi tarikh keputusan (terdahulu dahulu). Baca sahaja; kebenaran paparan = `view`.
     */
    #[Computed]
    public function decisionHistory(): Collection
    {
        return $this->application->decisions()
            ->with(['decidedBy:id,name', 'meeting.meetingName', 'meeting.meetingNumber', 'meeting.meetingYear'])
            ->orderBy('decision_date')
            ->orderBy('id')
            ->get();
    }

    /**
     * PP4.2: ulasan Pra JTICT "Ditolak dengan Pindaan" terkini untuk pemohon.
     */
    #[Computed]
    public function preJtictAmendmentDecision(): ?ApplicationDecisionRecord
    {
        if ($this->application->statusEnum() !== ApplicationStatus::PreJtictAmendment) {
            return null;
        }

        return $this->preJtictDecisions->first(fn (ApplicationDecisionRecord $record) => $record->decision === ApplicationDecision::AmendmentRequired);
    }

    /**
     * PP4.2: tarikh terawal yang dibenarkan bagi keputusan Pra JTICT (tarikh PP2 terakhir mengesahkan Lengkap).
     * Paparan sahaja; had sebenar disemak oleh ApplicationDecisionService.
     */
    #[Computed]
    public function preJtictEarliestDate(): ?string
    {
        return $this->application->latestCompleteReview()->first()?->created_at?->toDateString();
    }

    public function openPreJtictModal(string $decision): void
    {
        $this->authorize('decidePreJtict', $this->application);

        $this->preJtictDecision = $this->preJtictDecisionFrom($decision)->value;
        $this->preJtictDate = ''; // Tarikh keputusan sebenar dimasukkan oleh Urus Setia (tiada nilai lalai)
        $this->preJtictRemarks = '';
        $this->resetErrorBag();
        $this->showPreJtictModal = true;
    }

    public function closePreJtictModal(): void
    {
        $this->showPreJtictModal = false;
        $this->resetErrorBag();
    }

    /**
     * Semua validasi (keputusan, ulasan, tarikh), kebenaran dan peralihan status dibuat oleh
     * ApplicationDecisionService dalam satu transaksi; komponen ini hanya memetakan ralat ke medan borang.
     */
    public function submitPreJtictDecision(ApplicationDecisionService $service): void
    {
        $decision = $this->preJtictDecisionFrom($this->preJtictDecision);

        // Keputusan mungkin telah direkodkan (klik berganda / Urus Setia lain): kemas kini paparan, tiada rekod pendua.
        $this->application->refresh();
        if (Auth::user()->hasRole('pentadbir_urus_setia') && $this->application->statusEnum() !== ApplicationStatus::Complete) {
            $this->finishPreJtict(error: 'Keputusan Pra JTICT bagi permohonan ini telah direkodkan atau permohonan tidak lagi menunggu keputusan.');

            return;
        }

        $this->authorize('decidePreJtict', $this->application);

        try {
            $service->decide(
                $this->application,
                DecisionStage::PreJtict,
                $decision,
                $this->preJtictRemarks,
                $this->preJtictDate !== '' ? $this->preJtictDate : null,
                Auth::user(),
            );
        } catch (ValidationException $e) {

            throw $this->decisionErrors($e, 'preJtict');
        } catch (AuthorizationException) {
            $this->finishPreJtict(error: 'Keputusan Pra JTICT tidak boleh direkodkan bagi permohonan ini pada status semasa.');

            return;
        }

        $this->finishPreJtict(message: match ($decision) {
            ApplicationDecision::Accepted => 'Keputusan Pra JTICT direkodkan: Diterima. Permohonan dibawa ke peringkat Mesyuarat JTICT.',
            ApplicationDecision::AmendmentRequired => 'Keputusan Pra JTICT direkodkan: Ditolak dengan Pindaan. Permohonan dikembalikan kepada pemohon untuk pindaan.',
            default => 'Keputusan Pra JTICT direkodkan: Ditolak. Permohonan ditutup.',
        });
    }

    private function preJtictDecisionFrom(string $value): ApplicationDecision
    {
        $decision = ApplicationDecision::tryFrom($value);
        abort_unless($decision?->stage() === DecisionStage::PreJtict, 422);

        return $decision;
    }

    private function finishPreJtict(?string $message = null, ?string $error = null): void
    {
        $this->application->refresh();
        unset($this->preJtictDecisions, $this->preJtictAmendmentDecision, $this->preJtictEarliestDate, $this->preJtictAcceptanceBlocker, $this->decisionHistory, $this->panelContext);
        $this->showPreJtictModal = false;
        $this->preJtictDecision = '';
        $this->preJtictDate = '';
        $this->preJtictRemarks = '';

        if ($message) {
            session()->flash('review_message', $message);
        }
        if ($error) {
            session()->flash('review_error', $error);
        }
    }

    /**
     * PP4.3A (PP42B-01): sebab butang Pra JTICT "Diterima" dinyahdayakan; null jika mesyuarat sah.
     * Paparan sahaja; sekatan sebenar dibuat oleh ApplicationDecisionService.
     */
    #[Computed]
    public function preJtictAcceptanceBlocker(): ?string
    {
        return $this->application->statusEnum() === ApplicationStatus::Complete
            ? $this->application->preJtictAcceptanceBlocker()
            : null;
    }

    /**
     * PP4.3A: sebab keputusan JTICT belum boleh direkodkan (dipaparkan kepada Urus Setia bagi permohonan
     * Dalam Proses JTICT); null jika sedia diputuskan atau tidak berkenaan.
     */
    #[Computed]
    public function jtictPendingReason(): ?string
    {
        if ($this->application->statusEnum() !== ApplicationStatus::InJtict
            || ! Auth::user()->can('viewJtictQueue', Application::class)) {
            return null;
        }

        return $this->application->jtictMeetingBlocker();
    }

    public function openJtictModal(string $decision): void
    {
        $this->authorize('decideJtict', $this->application);

        $this->jtictDecision = $this->jtictDecisionFrom($decision)->value;
        $this->jtictDate = ''; // Tarikh keputusan sebenar dimasukkan oleh Urus Setia (tiada nilai lalai)
        $this->jtictRemarks = '';
        $this->resetErrorBag();
        $this->showJtictModal = true;
    }

    public function closeJtictModal(): void
    {
        $this->showJtictModal = false;
        $this->resetErrorBag();
    }

    /**
     * Semua validasi (keputusan, ulasan, tarikh, mesyuarat), kebenaran dan peralihan status dibuat oleh
     * ApplicationDecisionService dalam satu transaksi; komponen ini hanya memetakan ralat ke medan borang.
     */
    public function submitJtictDecision(ApplicationDecisionService $service): void
    {
        $decision = $this->jtictDecisionFrom($this->jtictDecision);

        // Keputusan mungkin telah direkodkan (klik berganda / Urus Setia lain): kemas kini paparan, tiada rekod pendua.
        $this->application->refresh();
        if (Auth::user()->hasRole('pentadbir_urus_setia') && $this->application->statusEnum() !== ApplicationStatus::InJtict) {
            $this->finishJtict(error: 'Keputusan Mesyuarat JTICT bagi permohonan ini telah direkodkan atau permohonan tidak lagi menunggu keputusan.');

            return;
        }

        $this->authorize('decideJtict', $this->application);

        try {
            $service->decide(
                $this->application,
                DecisionStage::Jtict,
                $decision,
                $this->jtictRemarks,
                $this->jtictDate !== '' ? $this->jtictDate : null,
                Auth::user(),
            );
        } catch (ValidationException $e) {

            throw $this->decisionErrors($e, 'jtict');
        } catch (AuthorizationException) {
            $this->finishJtict(error: 'Keputusan Mesyuarat JTICT tidak boleh direkodkan bagi permohonan ini pada status semasa.');

            return;
        }

        $this->finishJtict(message: "Keputusan Mesyuarat JTICT direkodkan: {$decision->label()}. Permohonan ditutup dengan keputusan tersebut.");
    }

    private function jtictDecisionFrom(string $value): ApplicationDecision
    {
        $decision = ApplicationDecision::tryFrom($value);
        abort_unless($decision?->stage() === DecisionStage::Jtict, 422);

        return $decision;
    }

    private function finishJtict(?string $message = null, ?string $error = null): void
    {
        $this->application->refresh();
        unset($this->jtictPendingReason, $this->decisionHistory, $this->panelContext);
        $this->showJtictModal = false;
        $this->jtictDecision = '';
        $this->jtictDate = '';
        $this->jtictRemarks = '';

        if ($message) {
            session()->flash('review_message', $message);
        }
        if ($error) {
            session()->flash('review_error', $error);
        }
    }

    // --- PANEL KEPUTUSAN (reka bentuk Semakan / Rekod Pra JTICT / Rekod JTICT, diluluskan 15/12/2026) ---

    /**
     * Pilih keputusan dalam panel (tarikh & ulasan yang telah diisi dikekalkan). "Diterima" disekat jika
     * mesyuarat tidak sah; sekatan sebenar kekal dalam ApplicationDecisionService.
     */
    public function choosePreJtict(string $decision): void
    {
        $this->authorize('decidePreJtict', $this->application);

        $choice = $this->preJtictDecisionFrom($decision);
        if ($choice === ApplicationDecision::Accepted && $this->preJtictAcceptanceBlocker) {
            return;
        }

        $this->preJtictDecision = $choice->value;
        $this->showPreJtictModal = false;
        $this->resetErrorBag();
    }

    /**
     * Semak borang (peraturan sama dengan rekod sebenar) dan buka dialog pengesahan.
     */
    public function confirmPreJtict(ApplicationDecisionService $service): void
    {
        $this->confirmDecision($service, DecisionStage::PreJtict);
    }

    public function chooseJtict(string $decision): void
    {
        $this->authorize('decideJtict', $this->application);

        $this->jtictDecision = $this->jtictDecisionFrom($decision)->value;
        $this->showJtictModal = false;
        $this->resetErrorBag();
    }

    public function confirmJtict(ApplicationDecisionService $service): void
    {
        $this->confirmDecision($service, DecisionStage::Jtict);
    }

    private function confirmDecision(ApplicationDecisionService $service, DecisionStage $stage): void
    {
        $pre = $stage === DecisionStage::PreJtict;
        $prefix = $pre ? 'preJtict' : 'jtict';
        $this->resetErrorBag();

        if ($this->{"{$prefix}Decision"} === '') {
            $this->addError("{$prefix}Decision", 'Sila pilih keputusan.');

            return;
        }

        $decision = $pre ? $this->preJtictDecisionFrom($this->preJtictDecision) : $this->jtictDecisionFrom($this->jtictDecision);

        $this->application->refresh();
        if (Auth::user()->hasRole('pentadbir_urus_setia') && $this->application->statusEnum() !== $stage->requiredStatus()) {
            $pre
                ? $this->finishPreJtict(error: 'Keputusan Pra JTICT bagi permohonan ini telah direkodkan atau permohonan tidak lagi menunggu keputusan.')
                : $this->finishJtict(error: 'Keputusan Mesyuarat JTICT bagi permohonan ini telah direkodkan atau permohonan tidak lagi menunggu keputusan.');

            return;
        }

        $this->authorize($pre ? 'decidePreJtict' : 'decideJtict', $this->application);

        try {
            $date = $this->{"{$prefix}Date"};
            $service->precheck($this->application, $stage, $decision, $this->{"{$prefix}Remarks"}, $date !== '' ? $date : null, Auth::user());
        } catch (ValidationException $e) {
            throw $this->decisionErrors($e, $prefix);
        } catch (AuthorizationException) {
            $pre
                ? $this->finishPreJtict(error: 'Keputusan Pra JTICT tidak boleh direkodkan bagi permohonan ini pada status semasa.')
                : $this->finishJtict(error: 'Keputusan Mesyuarat JTICT tidak boleh direkodkan bagi permohonan ini pada status semasa.');

            return;
        }

        $this->{$pre ? 'showPreJtictModal' : 'showJtictModal'} = true;
    }

    /**
     * Petakan ralat servis (decision, remarks, decisionDate, meetingId) ke medan borang komponen.
     */
    private function decisionErrors(ValidationException $e, string $prefix): ValidationException
    {
        $fields = ['decision' => "{$prefix}Decision", 'remarks' => "{$prefix}Remarks", 'decisionDate' => "{$prefix}Date"];

        return ValidationException::withMessages(collect($e->errors())
            ->mapWithKeys(fn (array $messages, string $key) => [$fields[$key] ?? "{$prefix}Decision" => $messages])
            ->all());
    }

    /**
     * Semakan pantas (dijana sistem, rujukan sahaja; May minta dikekalkan 15/12/2026).
     *
     * @return array<int, array{label: string, detail: string, state: string}>
     */
    #[Computed]
    public function quickChecks(): array
    {
        $app = $this->application;
        $docs = $app->documents->pluck('document_type');
        $itemCount = $app->details->count();
        $itemsTotal = round((float) $app->details->sum('total_cost'), 2);
        $subtotal = round((float) ($app->subtotal_cost ?? 0), 2);
        $ceiling = (float) ($app->ceiling_cost ?? 0);
        $total = (float) ($app->total_cost ?? 0);
        $primary = $this->officerHistory->whereNull('ended_at')->first(fn ($officer) => $officer->role === OfficerRole::Primary);
        $primaryInAgency = $primary?->user_id && User::whereKey($primary->user_id)->where('agency_id', $app->agency_id)->exists();

        $checks = [
            $docs->contains('PROPOSAL_PAPER')
                ? ['label' => 'Kertas Cadangan', 'detail' => 'dimuat naik (wajib)', 'state' => 'ok']
                : ['label' => 'Kertas Cadangan', 'detail' => 'belum dimuat naik (wajib)', 'state' => 'fail'],
            $docs->contains('PRESENTATION_SLIDE_JTICT')
                ? ['label' => 'Slaid Pembentangan', 'detail' => 'dilampirkan', 'state' => 'ok']
                : ['label' => 'Slaid Pembentangan', 'detail' => 'tidak dilampirkan', 'state' => 'warn'],
            match (true) {
                $itemCount === 0 => ['label' => 'Perincian item', 'detail' => 'tiada item', 'state' => 'fail'],
                abs($itemsTotal - $subtotal) < 0.01 => ['label' => 'Perincian item', 'detail' => "{$itemCount} item · sepadan dengan jumlah kecil", 'state' => 'ok'],
                default => ['label' => 'Perincian item', 'detail' => "{$itemCount} item · jumlah item (RM " . number_format($itemsTotal, 2) . ') tidak sepadan dengan jumlah kecil', 'state' => 'warn'],
            },
        ];

        if ($ceiling > 0) {
            $percent = (int) round($total / $ceiling * 100);
            $checks[] = ['label' => 'Kos siling', 'detail' => 'jumlah RM ' . number_format($total, 2) . " · {$percent}% daripada siling", 'state' => match (true) {
                $total > $ceiling => 'fail',
                $percent >= 90 => 'warn',
                default => 'ok',
            }];
        }

        $checks[] = $primaryInAgency
            ? ['label' => 'Pegawai Utama', 'detail' => 'aktif dalam agensi ' . ($app->agency?->code ?? ''), 'state' => 'ok']
            : ['label' => 'Pegawai Utama', 'detail' => $primary ? 'tidak lagi dalam agensi pemohon' : 'tiada pegawai dilantik', 'state' => 'fail'];

        return $checks;
    }

    /**
     * Konteks panel keputusan: tarikh mula menunggu dan ulasan peringkat terdahulu untuk rujukan.
     *
     * @return array{since: ?Carbon, days: ?int, sinceText: string, prev: ?array{title: string, text: ?string, tone: string}}
     */
    #[Computed]
    public function panelContext(): array
    {
        $app = $this->application;
        $since = null;
        $sinceText = '';
        $prev = null;

        switch ($app->statusEnum()) {
            case ApplicationStatus::Submitted:
                $submitted = $this->reviews->first(fn (ApplicationReview $review) => $review->toStatus() === ApplicationStatus::Submitted);
                $since = $submitted?->created_at ?? $app->updated_at;
                $resubmitted = $submitted?->isResubmission() ?? false;
                $sinceText = ($resubmitted ? 'dihantar semula ' : 'dihantar ') . $since?->format('d/m/Y');
                if ($resubmitted && $submitted->from_status === ApplicationStatus::PreJtictAmendment->value) {
                    $amendment = $this->preJtictDecisions->first(fn (ApplicationDecisionRecord $record) => $record->decision === ApplicationDecision::AmendmentRequired);
                    $prev = $amendment ? ['title' => 'Ulasan Pra JTICT (Ditolak dengan Pindaan) terdahulu (' . $amendment->decision_date->format('d/m/Y') . ')', 'text' => $amendment->remarks, 'tone' => 'orange'] : null;
                } elseif ($resubmitted) {
                    $amendment = $this->reviews->first(fn (ApplicationReview $review) => $review->toStatus() === ApplicationStatus::NeedsAmendment);
                    $prev = $amendment ? ['title' => 'Ulasan Tidak Lengkap terdahulu (' . $amendment->created_at->format('d/m/Y') . ')', 'text' => $amendment->remarks, 'tone' => 'purple'] : null;
                }
                break;
            case ApplicationStatus::Complete:
                $complete = $this->reviews->first(fn (ApplicationReview $review) => $review->toStatus() === ApplicationStatus::Complete);
                $since = $complete?->created_at;
                $sinceText = 'Disahkan Lengkap ' . $since?->format('d/m/Y');
                $prev = $complete ? ['title' => 'Semakan kelengkapan: Lengkap (' . $complete->created_at->format('d/m/Y') . ($complete->user ? ' · ' . $complete->user->name : '') . ')', 'text' => $complete->remarks, 'tone' => 'green'] : null;
                break;
            case ApplicationStatus::InJtict:
                $accepted = $this->preJtictDecisions->first();
                $since = $accepted?->decision_date;
                $sinceText = 'Pra JTICT Diterima ' . $since?->format('d/m/Y');
                $prev = $accepted ? ['title' => 'Keputusan Pra JTICT: ' . $accepted->decision->label() . ' (' . $accepted->decision_date->format('d/m/Y') . ')', 'text' => $accepted->remarks, 'tone' => 'green'] : null;
                break;
        }

        return [
            'since' => $since,
            'days' => $since ? (int) $since->copy()->startOfDay()->diffInDays(today()) : null,
            'sinceText' => $sinceText,
            'prev' => $prev,
        ];
    }

    // --- PP4.3C: SALIN PERMOHONAN (KAJI SEMULA) ---

    /**
     * Keputusan JTICT terkini Kaji Semula (permohonan layak disalin, tertakluk polisi `copy`).
     */
    #[Computed]
    public function isReviewOutcome(): bool
    {
        return $this->application->statusEnum() === ApplicationStatus::Closed
            && $this->application->latestJtictDecision()->first()?->decision === ApplicationDecision::Review;
    }

    /**
     * Salinan permohonan ini (termasuk yang telah dipadam; O8: satu salinan sahaja).
     */
    #[Computed]
    public function applicationCopy(): ?Application
    {
        return $this->application->copies()->withTrashed()->first();
    }

    /**
     * Permohonan asal bagi salinan ini.
     */
    #[Computed]
    public function copySource(): ?Application
    {
        return $this->application->copiedFromApplication;
    }

    /**
     * Semua syarat (O7, O8, Kaji Semula) disemak semula oleh ApplicationCopyService dalam transaksi.
     */
    public function copyApplication(ApplicationCopyService $service)
    {
        $this->authorize('copy', $this->application);

        try {
            $copy = $service->copy($this->application, Auth::user());
        } catch (AuthorizationException) {
            unset($this->applicationCopy);
            session()->flash('review_error', 'Permohonan ini tidak boleh disalin atau telah mempunyai salinan.');

            return null;
        }

        session()->flash('message', "Salinan {$copy->reference_number} telah dicipta sebagai Draf. Sila semak dan lengkapkan maklumat sebelum dihantar.");

        return $this->redirectRoute('application.edit', $copy->uuid);
    }

    #[Computed]
    public function officerCandidates(): Collection
    {
        return User::eligibleOfficersFor($this->application->agency_id);
    }

    public function openHandoverModal(string $role): void
    {
        $this->authorize('manageOfficers', $this->application);

        $this->resetErrorBag();
        $this->handoverRole = OfficerRole::from($role)->value;
        $this->newOfficerId = '';
        $this->effectiveDate = today()->toDateString();
        $this->endReason = OfficerEndReason::TransferOut->value;
        $this->handoverRemarks = '';
        $this->showHandoverModal = true;
    }

    public function closeHandoverModal(): void
    {
        $this->showHandoverModal = false;
        $this->resetErrorBag();
    }

    public function reassignOfficer(OfficerHandoverService $service): void
    {
        $this->authorize('manageOfficers', $this->application);

        $role = OfficerRole::from($this->handoverRole);
        $hasCurrent = $this->application->officers()->active()->role($role)->exists();

        $this->validate([
            'newOfficerId' => [
                $role === OfficerRole::Primary ? 'required' : 'nullable',
                Rule::in($this->officerCandidates->modelKeys()),
            ],
            'effectiveDate' => ['required', 'date', 'before_or_equal:today'],
            'endReason' => [$hasCurrent ? 'required' : 'nullable', Rule::enum(OfficerEndReason::class)],
            'handoverRemarks' => ['nullable', 'string', 'max:2000'],
        ], [
            'newOfficerId.required' => 'Sila pilih pegawai baharu.',
            'newOfficerId.in' => 'Pegawai baharu mestilah pengguna berdaftar dalam agensi yang sama.',
            'effectiveDate.required' => 'Tarikh berkuat kuasa wajib diisi.',
            'effectiveDate.before_or_equal' => 'Tarikh berkuat kuasa tidak boleh melebihi tarikh hari ini.',
            'endReason.required' => 'Sila pilih sebab pertukaran.',
        ]);

        $service->reassign(
            $this->application,
            $role,
            $this->newOfficerId ? $this->officerCandidates->find($this->newOfficerId) : null,
            Carbon::parse($this->effectiveDate),
            OfficerEndReason::tryFrom($this->endReason) ?? OfficerEndReason::Other,
            $this->handoverRemarks ?: null,
            Auth::user(),
        );

        unset($this->officerHistory);
        $this->showHandoverModal = false;

        session()->flash('message', "{$role->label()} berjaya dikemas kini. Urus Setia telah dimaklumkan.");
    }

    public function render()
    {
        return view('livewire.view-application')
            ->layout('layouts.app');
    }
}
