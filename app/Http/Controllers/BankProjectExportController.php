<?php

namespace App\Http\Controllers;

use App\Exports\BankProjectExport;
use App\Models\Project;
use App\Services\BankProjectQueryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

/**
 * BP3: eksport Bank Projek ke Excel (skop dan penapis sama dengan skrin; ProjectPolicy@viewAny).
 */
class BankProjectExportController extends Controller
{
    public function __invoke(Request $request, BankProjectQueryService $query): Response
    {
        Gate::authorize('viewAny', Project::class);

        $applications = $query->list($request->user(), $request->only(BankProjectQueryService::FILTERS))->get();

        Log::info("Eksport Bank Projek ({$applications->count()} rekod) oleh ID Pengguna {$request->user()->id}");

        return Excel::download(new BankProjectExport($applications), 'bank-projek-' . today()->format('Ymd') . '.xlsx');
    }
}
