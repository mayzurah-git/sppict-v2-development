# Laporan Pelaksanaan KP1 – Tempoh Projek SST dan Maklumat Kontrak
## SPPICT v2 · Penambahbaikan Modul Status Kemajuan Projek · 17/12/2026

**Rujukan:** `docs/audit/KP1-Tempoh-Projek-SST-dan-Kontrak.md` (keputusan K1–K10) dan K11 (medan tambahan aktiviti).
**Branch:** `feature/kemajuan-penambahbaikan`

---

## 1. Ringkasan

| Keputusan | Pelaksanaan |
|---|---|
| K1, K6: Tempoh Projek | Selepas SST: **Tarikh SST hingga Tarikh Tamat Kontrak**. Sebelum SST: dipaparkan sebagai "anggaran". |
| K2: Aktiviti pra-SST | Penyediaan Dokumen, Proses Perolehan dan SST **tidak tertakluk kepada had Tempoh Projek**. Pemberat tidak berubah. Ditanda "Pra-SST" pada skrin. |
| K3: Tarikh sasaran selepas SST | Diisi sebagai anggaran semasa Mulakan Pemantauan. Kemajuan dirancang dikira sejak awal. |
| K4, K5: Maklumat kontrak | Borang Tanda Siap SST meminta Tarikh Mula/Tamat Kontrak, Nama Syarikat dan Nilai Kontrak (wajib), serta No. Rujukan (pilihan). Tarikh siap SST menjadi Tarikh SST. |
| K7: Laporan Bulanan | Bermula dari **bulan Mulakan Pemantauan**. Bagi rekod v1: dari bulan rekod dipindahkan ke v2. |
| K8: Projek Berfasa | Satu SST/kontrak bagi seluruh projek. SST dalam fasa lain tidak meminta maklumat kontrak semula. |
| K9: Lanjutan masa (EOT) | Selepas SST, Tarikh Mula dikunci. Pindaan Tarikh Tamat turut mengemas kini Tarikh Tamat Kontrak, dan direkod dengan justifikasi. |
| K10: Rekod v1 | Tarikh SST v1 direkod, dan Tempoh Projek bagi projek masih berjalan bermula dari Tarikh SST. Pengimport dan skrip dev dikemas kini. |
| K11: Medan tambahan (pilihan) | **Proses Perolehan:** Tarikh Mula / Tutup Iklan. **Dokumen Kontrak:** Tarikh Duti Setem. **Latihan:** Tempat Latihan. |

---

## 2. Perubahan teknikal

**Migration** `2026_12_17_000001_add_sst_contract_and_activity_kind_columns`
- **`projects`:** lajur baharu `sst_date`, `contract_reference`, `contract_recorded_at` dan `contract_recorded_by`. Lajur sedia ada digunakan semula:

  | Lajur | Maksud |
  |---|---|
  | `start_date` / `end_date` | Tarikh Mula / Tamat Kontrak |
  | `contractor_name` | Nama Syarikat |
  | `actual_cost` | Nilai Kontrak |

- **`progress_template_activities.kind`** dan **`project_progress_activities.kind`:** jenis aktiviti (`TENDER_DOC`, `PROCUREMENT`, `SST`, `CONTRACT_DOC`, `TRAINING`), diisi daripada nama aktiviti sedia ada.
- **`project_progress_activities.details`** (JSON): medan tambahan K11.

**Kod**
- **`App\Enums\ActivityKind`:** aktiviti pra-SST dan medan tambahan bagi setiap jenis aktiviti.
- **`ProjectProgressService::completeActivity()`:**
  - maklumat kontrak semasa SST, kemudian tetapkan Tempoh Projek dan rekod dalam Sejarah Pindaan Jadual;
  - medan tambahan K11;
  - batal tanda SST mengembalikan Tempoh Projek kepada anggaran, dan maklumat kontrak dikekalkan sebagai nilai awal borang.
