<?php

namespace App\Http\Controllers;

use App\Exports\ProjectListExport;
use App\Exports\ProjectSummaryExport;
use App\Models\Project;
use App\Services\ProjectQueryService;
use App\Services\ProjectSummaryService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

/**
 * SP5: eksport (keputusan pemilik 23/11/2026, audit SP0 L.9).
 *
 * - A: Senarai Projek ke Excel, mengikut penapis dan skop akses skrin Senarai Projek (ProjectPolicy@viewAny).
 * - C: Ringkasan Status Kemajuan Projek ke PDF / Excel, Urus Setia dan Pengurusan sahaja (viewStatistics).
 */
class ProjectExportController extends Controller
{
    public function list(Request $request, ProjectQueryService $query): Response
    {
        Gate::authorize('viewAny', Project::class);

        // Penapis lampu jadual (?jadual=GREEN|AMBER|RED) sama seperti skrin Pemantauan Projek.
        $projects = $query->list($request->user(), $request->only(['search', 'status', 'agency']) + ['schedule' => $request->query('jadual')])->get();

        Log::info("Eksport Senarai Projek ({$projects->count()} projek) oleh ID Pengguna {$request->user()->id}");

        return Excel::download(new ProjectListExport($projects), 'senarai-projek-' . today()->format('Ymd') . '.xlsx');
    }

    public function summaryPdf(Request $request, ProjectSummaryService $summaries): Response
    {
        Gate::authorize('viewStatistics', Project::class);

        $summary = $summaries->build($this->agencyFilter($request), $this->yearFilter($request));

        Log::info("Eksport Ringkasan Status Kemajuan (PDF" . ($summary['year'] ? ", tahun {$summary['year']}" : '') . ") oleh ID Pengguna {$request->user()->id}");

        return Pdf::loadView('exports.project-summary', ['summary' => $summary])
            ->setPaper('a4', 'landscape')
            ->download($this->summaryFilename($summary, 'pdf'));
    }

    public function summaryExcel(Request $request, ProjectSummaryService $summaries): Response
    {
        Gate::authorize('viewStatistics', Project::class);

        $summary = $summaries->build($this->agencyFilter($request), $this->yearFilter($request));

        Log::info("Eksport Ringkasan Status Kemajuan (Excel" . ($summary['year'] ? ", tahun {$summary['year']}" : '') . ") oleh ID Pengguna {$request->user()->id}");

        return Excel::download(new ProjectSummaryExport($summary), $this->summaryFilename($summary, 'xlsx'));
    }

    /** Penapis tahun Papan Pemuka Pengurusan (diluluskan 14/12/2026); kosong = semua tahun. */
    private function yearFilter(Request $request): ?int
    {
        $year = $request->query('year');

        return is_string($year) && preg_match('/^\d{4}$/', $year) ? (int) $year : null;
    }

    private function summaryFilename(array $summary, string $extension): string
    {
        return 'ringkasan-status-kemajuan-' . ($summary['year'] ? $summary['year'] . '-' : '') . $summary['date']->format('Ymd') . '.' . $extension;
    }

    private function agencyFilter(Request $request): ?int
    {
        $agency = $request->query('agency');

        return is_string($agency) && ctype_digit($agency) ? (int) $agency : null;
    }
}
