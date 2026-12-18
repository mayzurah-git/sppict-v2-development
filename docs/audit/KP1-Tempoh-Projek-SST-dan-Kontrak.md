# KP1 – Tempoh Projek Bermula dari Tarikh SST, dan Maklumat Kontrak
## SPPICT v2 · Penambahbaikan Modul Status Kemajuan Projek · 17/12/2026

**Status:** keputusan K1 hingga K10 dipersetujui pemilik (17/12/2026). K11 (medan tambahan pilihan: Tarikh Mula / Tutup Iklan, Tarikh Duti Setem, Tempat Latihan) ditambah atas keputusan pemilik pada hari yang sama. **Dibina 17/12/2026**; lihat `docs/reports/Laporan Pelaksanaan KP1 – Tempoh Projek SST dan Maklumat Kontrak.md`.
**Branch:** `feature/kemajuan-penambahbaikan`
**Sumber keperluan:** perbincangan pemilik bersama pengguna sistem.

---

## 1. Keperluan

Tempoh kemajuan projek perlu dikira **dari tarikh Surat Setuju Terima (SST)**, bukan dari aktiviti Penyediaan Dokumen Tender / Sebut Harga / Kelulusan. Maklumat kontrak juga perlu direkodkan.

---

## 2. Keadaan semasa

**Tempoh projek**
- Semasa **Mulakan Pemantauan** (selepas Lulus JTICT), pegawai mengisi Tarikh Mula dan Tarikh Tamat Projek, serta tarikh sasaran bagi semua aktiviti.
- Semua tarikh sasaran mesti berada dalam tempoh projek. Akibatnya, tempoh projek bermula dari aktiviti 1 (Penyediaan Dokumen).

**Tempoh projek (`planned_start_date` / `planned_end_date`) digunakan untuk:**

| Kegunaan | Kod |
|---|---|
| Had tarikh sasaran aktiviti | `ProjectMonitoringService` |
| Bulan pertama Laporan Bulanan | `ProjectReportService::availablePeriods()` |
| Kiraan laporan tertunggak semasa penutupan | `ProjectClosureService::missingReportCount()` |
| Syarat tutup Penyelenggaraan, iaitu selepas tarikh tamat | `ProjectClosureService` |
| Paparan, eksport Excel dan Ringkasan Status | `ProjectListExport`, `ProjectSummaryService` |

**Maklumat kontrak:** lajur `contractor_name`, `actual_cost`, `start_date` dan `end_date` wujud dalam jadual `projects`, tetapi hanya diisi oleh import SPPICT v1. Tiada medan maklumat kontrak untuk projek v2.

**Pemberat aktiviti sebelum SST** (Penyediaan Dokumen dan Proses Perolehan):

| Templat | Jenis | Pemberat pra-SST |
|---|---|---|
| A | Pembekalan / Perkhidmatan Tidak Bermasa | 15% |
| B | Pembekalan / Perkhidmatan Bermasa | 15% |
| C | Penyelenggaraan | 50% |
| D | Pembangunan Sistem / Aplikasi | 15% |

---

## 3. Aliran baharu

Projek dibahagikan kepada dua bahagian:

| Bahagian | Aktiviti | Tempoh |
|---|---|---|
| **Pra-SST** | Penyediaan Dokumen, Proses Perolehan, Surat Setuju Terima (SST) | Sebelum Tempoh Projek |
| **Tempoh Projek** | Mesyuarat Kickoff hingga aktiviti akhir | **Tarikh SST → Tarikh Tamat Kontrak** |

**Langkah-langkah**
1. **Mulakan Pemantauan** (seperti sekarang):
   - pegawai mengisi tarikh sasaran bagi aktiviti pra-SST, termasuk tarikh sasaran SST;
   - tarikh sasaran bagi aktiviti selepas SST diisi sebagai anggaran (K3).
2. **Tanda Siap aktiviti SST:**
   - borang yang sama meminta maklumat kontrak (K4, K5);
   - tarikh siap SST menjadi **Tarikh SST**.
3. **Tempoh Projek ditetapkan secara automatik**, iaitu Tarikh SST hingga Tarikh Tamat Kontrak (K1, K6). Tarikh sasaran bagi aktiviti selepas SST mesti berada dalam tempoh ini.
4. **Lanjutan masa (EOT):** pegawai mengemas kini Tarikh Tamat Kontrak dengan justifikasi. Perubahan itu direkod dalam Sejarah Pindaan Jadual (K9).

---

