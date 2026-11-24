# Laporan Pelaksanaan BP3 – Skrin Bank Projek
## SPPICT v2 · Bank Projek (rekod SPPICT v1) · 24/11/2026

**Rujukan:** BP0 §F, §H, §I dan §M; keputusan BP-1 hingga BP-17.
**Branch:** `feature/bank-projek`

---

## 1. Ringkasan

BP3 menyediakan perkara berikut:

- **Skrin Bank Projek** untuk rekod SPPICT v1, dengan carian, penapis dan eksport Excel.
- **Paparan rekod v1** pada halaman permohonan dan halaman projek.
- **Aliran projek v1 yang masih berjalan:**
  - label "Menunggu Pegawai v2";
  - pegawai v2 melengkapkan jadual;
  - pegawai v2 memilih Jenis Perolehan bagi 24 projek tanpa rekod kemajuan v1 (BP-17).
- **Pengecualian v1** daripada senarai permohonan v2.
- **Penapis sumber** (Semua / SPPICT v1 / SPPICT v2) pada papan pemuka Pengurusan.

Tiada migration baharu dalam BP3.

---

## 2. Skrin Bank Projek (BP0 §H.1)

**Laluan dan menu**
- Laluan: `/bank-projek`.
- Menu "Projek" ("Kemajuan Projek" bagi pengguna biasa) kini menjadi dropdown dengan dua pilihan: **Pemantauan Projek** dan **Bank Projek**.

**Carian dan penapis**

| Jenis | Butiran |
|---|---|
| Carian | No. Rujukan, Nama Projek, rujukan projek v1 (V1-nnn) |
| Tahun | Tahun Mesyuarat JTICT (BP-10) |
| Jabatan/Agensi | Urus Setia dan Pengurusan sahaja |
| Jenis Perolehan | Termasuk pilihan "Tidak dinyatakan" |
| Keputusan | Lulus, Tidak Lulus, Kaji Semula, Dibatalkan (v1), Tiada Keputusan |
| Status Projek | Rekod Sejarah, Selesai, Dalam Pelaksanaan, Menunggu Pengesahan Penutupan, Ditutup, Belum Dimulakan Pemantauan, Tiada Projek (permohonan sahaja) |
| Julat Kos | Kos minimum dan maksimum (RM) |

**Eksport Excel**
- Mengikut penapis dan skop yang sama dengan skrin.
- Tiada data peribadi pegawai dieksport.

**Akses (BP0 §H.3)**

| Peranan | Akses |
|---|---|
| Pengguna biasa | Rekod agensi sendiri |
| Urus Setia | Semua rekod |
| Pengurusan | Semua rekod. Pengurusan kini boleh membuka halaman permohonan v1 (baca sahaja); halaman permohonan v2 masih tertutup kepada Pengurusan seperti sebelum ini. |
| Superadmin | Tiada akses (I.9) |

Kategori "Kategori Permohonan" dalam BP0 §H.1 tidak disediakan sebagai penapis, kerana rekod v1 tiada kategori permohonan.

---

## 3. Paparan rekod v1

**Halaman permohonan**
- Lencana **SPPICT v1**.
- Panel maklumat v1: tahun, mesyuarat v1 dan tarikh, sumber peruntukan, dan keputusan akhir (Dibatalkan / Tiada Keputusan).
- "Didaftarkan oleh: SPPICT v1".
- Pegawai v1 dilabel "Pegawai SPPICT v1" atau "Pendaftar SPPICT v1" (BP-13).
- Keputusan yang diimport memaparkan "Direkodkan oleh: SPPICT v1".
- Bahagian baharu **Sejarah Keputusan SPPICT v1**, iaitu semua keputusan asal termasuk "Batal".
- Dokumen: "Dokumen SPPICT v1 tidak dipindahkan. Hubungi Urus Setia jika dokumen diperlukan." (BP-3).
- Butang kembali ke Bank Projek.

**Halaman projek**
- Maklumat SST v1: syarikat, nilai kontrak dan tempoh kontrak.
- **Catatan SPPICT v1** (`legacy_notes`), contohnya tarikh Akuan Siap Kerja (BP-14) dan tempoh kontrak.
- Tarikh siap anggaran ditanda **"Anggaran (v1)"** (BP-7).
- "Dimulakan oleh: SPPICT v1".
- Senarai Pemantauan Projek memaparkan lencana SPPICT v1.

---

## 4. Projek v1 yang masih berjalan (BP0 §F)

**4.1 Menunggu Pegawai v2.** Pegawai dalam rekod v1 tiada akaun SPPICT v2. Oleh itu, rekod v1 yang Lulus dan masih aktif dilabel **Menunggu Pegawai v2** di beberapa tempat:
- halaman permohonan;
- halaman projek;
- senarai Pemantauan Projek;
- kad "perlu lantikan pegawai" di papan pemuka Urus Setia.

Kad papan pemuka Urus Setia hanya menyenaraikan rekod v1 yang Lulus dan:
- belum dipantau (24); atau
- projeknya Dalam Pelaksanaan / Menunggu Pengesahan Penutupan (30).

