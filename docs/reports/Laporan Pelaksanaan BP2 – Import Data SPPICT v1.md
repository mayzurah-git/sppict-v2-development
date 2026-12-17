# Laporan Pelaksanaan BP2 – Import Data SPPICT v1

**Tarikh:** 24/11/2026 · **Branch:** `feature/bank-projek` (dari `28f0574`, SP5) · **Status:** PASS (ujian automatik dan dry-run terhadap data v1 sebenar). **Import sebenar belum dijalankan.**

**Rujukan:** `docs/audit/BP0-Keperluan-Bank-Projek.md`, `docs/audit/BP1-Profil-Data-SPPICT-v1.md`, keputusan BP-1 hingga BP-17.

## 1. Skop

- Migration untuk menyimpan data v1 dalam jadual v2 (`source = V1`, keputusan BP-1).
- Pengimport `SppictV1Importer` dan arahan `php artisan sppict:import-v1` (dengan `--dry-run`).
- Pembersihan teks v1: aksara rosak, HTML, tempoh dalam teks bebas.
- Statistik papan pemuka mengenali rekod v1: tahun mesyuarat, kategori Batal dan Tiada Keputusan.
- Permohonan v1 tidak boleh disalin.

**Di luar skop BP2 (BP3):**
- skrin Bank Projek;
- lencana v1 dan paparan sejarah keputusan v1;
- penapis sumber pada papan pemuka;
- pemilihan Jenis Perolehan semasa Mulakan Pemantauan bagi projek v1 tanpa jenis perolehan.

## 2. Perubahan

| Fail | Perubahan |
|---|---|
| `database/migrations/2026_11_24_000001_add_sppict_v1_import_columns.php` | **Baharu.** `applications`: `source`, `legacy_id` (unik), `legacy_year`, `legacy_outcome`, `legacy_meeting`, `legacy_meeting_date`, `legacy_funding_source`; `applicant_id` menjadi nullable. `application_decisions.decided_by` menjadi nullable. Jadual baharu `legacy_application_decisions` (append-only). `projects.legacy_notes`. `project_progress_activities.completion_date_estimated`. `down()` ditolak jika data v1 telah diimport. |
| `config/database.php` | Sambungan `sppict_v1`: lalai pelayan dan akaun yang sama, pangkalan data `sppict_v1_staging`, `strict` = false (tarikh `0000-00-00`). Boleh diubah melalui `SPPICT_V1_DB_*` dalam `.env`. |
| `app/Services/LegacyImport/SppictV1Importer.php`, `ImportReport.php` | **Baharu.** Pengimport dan laporan |
| `app/Console/Commands/ImportSppictV1.php` | **Baharu.** `sppict:import-v1 [--dry-run] [--mappings=] [--connection=]`. Import sebenar meminta pengesahan bahawa sandaran telah dibuat. Laporan disimpan dalam `storage/app/private/import-v1/`. |
| `app/Support/LegacyText.php` | **Baharu.** `fix()` (aksara rosak), `toPlain()` (HTML kepada teks), `line()`, `months()` |
| `app/Models/LegacyApplicationDecision.php` | **Baharu.** Append-only. |
| `app/Models/Application.php` | `isLegacy()`, `scopeLegacy()`, `legacyDecisions()`, pemalar `LEGACY_OUTCOME_*` |
| `app/Models/Project.php`, `ProjectProgressActivity.php` | `legacy_notes`, `completion_date_estimated` |
| `app/Policies/ApplicationPolicy.php` | `copy`: rekod v1 tidak boleh disalin |
| `app/Services/DashboardStatisticsService.php` | Tahun v1 = `legacy_year` (BP-10). Kategori keputusan baharu: **Batal** (BP-11) dan **Tiada Keputusan**. |
| `database/data/sppict-v1/*.csv` | Jadual padanan (BP1) |
| `tests/Feature/SppictV1ImportTest.php` | **Baharu**, 13 ujian |
| `tests/Feature/ProjectDashboardTest.php` | Jangkaan kategori keputusan dikemas kini |

## 3. Peraturan import

