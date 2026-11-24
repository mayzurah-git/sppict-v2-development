<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * BP2 (Bank Projek): kolum untuk data SPPICT v1 yang diimport ke jadual v2 (keputusan BP-1, Pilihan 2).
 *
 * - applications.source V2 / V1, legacy_id (ID v1, unik: import boleh diulang tanpa pendua), legacy_year
 *   (Tahun Mesyuarat JTICT, BP-10), legacy_outcome (CANCELLED = "Dibatalkan (v1)" BP-11; NO_DECISION),
 *   mesyuarat v1 sebagai teks, sumber peruntukan v1 (BP-8).
 * - applications.applicant_id dan application_decisions.decided_by menjadi nullable: rekod v1 tiada pengguna
 *   v2 yang setara (akaun v1 tidak dipindahkan).
 * - legacy_application_decisions: sejarah keputusan v1 seperti asal (termasuk "Batal"), append-only.
 * - projects.legacy_notes (BP-14 dsb.), project_progress_activities.completion_date_estimated (BP-7).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table): void {
            $table->foreignId('applicant_id')->nullable()->change();
        });

        Schema::table('applications', function (Blueprint $table): void {
            $table->string('source', 10)->default('V2')->after('status')->index();
            $table->unsignedInteger('legacy_id')->nullable()->unique()->after('source');
            $table->unsignedSmallInteger('legacy_year')->nullable()->after('legacy_id');
            $table->string('legacy_outcome', 20)->nullable()->after('legacy_year');
            $table->string('legacy_meeting', 150)->nullable()->after('legacy_outcome');
            $table->date('legacy_meeting_date')->nullable()->after('legacy_meeting');
            $table->string('legacy_funding_source', 255)->nullable()->after('legacy_meeting_date');
        });

        Schema::table('application_decisions', function (Blueprint $table): void {
            $table->foreignId('decided_by')->nullable()->change();
        });

        Schema::create('legacy_application_decisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('application_id')->constrained('applications')->restrictOnDelete();
            $table->unsignedSmallInteger('sequence');
            $table->string('stage', 20);              // JTICTNS | JPICTNS
            $table->string('status', 30);             // Setuju | Tidak Setuju | Kaji Semula | Batal | -
            $table->boolean('cancelled_flag')->default(false);   // id_batal v1
            $table->text('remarks')->nullable();
            $table->date('decision_date')->nullable();
            $table->unsignedInteger('legacy_id')->unique();       // id_kelulusan_projek v1
            $table->timestamp('created_at')->nullable();

            $table->index(['application_id', 'sequence']);
        });

        Schema::table('projects', function (Blueprint $table): void {
            $table->text('legacy_notes')->nullable()->after('legacy_reference');
        });

        Schema::table('project_progress_activities', function (Blueprint $table): void {
            $table->boolean('completion_date_estimated')->default(false)->after('actual_completion_date');
        });
    }

    public function down(): void
    {
        if (DB::table('applications')->where('source', 'V1')->exists()) {
            throw new RuntimeException('Data SPPICT v1 telah diimport. Rollback automatik tidak dibenarkan; buang data v1 secara terkawal dahulu.');
        }

        Schema::table('project_progress_activities', fn (Blueprint $table) => $table->dropColumn('completion_date_estimated'));
        Schema::table('projects', fn (Blueprint $table) => $table->dropColumn('legacy_notes'));
        Schema::dropIfExists('legacy_application_decisions');

        Schema::table('application_decisions', function (Blueprint $table): void {
            $table->foreignId('decided_by')->nullable(false)->change();
        });

        Schema::table('applications', function (Blueprint $table): void {
            $table->dropUnique(['legacy_id']);
            $table->dropIndex(['source']);
            $table->dropColumn(['source', 'legacy_id', 'legacy_year', 'legacy_outcome', 'legacy_meeting', 'legacy_meeting_date', 'legacy_funding_source']);
        });

        Schema::table('applications', function (Blueprint $table): void {
            $table->foreignId('applicant_id')->nullable(false)->change();
        });
    }
};
