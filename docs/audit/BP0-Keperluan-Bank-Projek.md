# BP0 – Keperluan Bank Projek (Data SPPICT v1)
## SPPICT v2 · Draf untuk kelulusan pemilik

| Perkara | Butiran |
|---|---|
| Tarikh | 23/11/2026 |
| Status | **DRAF.** Tiada kod, migration atau pemindahan data dibuat. |
| Rujukan | `docs/rujukan-v1/sppict_v1_schema_only.sql` (skema pangkalan data v1), `docs/rujukan-v1/cth-projek-SPPICTv1.html` (contoh permohonan 310), laporan SP0 Bahagian L.4 dan I.13 |
| Keputusan pemilik setakat ini | (1) **Semua** permohonan v1 dipindahkan. (2) Projek tahun **2023–2026** yang belum selesai = **masih berjalan**. Projek tahun **2019–2022** = **rekod sejarah**, walaupun belum selesai dalam v1. (3) BP-1 hingga BP-9 diputuskan 23/11/2026 (Bahagian L). |

---

## A. Tujuan

1. **Rujukan:** Jabatan/Agensi dan Pengurusan boleh melihat semula permohonan dan kemajuan projek sejak SPPICT v1 mula digunakan (2019).
2. **Kesinambungan:** projek v1 yang masih berjalan (2023–2026) diteruskan pemantauannya dalam v2.
3. **Statistik:** data v1 menyumbang kepada papan pemuka Pengurusan, contohnya statistik permohonan 2019 hingga sekarang.

---

## B. Dapatan struktur SPPICT v1

Anggaran bilangan rekod diambil daripada nilai `AUTO_INCREMENT` dalam skema. Bilangan sebenar akan disahkan daripada data.

| Jadual v1 | Kandungan | Anggaran rekod |
|---|---|---|
| `permohonan_projek` | Permohonan: jabatan, nama projek, `tahun_projek`, objektif, skop, kos, tempoh (`bil_bulan`), sumber peruntukan, rujukan kelulusan jabatan (`kelulusan`), pegawai (nama, **No. KP**, telefon), fail kertas cadangan, status hantar / semak, pengesahan status kemajuan, pautan Kaji Semula (`id_permohonan_projek_kaji_semula`), didaftar oleh Urus Setia | ~409 |
| `perincian_projek` | Perincian kos: kategori projek, spesifikasi, unit, kos seunit, jumlah. **SST direkodkan sebagai satu baris perincian** (contoh: "SST 8%"). | ~3,004 |
| `kelulusan_projek` | Keputusan: peringkat (JTICT / JPICT), status (contoh "Setuju"), ulasan, maklumat JPICTNS (bil., tahun), tarikh kelulusan, tanda batal | ~237 |
| `mesyuarat`, `mesyuarat_permohonan`, `kategori_mesyuarat`, `minit_mesyuarat` | Mesyuarat (kategori, bil., tahun, tarikh) dan pautan satu permohonan kepada satu mesyuarat; fail minit | ~53 mesyuarat |
| `slide_pembentangan` | Nama fail slaid pembentangan | ~385 |
| `kemajuan_projek` | Satu rekod kemajuan bagi setiap permohonan, dengan jenis perolehan | ~197 |
| `jenis_perolehan`, `indikator` | 4 jenis perolehan; aktiviti berpemberat (`indikator`, `peratus`, **`peratus_v3`**, `susunan`) | 4 / ~42 |
| `indikator_detail` | Rekod aktiviti yang ditanda bagi setiap projek (tiada tarikh siap; hanya `date_create`) | ~1,421 |
| `indikator_penyediaan_dokumen`, `_perolehan`, `_sst`, `_kickoff`, `_dokumen_kontrak`, `_penghantaran`, `_uat`, `_pat`, `_fat`, `_latihan`, `_akuan` | **Tarikh dan butiran bagi setiap aktiviti**, contohnya tarikh mula/tutup iklan; tarikh SST, nama syarikat, kos projek (nilai kontrak), tarikh mula/tamat projek, tempoh kontrak; tarikh kickoff; tarikh tandatangan dan duti setem; tarikh UAT / PAT / FAT; tarikh dan tempat latihan; tarikh akuan siap | 8 – 221 setiap jadual |
| `jabatan`, `kategori_jabatan`, `kategori_projek` | Master data | 44 / 5 / 6 |
| `profil`, `profil_login`, `profil_perkhidmatan`, `jawatan`, `gred`, `skim`, `unit`, `tahap` | Pengguna v1 (No. KP, nama, telefon, e-mel, kata laluan) | ~105 |
| `indikator_old`, `indikator_bck`, `jenis_perolehan_old`, `jenis_perolehan_bck` | Salinan lama | — |