| Perkara | Peraturan (keputusan) |
|---|---|
| Skop | Permohonan dihantar sahaja. Draf diabaikan (BP-5). |
| Rujukan | `SPPICTv1/{tahun}/{id 4 digit}`, contohnya `SPPICTv1/2025/0310` |
| Tahun | Tahun Mesyuarat JTICT (BP-10) |
| Agensi | Mengikut `01-jabatan-agensi.csv`, menggunakan baris dengan lajur `disahkan` = **YA** sahaja (BP-12). **Import sebenar ditolak** jika mana-mana jabatan yang mempunyai permohonan belum dipadankan, atau kodnya tiada dalam v2. |
| Teks | Aksara rosak dibaiki. Objektif dan skop dibersihkan (`RichText::clean`). Ulasan dan spesifikasi ditukar kepada teks biasa. Tempoh ditukar kepada bulan, termasuk perkataan seperti "Setahun". |
| Rujukan Kelulusan / Sumber Peruntukan | `kelulusan` v1 → Rujukan Kelulusan. `sumber_peruntukan` disimpan seperti asal (BP-8). |
| Perincian | Kategori dipetakan. Baris SST kekal sebagai baris perincian. Perbezaan jumlah dilaporkan. |
| Keputusan | Sejarah v1 penuh dalam `legacy_application_decisions`. Keputusan berkesan dalam `application_decisions`: Setuju → Lulus, Kaji Semula → Kaji Semula, Tidak Setuju → Tidak Lulus. **Batal → "Dibatalkan (v1)" tanpa keputusan v2** (BP-11). Tiada keputusan → "Tiada Keputusan". |
| Pegawai | Pegawai dalam permohonan, atau **pendaftar** jika tiada (BP-13): nama, telefon, e-mel dan jawatan (BP-4). Dilabel "Pegawai SPPICT v1" atau "Pendaftar SPPICT v1". **No. KP hanya digunakan untuk padanan dan tidak disimpan** (diuji). |
| Projek | **Lulus 2019–2022:** Rekod Sejarah. **Lulus 2023+:** Selesai jika disahkan dalam v1 (BP-16), atau Dalam Pelaksanaan. **Lulus 2023+ tanpa kemajuan:** tiada projek, iaitu Belum Dimulakan Pemantauan (BP-17). **Dibatalkan dengan rekod kemajuan:** Ditutup tanpa siap (BP-11). |
| Aktiviti | Satu fasa dengan semua aktiviti templat. Tanda siap mengikut rekod v1, dengan tarikh sebenar daripada jadual tarikh v1. Penyediaan Dokumen menggunakan tarikh rekod dicipta, **bertanda anggaran** (BP-7). Tiada tarikh sasaran. |
| Templat B / D | Akuan Siap Kerja (B) disimpan sebagai catatan projek (BP-14). UAT/PAT (D lama) dikira siap jika PAT atau UAT/PAT gabungan direkod; UAT sahaja dicatat (BP-15). |
| SST | Nama syarikat dan nilai kontrak disalin ke projek. Bagi projek Dalam Pelaksanaan, tarikh mula/tamat SST menjadi cadangan Tarikh Mula / Tamat Projek. |
| Catatan projek | Tarikh Akuan (B), tempat latihan, tarikh duti setem, tarikh mula iklan, tempoh kontrak |
| Ulang import | Permohonan dengan `legacy_id` sedia ada dilangkau, jadi tiada pendua. Setiap permohonan diimport dalam transaksi sendiri. |
| Audit trail | Dimatikan semasa import, supaya ribuan rekod audit tidak dijana. Laporan import menjadi rekod. |

## 4. Dry-run terhadap data v1 sebenar (24/11/2026)

Dijalankan dengan **padanan agensi sementara**: semua jabatan dipetakan ke agensi pembangunan `BTM`, kerana senarai agensi sebenar belum didaftarkan. Tiada data disimpan, dan `sppictv2_db` disahkan tidak berubah.

| Hasil | Bilangan |
|---|---|
| Permohonan diimport / gagal | **228 / 0** (59 Draf diabaikan) |
| Keputusan: Lulus / Kaji Semula / Dibatalkan / Tiada | 196 / 2 / 18 / 12 |
| Projek: Rekod Sejarah / Selesai / Dalam Pelaksanaan / Ditutup | **83 / 59 / 30 / 12** |
| Belum Dimulakan Pemantauan (BP-17) | 24 |
| Perincian / aktiviti projek | 2,086 / 1,383 |
| Pegawai daripada permohonan / daripada pendaftar | 119 / 109 |
| Teks dibaiki / tarikh anggaran | 108 / 173 |

