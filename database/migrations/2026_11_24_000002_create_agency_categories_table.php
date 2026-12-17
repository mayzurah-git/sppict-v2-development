<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Tetapan Kategori Agensi (Superadmin). Sebelum ini kategori dikod keras dalam AgencyManagement::CATEGORY_OPTIONS.
 * agencies.category kekal menyimpan KOD kategori (tiada perubahan pada data agensi sedia ada).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agency_categories', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('code', 50)->unique();
            $table->string('name');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        $now = now();
        $categories = [
            ['SUK', 'Bahagian / Unit PSUKNS'],
            ['STATE_DEPT', 'Jabatan Negeri'],
            ['DISTRICT_OFFICE', 'Pejabat Daerah dan Tanah (PDT)'],
            ['PBT', 'Pihak Berkuasa Tempatan (PBT)'],
            ['BADAN_BERKANUN', 'Badan Berkanun'],
        ];

        foreach ($categories as $index => [$code, $name]) {
            DB::table('agency_categories')->insertOrIgnore([
                'uuid' => (string) Str::uuid(),
                'code' => $code,
                'name' => $name,
                'sort_order' => ($index + 1) * 10,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('agency_categories');
    }
};