**Pemerhatian daripada contoh permohonan 310** (Pembangunan Aplikasi, JTICTNS Bil 1/2025):
- 10 aktiviti v1 bagi "Pembangunan Aplikasi Secara Luaran (Outsource)" **sama nama dan pemberat** dengan Templat D v2 (5, 10, 5, 5, 5, 30, 20, 10, 5, 5).
- Kemajuan dipaparkan sebagai satu peratus (80%), dan perincian tarikh bagi setiap aktiviti.
- Bahagian SST mengandungi nama syarikat, kos projek (nilai kontrak, berbeza daripada anggaran kos permohonan), tarikh mula / tamat projek dan tempoh kontrak.
- Keputusan JTICT direkodkan sebagai "Setuju", dengan ulasan panjang dan tarikh.

---

## C. Pilihan seni bina

| | **Pilihan 1: Jadual Bank Projek berasingan** | **Pilihan 2 (cadangan): Import ke jadual v2 sedia ada, ditanda `source = V1`** |
|---|---|---|
| Permohonan v1 | Jadual baharu `legacy_applications` dan `legacy_application_items` (baca sahaja) | Jadual `applications` dan `application_details`, dengan kolum baharu `source` (`V2` / `V1`) dan `legacy_id`. Status = Ditutup (CLOSED). |
| Keputusan | Teks dalam jadual legasi | `application_decisions` (keputusan JTICT terkini), supaya kelayakan "Lulus JTICT" dan statistik berfungsi tanpa kod khas |
| Kemajuan | `projects` (`source = V1`) | Sama: `projects` (`source = V1`), fasa dan aktiviti SP1–SP4 |
| Projek masih berjalan | Memerlukan mekanisme pegawai baharu kerana tiada permohonan v2 | **Fungsi sedia ada boleh digunakan:** Urus Setia melantik Pegawai Utama / Kedua melalui "Tukar Pegawai"; pegawai kemudian memantau seperti projek v2 |
| Skrin | Skrin Bank Projek berasingan (permohonan dan kemajuan) | Skrin permohonan dan projek sedia ada boleh membuka rekod v1 (dengan lencana "SPPICT v1"). Skrin Bank Projek menjadi senarai carian v1. |
| Statistik papan pemuka | Perlu digabungkan secara manual | Terus dikira, dengan penapis sumber |
| Risiko | Kod pendua bagi paparan | Rekod v1 mesti dikecualikan daripada aliran kerja v2 (semakan, Pra JTICT / JTICT, salin permohonan, nombor rujukan). Ini dikawal oleh status Ditutup dan semakan `source`. |

**Cadangan: Pilihan 2.** Projek v1 yang masih berjalan memerlukan pegawai, policy, jadual, laporan dan penutupan yang sama seperti v2. Pilihan 2 menggunakan semula semua fungsi SP1–SP5 tanpa membina sistem selari.

---

## D. Pemetaan data (berdasarkan Pilihan 2)

### D.1 Permohonan

| v1 | v2 | Catatan |
|---|---|---|
| `id_permohonan_projek` | `applications.legacy_id` (unik) | Kunci untuk import yang boleh diulang tanpa pendua |
| — | `reference_number` | Dijana: **`SPPICTv1/{tahun}/{id 4 digit}`**, contohnya `SPPICTv1/2025/0310`. Tidak bertembung dengan siri v2. |
| `id_jabatan` | `agency_id` | Melalui **jadual padanan jabatan v1 → agensi v2**, disahkan oleh Urus Setia (44 jabatan) |
| `nama_projek`, `objektif`, `skop` | `title`, `objectives`, `project_scope` | Teks v1 mungkin mengandungi HTML lama; akan dibersihkan (HTMLPurifier sedia ada) |
| `tahun_projek` | kolum baharu `legacy_year` | Digunakan sebagai **tahun** dalam statistik dan kriteria "masih berjalan" |
| `kos` | `estimated_cost`, `total_cost` | Kos v1 sudah termasuk baris SST jika ada |
| `bil_bulan` | `expected_duration_months` | Teks v1 (contoh "12 bulan") ditukar kepada nombor |
| `sumber_peruntukan` | medan teks, **disimpan seperti dimasukkan pengguna v1** (BP-8) | Tiada pemetaan kepada senarai v2 |
| `kelulusan` (rujukan kelulusan jabatan) | medan teks baharu `department_approval_reference` | |
| `kertas_cadangan`, `slide_pembentangan` | `application_documents` | Hanya jika fail dipindahkan (§G) |
| `id_permohonan_projek_kaji_semula` | `copied_from_application_id` | Pautan salinan Kaji Semula dikekalkan |
| `id_status_hantar`, `id_status_semak` | — | Hanya permohonan yang dihantar dipindahkan sebagai Ditutup. **Draf v1 diabaikan** (BP-5). |