**Amaran untuk semakan Urus Setia:**
- **V1-294 dan V1-373:** rekod aktiviti v1 milik jenis perolehan lain (9 rekod), mungkin kerana jenis perolehan ditukar dalam v1. Rekod itu diabaikan.
- **#117:** tarikh Batal lebih awal daripada tarikh Setuju (data v1).
- **#203, #204:** jumlah perincian berbeza sedikit daripada kos permohonan. Kos permohonan dikekalkan.
- 1 rekod kemajuan v1 tanpa permohonan diabaikan.

Klasifikasi sepadan dengan laporan BP1 (§2.4).

## 5. Ujian

`SppictV1ImportTest` (13 ujian), menggunakan pangkalan data v1 tiruan dengan 8 senario:
- **Prasyarat:** import ditolak jika padanan belum disahkan; kod agensi tidak wujud dilaporkan; dry-run tidak menyimpan apa-apa.
- **Permohonan:**
  - penanda v1, rujukan, tahun mesyuarat, mesyuarat, tempoh "2 tahun";
  - Rujukan Kelulusan dan sumber peruntukan;
  - aksara rosak dibaiki dan skrip dibuang;
  - perincian dan baris SST;
  - tidak boleh dikemas kini, dan tidak boleh disalin walaupun oleh pegawai aktif.
- **Keputusan (BP-11):** Lulus berkesan; Setuju → Batal menjadi Dibatalkan tanpa keputusan v2 dengan sejarah penuh; Kaji Semula; sejarah append-only.
- **Pegawai (BP-4, BP-13):** pegawai permohonan atau pendaftar, dengan e-mel dan jawatan. **No. KP tidak wujud dalam mana-mana jadual v2.**
- **Projek:** Rekod Sejarah, Dalam Pelaksanaan (SST sebagai cadangan jadual, catatan Akuan), Belum Dimulakan Pemantauan, Ditutup, permohonan sahaja, Selesai.
- **Aktiviti:** tarikh anggaran (BP-7), tarikh tutup iklan, peraturan UAT/PAT (BP-15), cache kemajuan.
- **Lain-lain:** ulang import tanpa pendua; statistik papan pemuka (tahun mesyuarat, Batal); senarai Belum Dimulakan Pemantauan; fungsi teks.

**Suite penuh:** 678/678 PASS. Satu amaran *risky* dalam `UserRoleManagementTest`, sedia ada.

## 6. Pangkalan data

- **Pembangunan:** migration dijalankan, dan rollback serta migrate semula diuji pada MySQL. Tiada data v1 diimport.
- **UAT dan pengeluaran:** belum.

## 7. Langkah sebelum import sebenar

1. **Urus Setia mendaftar agensi v2 sebenar** melalui Pengurusan Agensi (BP-12).
2. **Urus Setia melengkapkan `database/data/sppict-v1/01-jabatan-agensi.csv`.** Isi kod agensi v2 bagi setiap jabatan, dan **YA** dalam lajur `disahkan`. Fail ini kini dibuka dalam Excel; tutup dahulu selepas siap.
3. **BP3:** skrin Bank Projek dan paparan v1, supaya data dapat dilihat dengan betul selepas diimport.
4. **Import ke pembangunan:**
   - jalankan `php artisan sppict:import-v1 --dry-run`;
   - semak laporan;
   - jalankan `php artisan sppict:import-v1`;
   - semak sampel.
5. **UAT, kemudian pengeluaran:** sandaran dahulu, kemudian langkah yang sama.

## 8. Catatan untuk BP3

- **Mulakan Pemantauan bagi projek v1 tanpa Jenis Perolehan.** 24 projek BP-17 tiada rekod kemajuan v1, jadi tiada Jenis Perolehan dan tiada templat. Pegawai perlu boleh memilih Jenis Perolehan semasa Mulakan Pemantauan, khusus bagi rekod v1.
- **Paparan:**
  - "Direkodkan oleh: SPPICT v1" bagi keputusan tanpa perekod;
  - pemohon kosong;
  - label pegawai v1 / pendaftar v1;
  - tanda tarikh anggaran;
  - catatan projek v1;
  - sejarah keputusan v1 (termasuk Batal).
- **Papan pemuka:** penapis sumber (Semua / v1 / v2).
