<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * KP2 (docs/audit/KP2-Tarikh-Dilaksanakan-dan-Tempoh-Kemas-Kini.md):
 * - meetings.progress_update_opens_at: Tarikh Buka Kemaskini Kemajuan Projek (K14); tarikh tutup ialah
 *   progress_update_deadline sedia ada.
 * - project_update_openings: pembukaan khas kemas kini bagi satu projek oleh Urus Setia, dengan catatan (K18).
 *   Append-only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('meetings', function (Blueprint $table): void {
            $table->date('progress_update_opens_at')->nullable()->after('submission_closes_at');
        });

        Schema::create('project_update_openings', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->date('open_until');
            $table->text('remarks');
            $table->foreignId('opened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->index(['project_id', 'open_until']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_update_openings');

        Schema::table('meetings', function (Blueprint $table): void {
            $table->dropColumn('progress_update_opens_at');
        });
    }
};
