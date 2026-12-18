# Laporan Pelaksanaan KP2 – Tarikh Dilaksanakan dan Tempoh Kemas Kini
## SPPICT v2 · Penambahbaikan Modul Status Kemajuan Projek · 17/12/2026

**Rujukan:** `docs/audit/KP2-Tarikh-Dilaksanakan-dan-Tempoh-Kemas-Kini.md` (keputusan K12–K18)
**Branch:** `feature/kemajuan-penambahbaikan`

---

## 1. Ringkasan

| Keputusan | Pelaksanaan |
|---|---|
| K12: Tarikh sasaran dibuang | **Mulakan Pemantauan / Pinda Struktur:** tiada lajur tarikh sasaran; hanya Tarikh Mula / Tamat Projek. **Pinda Jadual:** hanya Tempoh Projek. **Jadual aktiviti:** lajur "Tarikh Dilaksanakan"; status aktiviti Selesai / Belum Siap, tiada "Lewat". |
| K13: Dirancang ikut masa | Dirancang = hari berlalu dalam Tempoh Projek ÷ jumlah hari Tempoh Projek × 100 (0 sebelum mula, 100 pada / selepas tamat). Varians dan lampu mengikut I.5 sedia ada. Laporan Bulanan menggunakan asas yang sama pada tarikh penilaian. |
| K14: Tarikh Buka / Tutup | Borang Mesyuarat: medan wajib baharu **Tarikh buka kemaskini kemajuan projek**. "Tarikh status kemaskini kemajuan projek" menjadi tarikh tutup. E-mel makluman memaparkan "Tempoh Kemaskini Kemajuan Projek: dd/mm/yyyy hingga dd/mm/yyyy". Tempoh dibuka jika hari ini berada dalam tempoh mana-mana mesyuarat JTICT; tempoh yang bertindih dibenarkan. |
| K15: Dikunci di luar tempoh | Tanda Siap dan Batal Tanda Siap dikunci, di servis dan di skrin. Muat naik dokumen sokongan masih dibenarkan. |
| K16: Tarikh dilaksanakan | Tidak melebihi hari ini. Tarikh lampau dibenarkan. |
| K17: Laporan Bulanan | Kekal (hanya peratus dirancang mengikut K13) |
| K18: Pembukaan khas | Urus Setia membuka kemas kini bagi satu projek sehingga tarikh tertentu (maksimum 60 hari), dengan catatan wajib. Direkod dalam jadual `project_update_openings` (append-only). |

---

## 2. Perincian yang dilaksanakan (dokumen KP2 §5)

1. **Kemajuan dirancang sebelum SST** dikira daripada Tempoh Projek anggaran, supaya lampu berfungsi sejak awal. Selepas SST, tempoh sebenar (Tarikh SST hingga Tarikh Tamat Kontrak) digunakan.
2. **Tempoh bertindih:** kemas kini dibenarkan selagi mana-mana satu tempoh mesyuarat JTICT dibuka.
3. **Pembukaan khas:** sehingga tarikh yang ditetapkan oleh Urus Setia, maksimum 60 hari dari hari ini. Urus Setia boleh melanjutkan dengan pembukaan baharu.

**Perkara 1 hingga 3 ini memerlukan pengesahan pemilik.**

---

## 3. Perubahan teknikal

**Migration** `2026_12_17_000002_add_progress_update_window_columns`
- lajur `meetings.progress_update_opens_at`;
- jadual `project_update_openings`.

**Kod**

| Komponen | Perubahan |
|---|---|
| `App\Services\ProgressUpdateWindow` | Tempoh semasa, tempoh seterusnya, pembukaan khas, `ensureOpen()`, `openForProject()` |
| `ProgressCalculator` | `plannedByTime()`; `compute()` menerima Tempoh Projek |
| `ProjectMonitoringService` | Struktur tanpa tarikh sasaran; `amendSchedule()` hanya Tempoh Projek |
| `ProjectProgressService` | Tanda Siap / Batal Tanda Siap memerlukan tempoh dibuka |
| `ProjectPolicy::openProgressUpdate` | Urus Setia sahaja |
| Halaman projek | Notis tempoh kemas kini, butang Buka Kemas Kini Khas, dan butang Tanda Siap yang dikunci di luar tempoh |
| Borang dan e-mel mesyuarat | Tarikh Buka Kemaskini Kemajuan Projek |