### D.2 Perincian kos
`perincian_projek` dipetakan ke `application_details` (kategori melalui padanan `kategori_projek` → Kategori Projek v2). Baris "SST" kekal sebagai baris perincian seperti dalam v1; tiada pengiraan semula SST.

### D.3 Keputusan dan mesyuarat
- `kelulusan_projek` dipetakan ke `application_decisions`. Status v1 dipetakan kepada Lulus / Tidak Lulus / Kaji Semula (contoh "Setuju" = Lulus). Senarai status v1 (`status_kelulusan`, 4 nilai) perlu disahkan.
- Peringkat JPICT: tarikh kelulusan JPICT diisi ke `projects.jpict_approved_at`.
- Mesyuarat v1 disimpan sebagai **teks label** (contoh "JTICTNS Bil 1/2025") dan tarikh, tanpa mencipta rekod mesyuarat v2.

### D.4 Pegawai dan data peribadi
- **No. KP (`nokp_pegawai`, `id_create`, jadual `profil`) tidak dipindahkan.**
- Akaun pengguna v1 tidak dipindahkan. Pengguna v2 sedia ada digunakan.
- **BP-4:** pegawai v1 disimpan sebagai snapshot **nama, no. telefon dan e-mel** dalam `application_officers`, tanpa pautan akaun pengguna, dan bertanda "Pegawai SPPICT v1".
- `permohonan_projek` hanya menyimpan nama dan telefon pegawai. **E-mel** diambil daripada `profil_perkhidmatan` v1 dengan memadankan No. KP pegawai kepada `profil.nokp`. No. KP hanya digunakan untuk padanan semasa import dan tidak disimpan. Jika tiada padanan, e-mel dibiarkan kosong dan dilaporkan.

### D.5 Kemajuan
| v1 | v2 |
|---|---|
| `kemajuan_projek.id_jenis_perolehan` | `projects.progress_template_id`: jenis perolehan v1 dipetakan kepada Templat A–D |
| `indikator` (nama, pemberat) | Aktiviti templat, dipetakan **mengikut nama dan susunan**. Pemberat diambil daripada templat v2 (snapshot). |
| `indikator_detail` (aktiviti ditanda) | `project_progress_activities.is_completed = true` |
| Tarikh dalam jadual `indikator_*` | `actual_completion_date`. Contoh: Proses Perolehan = tarikh tutup iklan; SST = tarikh SST; Kickoff = tarikh kickoff; Dokumen Kontrak = tarikh tandatangan; Penghantaran = tarikh penghantaran selesai; UAT/PAT, FAT, Latihan, Akuan = tarikh masing-masing. |
| Penyediaan Dokumen (tiada tarikh dalam v1) | Tarikh `date_create` rekod v1 digunakan sebagai **anggaran** dan ditanda "anggaran" (BP-7) |
| SST: nama syarikat, kos projek | `projects.contractor_name`, `projects.actual_cost` (nilai kontrak) |
| SST: tarikh mula / tamat projek | `projects.start_date` / `end_date`. Bagi projek masih berjalan, ini menjadi **cadangan awal** Tarikh Mula / Tamat Projek. |
| `id_status_kemajuan_projek` / pengesahan | Projek disahkan selesai dalam v1 dipetakan kepada status **Selesai** |
| Latihan: tempat; Dokumen Kontrak: tarikh duti setem; Perolehan: tarikh mula iklan | Disimpan sebagai catatan aktiviti (tiada medan v2 khusus) |

**Perkara yang perlu disemak dengan data sebenar:**
- `indikator.peratus` lawan `peratus_v3`: v1 nampaknya mempunyai dua set pemberat. Perlu ditentukan set mana yang terpakai bagi setiap tahun projek.
- Contoh 310 memaparkan kemajuan 80% tetapi status UAT "Belum Selesai". Hubungan antara rekod `indikator_detail` dan tarikh aktiviti perlu disahkan.

---

## E. Klasifikasi projek (keputusan pemilik)