- **`ProjectMonitoringService`:** pengecualian pra-SST (K2), Tarikh Mula dikunci selepas SST, dan EOT (K9).
- **`Project::reportingStartDate()`:** bulan pertama laporan (K7), digunakan oleh `ProjectReportService` dan `ProjectClosureService`.
- **Halaman projek:**
  - bahagian **Maklumat Kontrak** (termasuk tempoh kontrak dikira automatik, contohnya "3 tahun", dan Tarikh Tandatangan Kontrak daripada aktiviti Dokumen Kontrak);
  - amaran apabila tarikh sasaran berada di luar Tempoh Projek;
  - borang kontrak dalam modal Tanda Siap SST.
- **Mulakan Pemantauan:** label "anggaran", penerangan Tempoh Projek, dan penanda Pra-SST.
- **Eksport Senarai Projek:** lajur baharu Tarikh SST, Tarikh Mula/Tamat Kontrak, Nama Syarikat dan Nilai Kontrak.
- **Pengimport v1:** jenis aktiviti, Tarikh SST, dan medan tambahan disimpan pada aktiviti. Butiran yang tiada aktiviti sepadan kekal dalam catatan.

---

## 3. Data dev (17/12/2026)

- **Sandaran:** `C:\Users\mayzurah\Backups\sppictv2-dev\20261217-sebelum-KP1\sppictv2_db.sql`.
- **Migration:** dijalankan, kemudian rollback dan migrate semula untuk mengesahkan `down()`.
- **Jenis aktiviti diisi:**
  - templat: 4 TENDER_DOC, 4 PROCUREMENT, 4 SST, 3 CONTRACT_DOC, 1 TRAINING;
  - aktiviti projek: 177 SST.
- **Skrip K10, daripada `sppict_v1_staging`:**

  | Perkara | Bilangan |
  |---|---|
  | Projek v1 disemak | 184 |
  | Tarikh SST diisi | 160 |
  | Projek Dalam Pelaksanaan yang Tempoh Projeknya kini bermula dari Tarikh SST | 25 |
  | Projek yang jadualnya telah dipinda di v2 (dilangkau) | 0 |
  | Aktiviti mendapat medan tambahan | 276 |
  | Catatan v1 dibersihkan daripada baris pendua | 167 |

- **Semakan contoh V1-310:**
  - Tarikh SST 06/08/2025;
  - kontrak 25/08/2025 hingga 25/06/2026 (10 bulan);
  - Tempoh Projek 06/08/2025 hingga 25/06/2026;
  - Tarikh Mula/Tutup Iklan dan Tarikh Duti Setem dipaparkan pada aktiviti.

---

## 4. Ujian

- **Baharu:** `ProjectSstContractTest`, 13 ujian merangkumi K1–K11.
- **Dikemas kini:**
  - `SppictV1ImportTest`: Tarikh SST dan medan tambahan;
  - `ProjectProgressTest` dan `ProjectClosureTest`: fixture Mulakan Pemantauan ditetapkan pada Januari 2027, mengikut K7.
- **Suite penuh:** **789 ujian lulus**.

---

## 5. Perkara untuk diketahui pengguna

1. **Projek v2 baharu:** Tempoh Projek dipaparkan sebagai anggaran sehingga SST ditanda siap. Selepas itu, ia ditetapkan oleh Tarikh SST dan Tarikh Tamat Kontrak.
2. **Tarikh sasaran di luar tempoh:** jika Tarikh Tamat Kontrak lebih awal daripada tarikh sasaran anggaran, halaman projek memaparkan amaran. Pegawai perlu Pinda Jadual.
3. **Membetulkan maklumat kontrak atau medan tambahan:** batalkan tanda siap aktiviti (dengan catatan), kemudian tanda semula. Corak ini sama seperti membetulkan tarikh siap.
4. **Projek Pembangunan Sistem dengan kontrak berbilang tahun** (contohnya termasuk jaminan): projek masih boleh dimohon tutup sebaik kemajuan mencapai 100%. Syarat "selepas tarikh tamat kontrak" hanya untuk Penyelenggaraan.
