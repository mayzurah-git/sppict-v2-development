<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * KP1 (docs/audit/KP1-Tempoh-Projek-SST-dan-Kontrak.md): Tempoh Projek bermula dari Tarikh SST, maklumat kontrak,
 * jenis aktiviti dan maklumat tambahan aktiviti (K11).
 *
 * - projects: sst_date, contract_reference, contract_recorded_at/by. Lajur sedia ada digunakan semula:
 *   start_date / end_date = Tarikh Mula / Tamat Kontrak, contractor_name = Nama Syarikat, actual_cost = Nilai Kontrak.
 * - progress_template_activities.kind dan project_progress_activities.kind (snapshot): TENDER_DOC, PROCUREMENT, SST,
 *   CONTRACT_DOC, TRAINING; diisi daripada nama aktiviti sedia ada.
 * - project_progress_activities.details (JSON): Tarikh Mula / Tutup Iklan, Tarikh Duti Setem, Tempat Latihan.
 */
return new class extends Migration
{
    /** Corak nama aktiviti => jenis (ikut templat A–D v1). */
    private const KINDS = [
        'Penyediaan Dokumen%' => 'TENDER_DOC',
        'Proses Perolehan%' => 'PROCUREMENT',
        'Surat Setuju Terima%' => 'SST',
        'Dokumen Kontrak%' => 'CONTRACT_DOC',
        'Latihan%' => 'TRAINING',
    ];

    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            $table->date('sst_date')->nullable()->after('end_date');
            $table->string('contract_reference', 100)->nullable()->after('sst_date');
            $table->timestamp('contract_recorded_at')->nullable()->after('contract_reference');
            $table->foreignId('contract_recorded_by')->nullable()->after('contract_recorded_at')->constrained('users')->nullOnDelete();
        });

        Schema::table('progress_template_activities', function (Blueprint $table): void {
            $table->string('kind', 30)->nullable()->after('name');
        });

        Schema::table('project_progress_activities', function (Blueprint $table): void {
            $table->string('kind', 30)->nullable()->after('name');
            $table->json('details')->nullable()->after('actual_completion_date');
        });

        // Isi jenis aktiviti (kemas kini terus; templat yang digunakan dilindungi daripada perubahan melalui model).
        foreach (self::KINDS as $pattern => $kind) {
            DB::table('progress_template_activities')->whereNull('kind')->where('name', 'like', $pattern)->update(['kind' => $kind]);
            DB::table('project_progress_activities')->whereNull('kind')->where('name', 'like', $pattern)->update(['kind' => $kind]);
        }
    }

    public function down(): void
    {
        Schema::table('project_progress_activities', function (Blueprint $table): void {
            $table->dropColumn(['kind', 'details']);
        });

        Schema::table('progress_template_activities', function (Blueprint $table): void {
            $table->dropColumn('kind');
        });

        Schema::table('projects', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('contract_recorded_by');
            $table->dropColumn(['sst_date', 'contract_reference', 'contract_recorded_at']);
        });
    }
};