## 4. Keputusan pemilik (17/12/2026)

| # | Perkara | Keputusan |
|---|---|---|
| **K1** | Tarikh tamat Tempoh Projek | Sama dengan **Tarikh Tamat Kontrak** |
| **K2** | Aktiviti pra-SST dalam pengiraan kemajuan | **Kekal dengan pemberat sedia ada.** Tarikh sasarannya boleh sebelum Tarikh SST, iaitu dikecualikan daripada had Tempoh Projek. Templat tidak berubah. |
| **K3** | Tarikh sasaran aktiviti selepas SST semasa Mulakan Pemantauan | **Diisi sebagai anggaran**, kemudian dikemas kini selepas SST. Kemajuan dirancang dan lampu dikira sejak awal. |
| **K4** | Maklumat kontrak | **Wajib:** Tarikh Mula Kontrak, Tarikh Tamat Kontrak, Nama Syarikat, Nilai Kontrak (RM). **Pilihan:** No. Rujukan SST/Kontrak. **Tarikh SST** diambil daripada tarikh siap aktiviti SST. **Tarikh tandatangan kontrak** diambil daripada aktiviti "Dokumen Kontrak" (Templat B, C, D). |
| **K5** | Bila maklumat kontrak dimasukkan | **Semasa Tanda Siap aktiviti SST** (dokumen SST sudah wajib dimuat naik pada ketika itu) |
| **K6** | Tarikh mula Tempoh Projek | **Tarikh SST**, walaupun kontrak bermula kemudian |
| **K7** | Bulan pertama Laporan Bulanan | **Bulan Mulakan Pemantauan**, supaya kemajuan pra-SST turut dilaporkan |
| **K8** | Projek Berfasa (Templat D) | **Satu SST/kontrak** bagi seluruh projek |
| **K9** | Lanjutan masa (EOT) | **Dibenarkan**, dengan justifikasi dan sejarah |
| **K10** | Rekod SPPICT v1 | **Projek v1 yang masih berjalan:** maklumat kontrak diisi daripada SST v1 (syarikat, nilai, tarikh mula/tamat), dan Tarikh SST diambil daripada data v1. **Rekod sejarah dan rekod selesai:** dipaparkan sahaja. Rekod v1 di dev dikemas kini dengan skrip daripada `sppict_v1_staging`, tanpa import semula. |

---

## 5. Kesan pada fungsi lain

| Fungsi | Perubahan |
|---|---|
| Halaman projek | Bahagian **Maklumat Kontrak** baharu. Tempoh Projek dipaparkan sebagai Tarikh SST hingga Tarikh Tamat Kontrak. |
| Mulakan Pemantauan dan Pinda Struktur | Had tempoh tidak dikenakan pada aktiviti pra-SST. Tempoh sebelum SST ialah tempoh anggaran. |
| Pinda Jadual | Selepas SST: Tarikh Mula dikunci pada Tarikh SST, dan Tarikh Tamat mengikut Tarikh Tamat Kontrak. Lanjutan masa dibuat dengan justifikasi. |
| Laporan Bulanan | Bermula dari bulan Mulakan Pemantauan (K7) |
| Penutupan projek Penyelenggaraan | Selepas Tarikh Tamat Kontrak |
| Eksport Senarai Projek dan Ringkasan Status | Lajur baharu: Tarikh SST, Tarikh Mula/Tamat Kontrak, syarikat, nilai kontrak |
| Pengimport SPPICT v1 | Isi Tarikh SST dan maklumat kontrak (K10) |

**Data sedia ada:** dev belum ada projek v2, jadi tiada data v2 perlu ditukar.

---

## 6. Anggaran kerja

- **Satu migration:**
  - lajur baharu: Tarikh SST, No. Rujukan SST/Kontrak, dan penanda maklumat kontrak;
  - lajur sedia ada digunakan semula: `contractor_name`, `actual_cost`, `start_date`, `end_date`.
- **Kemas kini perkhidmatan:**
  - semakan tarikh sasaran;
  - Tanda Siap SST;
  - Pinda Jadual / EOT;
  - Laporan Bulanan;
  - penutupan;
  - eksport;
  - pengimport v1.
- **Kemas kini skrin:**
  - borang Tanda Siap SST;
  - halaman projek (Maklumat Kontrak);
  - modal Pinda Jadual.
- **Skrip** untuk mengemas kini rekod v1 di dev (K10).
- **Ujian baharu**, dan kemas kini ujian sedia ada.
