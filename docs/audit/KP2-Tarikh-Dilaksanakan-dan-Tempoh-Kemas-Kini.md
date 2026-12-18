# KP2 – Tarikh Dilaksanakan dan Tempoh Kemas Kini Kemajuan
## SPPICT v2 · Penambahbaikan Modul Status Kemajuan Projek · 17/12/2026

**Status:** keputusan K12 hingga K18 dipersetujui pemilik (17/12/2026). **Dibina 17/12/2026**; lihat `docs/reports/Laporan Pelaksanaan KP2 – Tarikh Dilaksanakan dan Tempoh Kemas Kini.md`.
**Branch:** `feature/kemajuan-penambahbaikan` (selepas KP1 di-commit)
**Sumber keperluan:** ujian pemilik bersama pengguna sistem semasa KP1.

---

## 1. Keperluan

1. Aktiviti status kemajuan hanya merekod **tarikh dilaksanakan** (tarikh sebenar), **bukan tarikh sasaran**, sama seperti amalan SPPICT v1.
2. Tarikh dilaksanakan **hanya boleh diisi semasa tempoh kemas kini kemajuan dibuka oleh Urus Setia**, mengikut kitaran mesyuarat JTICT.

---

## 2. Keadaan semasa

| Perkara | Sekarang |
|---|---|
| Tarikh pada aktiviti | **Tarikh sasaran** diisi semasa Mulakan Pemantauan atau Pinda Jadual; pilihan sejak 17/12/2026. **Tarikh siap sebenar** diisi semasa Tanda Siap. |
| Kegunaan tarikh sasaran | Kemajuan dirancang, varians, lampu Hijau/Kuning/Merah, senarai projek lewat dan papan pemuka Pengurusan (SP0 I.7, SP4 I.5) |
| Bila aktiviti dikemas kini | Bila-bila masa oleh Pegawai Utama / Kedua |
| Mesyuarat: "Tarikh Status Kemaskini Kemajuan Projek" | Satu tarikh (tarikh akhir). Kini digunakan hanya sebagai tarikh akhir Laporan Bulanan. Tiada tarikh buka. |

**Kesan utama:** tanpa tarikh sasaran, kemajuan dirancang tidak dapat dikira daripada aktiviti. K13 menetapkan asas baharu.

---

## 3. Keputusan pemilik (17/12/2026)

| # | Perkara | Keputusan |
|---|---|---|
| **K12** | Tarikh sasaran aktiviti | **Dibuang sepenuhnya.** Mulakan Pemantauan hanya meminta Tarikh Mula / Tamat Projek. |
| **K13** | Asas kemajuan dirancang dan lampu | **Ikut masa:** kemajuan dirancang = peratus masa yang telah berlalu dalam Tempoh Projek. Contohnya, 6 daripada 12 bulan memberi 50%; jika kemajuan sebenar 30%, varians −20 (Merah). Lampu dan senarai projek lewat kekal berfungsi. |
| **K14** | Cara tempoh kemas kini dibuka | Urus Setia menetapkan **Tarikh Buka** dan **Tarikh Tutup** kemas kini pada setiap mesyuarat JTICT. Tarikh Tutup ialah "Tarikh Status Kemaskini Kemajuan Projek" sedia ada. |
| **K15** | Apa yang dikunci di luar tempoh kemas kini | **Tanda Siap / Batal Tanda Siap dan tarikh dilaksanakan sahaja.** Muat naik dokumen dan maklumat lain masih dibenarkan. |
| **K16** | Tarikh dilaksanakan yang dibenarkan | Tidak melebihi hari ini. Tarikh lampau dibenarkan, kerana aktiviti mungkin siap sebelum tempoh kemas kini dibuka. |
| **K17** | Laporan Bulanan (SP3) | **Kekal seperti sekarang.** Laporan bagi setiap kitaran mesyuarat boleh dibincang sebagai fasa berasingan. |
| **K18** | Pembukaan khas di luar tempoh | **Dibenarkan:** Urus Setia membuka kemas kini bagi satu projek, dengan catatan (contohnya untuk pembetulan). |

---

## 4. Kesan pada fungsi lain

| Fungsi | Perubahan |
|---|---|
| KP1 | **Kekal:** Tarikh SST, maklumat kontrak semasa Tanda Siap SST, dan medan tambahan aktiviti. Tanda Siap SST juga tertakluk kepada tempoh kemas kini (K15). |
| Mulakan Pemantauan dan Pinda Struktur | Tiada lajur tarikh sasaran |
| Pinda Jadual | Hanya Tarikh Mula / Tamat Projek: anggaran sebelum SST, dan lanjutan masa (EOT) selepas SST |
| Pengiraan kemajuan (`ProgressCalculator`) | Dirancang = peratus masa berlalu dalam Tempoh Projek (K13). Varians dan lampu mengikut peraturan I.5 sedia ada. |
| Status aktiviti "Lewat" | Tidak lagi berdasarkan tarikh sasaran. Status aktiviti menjadi Selesai / Belum Siap. |
| Mesyuarat JTICT (Urus Setia) | Medan baharu **Tarikh Buka Kemaskini Kemajuan Projek**. Tarikh Status Kemaskini sedia ada menjadi tarikh tutup. E-mel makluman mesyuarat memaparkan kedua-dua tarikh. |
| Halaman projek | Status tempoh kemas kini (dibuka / ditutup, dan tarikhnya). Butang Tanda Siap hanya aktif dalam tempoh. Urus Setia boleh membuka kemas kini secara khas bagi satu projek, dengan catatan (K18). |
| Data sedia ada | Dev belum ada projek v2. Tarikh sasaran sedia ada (termasuk rekod v1) tidak lagi digunakan. Kemajuan dirancang dikira semula mengikut K13. |
| Rekod SPPICT v1 | Lebih selari dengan v1, yang hanya merekod tarikh dilaksanakan |

---

## 5. Perkara untuk diperincikan semasa pembinaan

Perkara berikut akan dicadangkan dalam laporan pelaksanaan untuk pengesahan pemilik:
- **K13 sebelum SST.** Tempoh Projek sebelum SST ialah anggaran. Kemajuan dirancang dikira daripada tempoh anggaran itu, atau dipaparkan "Tiada data rancangan" sehingga SST ditanda siap.
- **K14 tempoh bertindih.** Jika dua mesyuarat JTICT mempunyai tempoh kemas kini yang bertindih, kemas kini dibenarkan selagi mana-mana satu tempoh dibuka.
- **K18 tempoh pembukaan khas.** Contohnya hingga tarikh yang ditetapkan oleh Urus Setia, atau satu kemas kini sahaja.