| Tahun projek (`tahun_projek`) | Keadaan dalam v1 | Status dalam v2 |
|---|---|---|
| 2019 – 2022 | Selesai atau belum selesai | **Rekod Sejarah** (baca sahaja). Tiada nilai dirancang; dipaparkan "Tiada data rancangan". |
| 2023 – 2026 | Selesai | **Selesai** (baca sahaja) |
| 2023 – 2026 | Belum selesai | **Masih Berjalan**, iaitu Dalam Pelaksanaan dalam v2 (§F) |
| Mana-mana tahun | Tiada keputusan Lulus (Tidak Lulus, Kaji Semula, belum diputuskan) | Permohonan sahaja, tiada rekod projek |

Peralihan projek "masih berjalan" mengikuti langkah dalam §F.

---

## F. Proses projek v1 yang masih berjalan

1. **Selepas import**, projek berstatus Dalam Pelaksanaan dan berlabel "Menunggu Pegawai v2". Ia disenaraikan kepada Urus Setia.
2. **Urus Setia melantik** Pegawai Utama / Kedua v2 melalui fungsi Tukar Pegawai sedia ada.
3. **Pegawai v2 melengkapkan jadual:**
   - Tarikh Mula / Tamat Projek, dengan cadangan awal daripada SST v1;
   - tarikh sasaran bagi aktiviti yang belum siap.
   Aktiviti yang telah siap dalam v1 kekal siap, dengan tarikh v1.
4. **Selepas jadual lengkap,** kemajuan dirancang, varians dan lampu dikira seperti projek v2. Laporan bulanan dan penutupan juga mengikut aliran v2.
5. **Sebelum jadual lengkap,** projek dipaparkan "Tiada data rancangan" dan tidak dikira sebagai lewat.

---

## G. Dokumen (kertas cadangan, slaid, minit)

v1 hanya menyimpan nama fail. Fail sebenar berada dalam pelayan v1.

**Pilihan:**
- (a) salin fail daripada pelayan v1 ke storan private v2, dan pautkan kepada permohonan;
- (b) tidak pindahkan fail; maklumat permohonan sahaja.

**Keputusan (BP-3): (b) maklumat permohonan sahaja.** Nama fail v1 tidak dipindahkan sebagai dokumen.

Jika Jabatan/Agensi memerlukan dokumen tertentu, **Urus Setia memuat naik dokumen itu secara manual** pada rekod permohonan v1. Fungsi ini disediakan dalam BP3:
- Urus Setia sahaja;
- PDF sahaja, mengikut peraturan dokumen sedia ada;
- setiap muat naik direkodkan dalam audit trail.

---

## H. Skrin dan akses

**1. Bank Projek** (menu baharu): senarai permohonan dan projek v1.
- **Carian:** nama projek, no. rujukan.
- **Penapis:** tahun, Jabatan/Agensi, kategori permohonan, jenis perolehan, keputusan, status projek, julat kos.
- **Eksport Excel.**

**2. Butiran:** halaman permohonan dan projek sedia ada dengan lencana "SPPICT v1":
- maklumat permohonan, perincian kos, keputusan dan ulasan, mesyuarat;
- kemajuan aktiviti, maklumat SST (syarikat, nilai kontrak), dokumen.

**3. Akses (ikut keputusan I.9):**
- pengguna biasa: Jabatan/Agensi sendiri (baca sahaja);
- Urus Setia dan Pengurusan: semua (baca sahaja);
- Superadmin: tiada akses;
- projek masih berjalan: pegawai v2 yang dilantik boleh mengemas kini (I.11).

**4. Rekod v1 dikecualikan** daripada fungsi berikut:
- senarai Semakan, Pra JTICT dan JTICT;
- Salin Permohonan;
- penjanaan nombor rujukan v2;
- notifikasi e-mel.

---

## I. Papan pemuka Pengurusan

- **Statistik permohonan mengikut tahun:** 2019 hingga sekarang. Tahun bagi rekod v1 ialah `tahun_projek`.
- **Penapis sumber:** Semua / SPPICT v1 / SPPICT v2 (lalai: Semua).
- **Statistik kos:** projek Lulus menggunakan kos permohonan v1, selaras dengan keputusan L.9 (d).
- **Status projek dan senarai lewat:** termasuk projek v1 yang masih berjalan selepas jadualnya lengkap. Rekod sejarah dikira dalam status "Rekod Sejarah".

---

## J. Proses import

1. **Salinan pangkalan data v1** dimuatkan ke pangkalan data perantaraan tempatan `sppict_v1_staging` (baca sahaja). Tiada sambungan terus ke pelayan v1 pengeluaran.
2. **Jadual padanan** disediakan dan disahkan oleh Urus Setia sebelum import:
   - jabatan → agensi;
   - kategori projek;
   - jenis perolehan → templat;
   - indikator → aktiviti templat;
   - status kelulusan → keputusan v2.
