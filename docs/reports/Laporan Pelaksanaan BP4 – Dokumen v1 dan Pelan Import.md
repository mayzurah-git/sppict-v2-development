# Laporan Pelaksanaan BP4 – Dokumen v1 dan Pelan Import
## SPPICT v2 · Bank Projek · 24/11/2026

**Rujukan:** BP0 §G, §J, §M; keputusan BP-3.
**Branch:** `feature/bank-projek`

---

## 1. Ringkasan

BP4 mempunyai dua bahagian:

1. **Muat naik dokumen secara manual oleh Urus Setia pada rekod SPPICT v1 (BP-3).** Siap dan diuji.
2. **Import sebenar** di dev, kemudian UAT, kemudian pengeluaran. **Belum dijalankan**, kerana prasyarat di §3 belum lengkap. Langkah kerjanya disediakan di §4.

Tiada migration baharu dalam BP4.

---

## 2. Dokumen manual pada rekod v1 (BP0 §G)

**Peraturan**

| Perkara | Peraturan |
|---|---|
| Siapa | **Urus Setia sahaja**, pada rekod SPPICT v1 sahaja. Superadmin, Pengurusan dan pengguna biasa tidak dibenarkan. |
| Jenis dokumen | Kertas Cadangan, Slaid Pembentangan, Slaid Pembentangan JPICT, Dokumen Sokongan (contoh minit mesyuarat) |
| Format | **PDF sahaja**, maksimum 25 MB. Kandungan fail disemak (fail lain yang dinamakan semula kepada .pdf ditolak), sama seperti peraturan dokumen permohonan sedia ada. |
| Bilangan | Satu jenis boleh mempunyai beberapa dokumen. Tiada penggantian automatik. |
| Padam | Urus Setia sahaja, secara *soft delete* (rekod tidak dibuang dari pangkalan data). |
| Audit trail | Setiap muat naik dan padam direkodkan dalam Log Audit, bersama pengguna dan masa. |
| Siapa boleh membuka | Jabatan/Agensi pemilik dan Urus Setia. **Pengurusan tidak membuka dokumen rekod v1** (keputusan pemilik 24/11/2026); Pengurusan masih boleh membaca maklumat permohonan v1 dan melihat senarai nama dokumen. |
| Storan | Storan private yang sama dengan dokumen permohonan v2: `applications/{uuid}/documents`. |

**Paparan:** bahagian **Dokumen Sokongan** di halaman permohonan v1 memaparkan borang **Muat Naik Dokumen (Urus Setia)** dan butang **Padam**. Kedua-duanya dipaparkan kepada Urus Setia sahaja.

**Ujian:** 4 ujian baharu dalam `BankProjectTest`. Suite penuh: **725 ujian**. Satu ujian sedia ada, iaitu kata laluan sementara arahan cipta Superadmin, gagal secara rawak dan lulus apabila dijalankan semula; ia tiada kaitan dengan BP4.

---

## 3. Prasyarat import sebenar (belum lengkap)

| # | Prasyarat | Keadaan 24/11/2026 |
|---|---|---|
| 1 | Urus Setia mendaftar agensi v2 sebenar | Belum (dev 31 agensi ujian, UAT 2) |
| 2 | Lengkapkan `database/data/sppict-v1/01-jabatan-agensi.csv`: isi kod agensi v2 dalam `kod_agensi_v2_cadangan` dan tambah lajur **`disahkan`** = `YA` bagi setiap baris yang telah disemak | Belum (42 baris; tiada lajur `disahkan`) |
| 3 | Fail CSV ditutup dalam Excel sebelum import | Perlu dipastikan semasa import |
| 4 | Keputusan bagi amaran BP2: V1-294, V1-373, #117, #203, #204 | **Selesai** (diputuskan 24/11/2026; lihat §5) |

---

## 4. Langkah import (selepas prasyarat lengkap)

Setiap persekitaran mesti mempunyai **sandaran terlebih dahulu**. Arahan import boleh diulang kerana rekod yang sudah diimport dilangkau.

### 4.1 Dev (`sppictv2_db`)

1. Sandarkan pangkalan data (`mysqldump`).
2. Semak terlebih dahulu: `php artisan sppict:import-v1 --dry-run`. Pastikan tiada ralat padanan dan 0 gagal.
3. Import sebenar: `php artisan sppict:import-v1`. Arahan ini meminta pengesahan sandaran.
4. Semak laporan di `storage/app/private/import-v1/`.
5. Semakan sampel oleh pemilik: Bank Projek, beberapa permohonan dan projek, dan papan pemuka (penapis SPPICT v1).