---

## 4. Data dev (17/12/2026)

- **Sandaran:** `C:\Users\mayzurah\Backups\sppictv2-dev\20261217-sebelum-KP2\sppictv2_db.sql`.
- **Migration:** dijalankan, kemudian rollback dan migrate semula untuk mengesahkan `down()`.
- **Kemajuan dikira semula:** 31 projek aktif. Contoh V1-375: dirancang 15.12%, sebenar 65.00%, varians +49.88, Hijau.
- **Tindakan Urus Setia diperlukan.** Mesyuarat JTICT sedia ada (Bil. 1/2026, Bil. 5/2026) belum mempunyai Tarikh Buka Kemaskini, jadi tempoh kemas kini kini ditutup. Untuk ujian, Urus Setia perlu melakukan salah satu:
  - kemas kini mesyuarat JTICT dengan Tarikh Buka dan Tarikh Status Kemaskini yang meliputi hari ini; atau
  - menggunakan **Buka Kemas Kini Khas** pada projek tertentu.

---

## 5. Ujian

- **Ujian baharu / ditulis semula:**
  - `ProgressCalculatorTest`: asas masa;
  - `ProjectSstContractTest`: tempoh ditutup / dibuka, dan pembukaan khas;
  - `ProjectMonitoringTest`: tanpa tarikh sasaran;
  - `MeetingManagementTest`: Tarikh Buka.
- **Dikemas kini:**
  - `ProjectProgressTest`: nilai dirancang ikut masa;
  - `BankProjectTest`: Tempoh Projek v1;
  - `ProjectClosureTest`.
- **Suite penuh:** **792 ujian lulus**.

---

## 6. Tambahan 18/12/2026 (permintaan May)

- **Tarikh Buka lalai:** Tarikh Buka Kemaskini Kemajuan Projek diisi secara lalai dengan tarikh mesyuarat diwujudkan, dan Urus Setia boleh mengubahnya.
  - Migration `2026_12_18_000001_backfill_meeting_progress_update_opens_at` mengisi mesyuarat sedia ada yang masih kosong dengan tarikh rekod diwujudkan.
  - Rekod dilangkau jika tarikh itu selepas tarikh tutup.
  - Di dev: Bil. 5/2026 kini 06/10/2026 – 23/11/2026; Bil. 1/2026 kekal kosong.
- **K19 – dokumen tidak wajib bagi dua aktiviti:** Penyediaan Dokumen Tender / Sebut Harga dan Proses Perolehan hanya memerlukan tarikh dilaksanakan.
  - Dokumen masih boleh dimuat naik secara pilihan.
  - Snapshot templat (`requires_document`) tidak diubah; peraturan dikuatkuasakan melalui `ActivityKind::isDocumentExempt()`.
- **K20 – pembetulan tarikh aktiviti SPPICT v1:** aktiviti projek v1 yang ditanda siap semasa import boleh dibetulkan tarikhnya tanpa dokumen.
  - Caranya: Batal Tanda Siap, kemudian Tanda Siap semula.
  - Dikenal pasti apabila rekod sejarah pertama aktiviti itu ialah Batal Tanda Siap.
  - Aktiviti v1 yang belum pernah ditanda siap, dan aktiviti projek v2, kekal wajib dokumen.
  - Tanda Siap juga mengosongkan penanda "Anggaran (v1)", kerana tarikh kini dimasukkan oleh pegawai.
- **Kod:** `ProjectProgressActivity::documentRequired()` / `isLegacyCorrection()` digunakan dalam Tanda Siap, pemadaman dokumen dan paparan ("Tidak wajib").
- **Ujian:** 4 ujian baharu. Suite penuh **796 ujian lulus**.
- **Pengesahan (18/12/2026):** May telah menguji di dev dan bersetuju dengan tiga perincian §2:
  - kemajuan dirancang sebelum SST dikira daripada Tempoh Projek anggaran;
  - tempoh kemas kini bertindih dibenarkan;
  - pembukaan khas maksimum 60 hari.
