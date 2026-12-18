<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * KP2: Tarikh Buka Kemaskini Kemajuan Projek secara lalai = tarikh mesyuarat diwujudkan.
 * Isi hanya rekod sedia ada yang masih kosong; nilai yang telah ditetapkan Urus Setia tidak disentuh.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('meetings')
            ->whereNull('progress_update_opens_at')
            ->whereNotNull('created_at')
            ->orderBy('id')
            ->each(function ($meeting) {
                $opens = substr((string) $meeting->created_at, 0, 10);

                // Jangan isi jika tarikh diwujudkan selepas tarikh tutup (tempoh tidak sah) — biar Urus Setia tetapkan.
                if ($meeting->progress_update_deadline !== null && $opens > substr((string) $meeting->progress_update_deadline, 0, 10)) {
                    return;
                }

                DB::table('meetings')->where('id', $meeting->id)->update(['progress_update_opens_at' => $opens]);
            });
    }

    public function down(): void
    {
        // Tiada pemulihan: nilai yang diisi kekal sah dan boleh diubah oleh Urus Setia.
    }
};