### 4.2 UAT (`sppictv2_uat`)

1. Sandarkan pangkalan data dan kod UAT.
2. Kemas kini kod UAT kepada commit terkini (`git archive`, seperti kemas kini SP sebelum ini), bina aset, dan salin.
3. `php artisan migrate`. Dua migration baharu akan dijalankan: lajur import v1, dan Kategori Agensi.
4. Pastikan sambungan `sppict_v1` boleh mencapai `sppict_v1_staging`. Tetapan lalai menggunakan pelayan dan akaun yang sama; jika berbeza, guna `SPPICT_V1_DB_*` dalam `.env` UAT.
5. Ulang langkah 4.1 (2) hingga (5) di UAT.

### 4.3 Pengeluaran

1. Sandarkan pangkalan data dan kod pengeluaran.
2. Muatkan dump v1 ke pangkalan data perantaraan di pelayan pengeluaran (atau pelayan yang boleh dicapai), dan tetapkan `SPPICT_V1_DB_*`.
3. Deploy, `php artisan migrate`, kemudian ulang langkah 4.1 (2) hingga (5).
4. Selepas pemilik mengesahkan hasil import: **padam pangkalan data perantaraan dan fail dump v1**, kerana kedua-duanya mengandungi data peribadi (BP-9).

---

## 5. Keputusan amaran BP2 dan pembetulan paparan (24/11/2026)

**5.1 Keputusan bagi setiap amaran**

| Rekod | Isu | Keputusan pemilik | Pelaksanaan |
|---|---|---|---|
| V1-294 (MPPD, Sistem Sewaan) | Jenis Perolehan direkod Bermasa, tetapi semua aktiviti siap ialah aktiviti Tak Bermasa | Import sebagai **Pembekalan / Perkhidmatan Tak Bermasa** (Templat A) | Pembetulan khas `SppictV1Importer::TYPE_OVERRIDES`. Kesannya: 8 aktiviti dipaparkan siap, dan pembetulan dicatat dalam Catatan SPPICT v1. Dry-run data sebenar mengesahkan amaran bagi rekod ini sudah tiada. |
| V1-373 (MBS, APM) | Satu aktiviti direkod dua kali | Makluman sahaja | Rekod pendua diabaikan; tiada kesan. |
| #117 (JKSNS, 2021) | Tarikh keputusan Batal (06/04/2021) lebih awal daripada Setuju (17/08/2021) | **Kekalkan tarikh asal v1** | Tiada perubahan. Keputusan akhir tetap Dibatalkan (v1). |
| #203 (MPPD), #204 (UPEN) | Kos permohonan berbeza daripada jumlah item (−RM500.00; −RM927.30) | **Kekalkan kos permohonan** | Tiada perubahan pada import. Halaman permohonan memaparkan nota perbezaan (§5.2). |

**5.2 Pembetulan paparan kos v1.** SPPICT v1 tidak menyimpan jumlah kecil dan SST. Jadual perincian bagi rekod v1 kini dipaparkan seperti berikut:

| Baris | Paparan |
|---|---|
| Jumlah Kecil | Dikira daripada jumlah item (sebelum ini RM0.00) |
| SST | "Tiada data (v1)" (sebelum ini "Tidak dikenakan") |
| Label Jumlah Keseluruhan | "kos permohonan SPPICT v1" |
| Nota | Jika kos permohonan berbeza daripada jumlah item, nota dipaparkan bersama jumlah perbezaannya |

**Ujian:** `SppictV1ImportTest` ditambah dengan senario V1-294, dan `BankProjectTest` ditambah dengan ujian paparan kos.

---

## 6. Perkara untuk pengesahan pemilik

1. ~~Pengurusan boleh membuka dokumen yang dimuat naik pada rekod v1.~~ **Diputuskan 24/11/2026: Pengurusan tidak membuka dokumen rekod v1.** Dilaksanakan melalui `ApplicationPolicy@viewDocuments`.
2. **Satu jenis dokumen boleh mempunyai beberapa fail**, contohnya beberapa minit mesyuarat. Fail lama tidak diganti secara automatik; Urus Setia memadamnya sendiri jika perlu.