Rekod sejarah, rekod selesai dan rekod yang tidak lulus tidak disenaraikan.

**4.2 Urus Setia melantik pegawai.** Lantikan dibuat melalui fungsi **Kemaskini Pegawai** sedia ada. E-mel tidak dihantar kepada pegawai v1, kerana pegawai itu tiada akaun.

**4.3 Lengkapkan Jadual.** Pegawai v2 menggunakan **Pinda Jadual**. Bagi projek v1 yang jadualnya belum lengkap:
- tajuk modal ialah "Lengkapkan Jadual Projek (SPPICT v1)";
- justifikasi diisi awal.

Peraturan tarikh sasaran:
- **Aktiviti yang telah siap dalam v1 dan dibiarkan kosong** menggunakan **tarikh siap v1** sebagai tarikh sasaran.
- Aktiviti ini **tidak tertakluk kepada tempoh projek**, kerana aktiviti perolehan biasanya berlaku sebelum tarikh mula SST.
- **Aktiviti yang belum siap** wajib diberi tarikh sasaran dalam tempoh projek, seperti projek v2.

Sebelum jadual lengkap, kemajuan dirancang tidak dikira ("Tiada data rancangan") dan projek tidak dikira lewat (§F.5).

**4.4 Belum Dimulakan Pemantauan (BP-17, 24 rekod).** Selepas Pegawai Utama v2 dilantik, pegawai itu memulakan pemantauan seperti biasa. Jika permohonan v1 tiada Jenis Perolehan:
- borang memaparkan pilihan **Jenis Perolehan**, terhad kepada jenis yang mempunyai templat aktif;
- pilihan itu menentukan templat;
- pilihan itu disimpan pada permohonan (direkodkan dalam audit trail).

---

## 5. Pengecualian (BP0 §H.4)

| Fungsi | Keadaan |
|---|---|
| Semakan, Pra JTICT, JTICT | Dikecualikan secara automatik, kerana semua rekod v1 berstatus Ditutup |
| Senarai permohonan Urus Setia | Rekod v1 tidak dipaparkan; rujuk Bank Projek |
| Salin Permohonan | Disekat (BP2) |
| Nombor rujukan v2 | Tidak terjejas. Rujukan v1 menggunakan awalan `SPPICTv1/`, manakala penjana v2 menggunakan `SPPICT/TTTT/`. |
| E-mel | Pengimport tidak menghantar e-mel. Pegawai v1 tiada akaun, jadi tidak menerima e-mel. |

Senarai Permohonan pengguna biasa memaparkan rekod v1 hanya selepas pengguna itu dilantik sebagai pegawai rekod tersebut.

---

## 6. Papan pemuka Pengurusan (BP0 §I)

- Butang **Semua / SPPICT v1 / SPPICT v2** (lalai: Semua) di sebelah penapis tahun.
- Penapis ini terpakai pada:
  - angka utama;
  - statistik permohonan;
  - kos projek Lulus;
  - status projek;
  - ringkasan agensi;
  - senarai projek lewat.
- Menukar sumber menetapkan semula penapis tahun.

---

## 7. Pengesahan

**7.1 Ujian automatik**
- `BankProjectTest`: 14 ujian.
- `PreJtictDecisionTest`: senarai kaedah awam yang dibenarkan dikemas kini dengan `legacyDecisionHistory` (baca sahaja).
- Suite penuh: **719 ujian lulus**. Satu amaran *risky* sedia ada kekal.

**7.2 Data v1 sebenar.** Import dijalankan dalam satu transaksi yang di-rollback, menggunakan padanan ujian sementara. Pangkalan data dev disahkan tidak berubah.

| Penapis | Bilangan |
|---|---|
| Semua rekod | 228 |
| Lulus / Kaji Semula / Dibatalkan / Tiada Keputusan | 196 / 2 / 18 / 12 |
| Rekod Sejarah / Selesai / Dalam Pelaksanaan / Ditutup | 83 / 59 / 30 / 12 |
| Belum Dimulakan Pemantauan / Tiada Projek | 24 / 20 |
| Jenis Perolehan tidak dinyatakan | 51 |
| Perlu lantikan pegawai v2 | 54 |

---

## 8. Perkara untuk pengesahan pemilik

1. **Tarikh sasaran aktiviti siap v1:** guna tarikh siap v1 dan kecualikan daripada semakan tempoh projek (§4.3).
2. **Pengurusan membuka halaman permohonan v1** (baca sahaja), selaras dengan BP0 §H.3.
3. **Senarai permohonan Urus Setia** tidak memaparkan rekod v1.
4. **Kategori Permohonan:** tiada penapis, kerana v1 tiada data ini.

---

## 9. Seterusnya (BP4)

- Muat naik dokumen secara manual oleh Urus Setia pada rekod v1 (BP-3).
- Import sebenar di dev, kemudian UAT, kemudian pengeluaran:
  - setiap satu dengan sandaran terlebih dahulu;
  - selepas agensi v2 sebenar didaftarkan dan `01-jabatan-agensi.csv` disahkan.
- Semakan sampel oleh pemilik.