3. **Arahan `sppict:import-v1 --dry-run`:** semakan tanpa menulis. Laporan menyenaraikan:
   - bilangan rekod mengikut jenis;
   - rekod yang tidak dapat dipetakan;
   - aktiviti tanpa tarikh;
   - fail dokumen yang tiada.
4. **Arahan `sppict:import-v1`:**
   - ditulis dalam transaksi bagi setiap permohonan;
   - **boleh diulang** (`legacy_id` unik), iaitu rekod sedia ada dikemas kini dan bukan diduplikasi;
   - log import disimpan.
5. **Urutan:** pembangunan, kemudian UAT (sandaran dahulu), kemudian semakan sampel oleh pemilik, kemudian pengeluaran.

---

## K. Risiko

| # | Risiko | Mitigasi |
|---|---|---|
| 1 | No. KP dan data peribadi v1 terdedah | Tidak dipindahkan (§D.4). Fail rujukan v1 dalam `docs/rujukan-v1` dikecualikan daripada git. |
| 2 | Rekod v1 masuk ke aliran kerja v2 | Status Ditutup, kolum `source`, ujian bagi setiap senarai dan fungsi |
| 3 | Padanan jabatan atau indikator salah | Jadual padanan disahkan Urus Setia; laporan dry-run; import boleh diulang |
| 4 | Pemberat v1 berbeza mengikut versi (`peratus_v3`) | Pemberat projek diambil daripada templat v2; perbezaan dilaporkan |
| 5 | Tarikh v1 tidak lengkap, contohnya Penyediaan Dokumen tiada tarikh | Tanda "anggaran"; rekod sejarah tidak memerlukan nilai dirancang |
| 6 | Teks v1 mengandungi HTML atau aksara rosak (latin1) | Penukaran aksara ke utf8mb4 dan pembersihan HTMLPurifier semasa import; semakan sampel |
| 7 | Fail dokumen v1 hilang | Dilaporkan; permohonan tetap dipindahkan |
| 8 | Statistik bercampur v1/v2 | Penapis sumber pada papan pemuka |

---

## L. Keputusan diperlukan

Semua keputusan dibuat oleh pemilik pada 23/11/2026.

| # | Perkara | Keputusan |
|---|---|---|
| BP-1 | Seni bina | ✅ **Import ke jadual v2** dengan `source = V1` (Pilihan 2) |
| BP-2 | Salinan pangkalan data v1 (data penuh) | ✅ Disediakan oleh pemilik dalam `docs/rujukan-v1/`. Folder ini dikecualikan daripada git (BP-9) dan berada di luar `public/`, jadi tidak boleh dibuka melalui pelayar. |
| BP-3 | Dokumen v1 | ✅ **Maklumat permohonan sahaja.** Dokumen dimuat naik secara manual oleh Urus Setia jika diperlukan oleh Jabatan/Agensi (§G). |
| BP-4 | Maklumat pegawai v1 | ✅ **Nama, no. telefon dan e-mel.** No. KP tidak dipindahkan (§D.4). |
| BP-5 | Permohonan Draf v1 | ✅ Diabaikan |
| BP-6 | Tahun projek | ✅ Guna `tahun_projek` v1 |
| BP-7 | Penyediaan Dokumen tanpa tarikh | ✅ Tarikh rekod dicipta, bertanda anggaran |
| BP-8 | `sumber_peruntukan` v1 | ✅ Disimpan seperti dimasukkan pengguna v1 |
| BP-9 | Fail rujukan v1 | ✅ `docs/rujukan-v1/` ditambah ke `.gitignore` (23/11/2026) |

---

## M. Pelan pembangunan (selepas kelulusan)

| Fasa | Skop |
|---|---|
| **BP1** | Muat salinan v1 ke pangkalan data perantaraan. Laporan profil data: bilangan sebenar, nilai status, pemberat, kualiti tarikh. Jadual padanan untuk disahkan Urus Setia. |
| **BP2** | Migration (`source`, `legacy_id`, `legacy_year` dan medan tambahan). Arahan import dengan dry-run. Pemindahan permohonan, perincian, keputusan dan kemajuan. Ujian. |
| **BP3** | Skrin Bank Projek, lencana v1, pengecualian aliran kerja, aliran "Menunggu Pegawai v2" bagi projek masih berjalan, penapis sumber pada papan pemuka. |
| **BP4** | Muat naik dokumen manual oleh Urus Setia pada rekod v1 (BP-3). Import UAT dan semakan sampel oleh pemilik. Pengeluaran. |
