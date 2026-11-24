# BP1 – Profil Data SPPICT v1 dan Jadual Padanan

| Perkara | Butiran |
|---|---|
| Tarikh | 23/11/2026 |
| Status | Selesai. Untuk semakan dan keputusan pemilik sebelum BP2. |
| Sumber | Salinan penuh `sppict_db` (fail `docs/rujukan-v1/sppict_v1_db.sql`), dimuatkan ke pangkalan data tempatan **`sppict_v1_staging`** |
| Perubahan pada v2 | **Tiada.** `sppictv2_db` dan `sppictv2_uat` hanya dibaca. |
| Rujukan | `docs/audit/BP0-Keperluan-Bank-Projek.md` |

Laporan ini tidak mengandungi data peribadi. Nama pegawai, No. KP, telefon dan e-mel hanya dikira, tidak dipaparkan.

---

## 1. Bilangan rekod

| Data | Rekod | Catatan |
|---|---|---|
| Permohonan | **287** | 228 dihantar, **59 Draf (diabaikan, BP-5)** |
| Perincian kos | 2,263 | 81 baris SST; 2 baris dengan kategori tidak wujud |
| Keputusan | 236 | 218 permohonan: 200 dengan satu keputusan, 18 dengan dua |
| Mesyuarat | 51 | Semua permohonan yang dihantar dipautkan kepada satu mesyuarat |
| Rekod kemajuan | 178 | 1 rekod tanpa permohonan (diabaikan) |
| Aktiviti ditanda | 1,245 | 9 rekod merujuk aktiviti jenis perolehan lain (diabaikan dan dilaporkan) |
| Pengguna v1 | 77 | Tidak dipindahkan |

---

## 2. Dapatan utama

### 2.1 `tahun_projek` tidak boleh digunakan (BP-6 perlu dipinda)
- `tahun_projek` kosong (0) bagi **276 daripada 287** permohonan. Medan ini hampir tidak digunakan dalam v1.
- **Alternatif yang lengkap:**

| Sumber tahun | Liputan | Contoh perbezaan |
|---|---|---|
| **Tahun Mesyuarat JTICT** (`mesyuarat.tahun_mesyuarat`) | 228 / 228 | Permohonan yang dihantar pada akhir tahun untuk mesyuarat pertama tahun berikutnya dikira dalam tahun mesyuarat |
| Tahun permohonan dihantar (`date_hantar`) | 228 / 228 | Kira-kira 43 permohonan dihantar setahun lebih awal daripada tahun mesyuaratnya |

**Cadangan: Tahun Mesyuarat JTICT.** Ia selaras dengan cara v1 memaparkan permohonan ("JTICTNS Bil 1/2025") dan dengan kitaran mesyuarat.

### 2.2 Keputusan
| Keputusan terkini (permohonan dihantar) | Bilangan | Pemetaan v2 |
|---|---|---|
| Setuju (JTICTNS) | 192 | Lulus |
| Setuju (JPICTNS, selepas Setuju JTICTNS) | 4 | Lulus; tarikh JPICT diisi ke Kelulusan JPICT projek |
| Kaji Semula | 2 | Kaji Semula |
| **Batal** | **18** | **Perlu keputusan (BP-11).** Corak: Setuju → Batal (10), Kaji Semula → Batal (4), Batal sahaja (4). |
| Tiada keputusan / "-" | 12 | "Tiada keputusan (v1)" |
| Tidak Setuju | 0 | (tiada rekod) |

Tiada permohonan v1 yang dipautkan sebagai salinan Kaji Semula (`id_permohonan_projek_kaji_semula` sentiasa 0).

### 2.3 Status selesai
- v1 mempunyai **status pengesahan Selesai** (`id_status_kemajuan_projek`): 133 Selesai, 142 Belum Selesai.
- Daripada 133 yang disahkan Selesai, 26 tidak mencapai 100% mengikut pemberat `peratus`, tetapi mencapai 100% mengikut `peratus_v3`. v1 menukar pemberat pada satu masa.
- **Cadangan:** gunakan **status pengesahan v1** sebagai sumber "Selesai", bukan pengiraan semula peratus.

### 2.4 Klasifikasi (keputusan pemilik, mengikut tahun mesyuarat, keputusan terkini Setuju)
| Tahun | Lulus | Rekod kemajuan | Disahkan Selesai | Belum Selesai | Klasifikasi v2 |
|---|---|---|---|---|---|
| 2019 | 4 | 4 | 4 | 0 | Rekod Sejarah |
| 2020 | 25 | 24 | 24 | 1 | Rekod Sejarah |
| 2021 | 31 | 27 | 25 | 6 | Rekod Sejarah |
| 2022 | 23 | 21 | 21 | 2 | Rekod Sejarah |
| 2023 | 27 | 22 | 20 | 7 | Selesai / Masih Berjalan |
| 2024 | 29 | 24 | 23 | 6 | Selesai / Masih Berjalan |
| 2025 | 30 | 24 | 16 | 14 | Selesai / Masih Berjalan |
| 2026 | 27 | 19 | 0 | 27 | Selesai / Masih Berjalan |
| **Jumlah** | **196** | **165** | **133** | **63** | |

- **2019–2022:** 83 projek menjadi Rekod Sejarah.
- **2023–2026:** 113 projek, iaitu **59 Selesai** dan **54 Masih Berjalan**.
  - Daripada 54 itu, **24 tiada sebarang rekod kemajuan dalam v1**, iaitu pemantauan tidak pernah dimulakan (BP-17).
  - Baki 30 mempunyai kemajuan separa (1–99%). Tiga daripadanya sudah 100% tetapi belum disahkan Selesai.

### 2.5 Templat dan aktiviti (`database/data/sppict-v1/04-indikator-aktiviti.csv`)
| Jenis v1 | Projek | Templat v2 | Keserasian |
|---|---|---|---|
| Pembekalan / Perkhidmatan Tak Bermasa | 61 | A | **Sama** (8 aktiviti, pemberat sama) |
| Pembekalan / Perkhidmatan Bermasa | 56 | B | **Berbeza:** v1 ada 9 aktiviti. Dokumen Kontrak 10 (v2: 15); FAT 10 atau 15; **Akuan Siap Kerja** (19 projek) **tiada dalam templat v2 B** (BP-14) |
| Penyelenggaraan | 31 | C | **Sama** (5 aktiviti) |
| Pembangunan Aplikasi Secara Luaran | 30 | D | **Hampir sama:** projek lama merekod **UAT dan PAT berasingan** (10 + 10); v2 menggabungkannya (UAT/PAT 20) (BP-15) |

- Kemajuan dalam v2 dikira dengan pemberat templat v2, jadi peratus sesetengah projek B dan D lama mungkin berbeza sedikit daripada paparan v1. Status Selesai tetap mengikut pengesahan v1.
- Jenis perolehan ke-5 dalam jadual indikator v1 tidak pernah digunakan dan diabaikan.

### 2.6 Kualiti tarikh aktiviti: **sangat baik**
- Tiada tarikh kosong, tiada `0000-00-00`, dan tiada tarikh masa hadapan dalam semua jadual tarikh aktiviti.
- Rekod tarikh dan rekod "aktiviti ditanda" konsisten (perbezaan 0–1 rekod bagi setiap jadual).
- **SST:** 159 projek dengan nama syarikat dan nilai kontrak, serta tarikh mula dan tamat yang sah.

### 2.7 Pegawai
- Hanya **128 daripada 228** permohonan yang dihantar mempunyai maklumat pegawai. Medan ini nampaknya ditambah kemudian dalam v1.
- Kesemua 128 itu mempunyai telefon, dan e-mel boleh diperoleh melalui padanan profil v1 (BP-4).
- Kesemua 287 permohonan mempunyai **pendaftar** (pengguna yang mencipta) yang sepadan dengan profil v1. Pendaftar boleh menjadi sumber alternatif nama, telefon dan e-mel (BP-13).

### 2.8 Jabatan / Agensi (`database/data/sppict-v1/01-jabatan-agensi.csv`)
- v1 mempunyai **42 jabatan**, 32 daripadanya pernah menghantar permohonan.
- **Senarai agensi v2 belum lengkap:** pembangunan 9 agensi (data ujian), UAT 2 agensi.
- Padanan cadangan dengan agensi pembangunan: 7 PADAN, 13 SEMAK, 22 TIADA.
- **Senarai agensi v2 perlu dilengkapkan sebelum import (BP-12).**

### 2.9 Kategori projek
6 kategori v1 dipetakan satu lawan satu kepada 6 Kategori Projek v2 (`02-kategori-projek.csv`). E (Penyelenggaraan) dipetakan kepada "Penyelenggaraan / Sewaan / Langganan".

### 2.10 Kualiti teks
| Isu | Bilangan | Tindakan dalam import |
|---|---|---|
| Objektif / skop mengandungi HTML | 221 permohonan | Dibersihkan dengan HTMLPurifier (sedia ada) |
| Aksara rosak akibat pengekodan berganda (contoh `Ã`, `â€`) | 27 permohonan, 52 baris perincian, 8 ulasan | Dibaiki secara automatik (penyahkodan berganda), kemudian disenaraikan untuk semakan sampel |
| Tempoh (`bil_bulan`) dalam teks bebas ("3 bulan", "2 tahun", "4 Bulan") | Semua | Ditukar kepada bulan (tahun × 12); nilai yang tidak dapat ditukar dilaporkan |
| Sumber peruntukan: 85 nilai berbeza, 94 kosong | — | Disimpan seperti asal (BP-8) |
| Jumlah perincian berbeza daripada kos permohonan (> RM1) | 12 | Kos permohonan v1 dikekalkan; dilaporkan |

---

## 3. Jadual padanan (`database/data/sppict-v1/`)

| Fail | Kandungan | Tindakan |
|---|---|---|
| `01-jabatan-agensi.csv` | 42 jabatan v1 dengan cadangan kod agensi v2 dan status PADAN / SEMAK / TIADA | **Urus Setia lengkapkan lajur `kod_agensi_v2_cadangan`** selepas senarai agensi v2 lengkap |
| `02-kategori-projek.csv` | 6 kategori | Sahkan |
| `03-jenis-perolehan-templat.csv` | 4 jenis perolehan → Templat A–D | Sahkan |
| `04-indikator-aktiviti.csv` | 34 aktiviti v1 → aktiviti templat v2, dengan catatan perbezaan | Sahkan (BP-14, BP-15) |
| `05-status-keputusan.csv` | 5 status keputusan v1 → keputusan v2 | Sahkan (BP-11) |

Fail CSV boleh dibuka dalam Excel. Ia mengandungi nama jabatan, kategori dan aktiviti sahaja, tanpa data peribadi, dan akan digunakan oleh arahan import dalam BP2.

---

## 4. Keputusan baharu diperlukan sebelum BP2

**Keputusan pemilik (23/11/2026):**
- **BP-10:** Tahun Mesyuarat JTICT ✅
- **BP-11:** ✅ **Pilihan 1** (§4.1). Semua 18 permohonan berstatus akhir "Dibatalkan (v1)" dengan sejarah keputusan. Kumpulan A (13) mendapat rekod projek Ditutup (tanpa siap). Kumpulan B (5) permohonan sahaja. Kategori "Batal" berasingan dalam statistik.
- **BP-12:** Urus Setia mendaftar agensi v2 sebenar dahulu ✅
- **BP-13:** gunakan pendaftar permohonan v1 ✅
- **BP-14:** catatan sahaja ✅
- **BP-15:** ya ✅
- **BP-16:** ikut status pengesahan Selesai v1 ✅
- **BP-17:** ✅ (dipinda oleh pemilik) **"Belum Memulakan Pemantauan"**. Tiada rekod pemantauan dicipta semasa import. Projek muncul dalam senarai Lulus JTICT – Belum Dimulakan Pemantauan. Selepas Urus Setia melantik pegawai v2, pegawai **memulakan pemantauan seperti biasa** (cadangan asal).

Cadangan asal:

| # | Perkara | Cadangan |
|---|---|---|
| **BP-10** | **Tahun** (menggantikan BP-6, kerana `tahun_projek` hampir kosong): Tahun Mesyuarat JTICT atau tahun permohonan dihantar? | **Tahun Mesyuarat JTICT** |
| **BP-11** | **Keputusan "Batal"** (18 permohonan) | Sejarah keputusan dipapar penuh, contohnya "Setuju → Batal". Status akhir **"Dibatalkan (v1)"**. Tiada rekod pemantauan projek. Dalam statistik, dikira sebagai kategori **Batal** yang berasingan. |
| **BP-12** | **Senarai agensi v2** belum lengkap (9 dan 2). Bagaimana ia dilengkapkan? | Urus Setia mendaftar agensi v2 sebenar (boleh berpandukan 42 jabatan v1) melalui skrin Pengurusan Agensi sebelum import. Kemudian lengkapkan `01-jabatan-agensi.csv`. Import ditolak jika masih ada jabatan tanpa padanan. |
| **BP-13** | **Pegawai** bagi 100 permohonan tanpa maklumat pegawai | Gunakan **pendaftar** permohonan v1 (nama, telefon, e-mel), dilabel "Pendaftar SPPICT v1" |
| **BP-14** | Templat B: aktiviti v1 **Akuan Siap Kerja** tiada dalam templat v2 B (19 projek) | Tarikh akuan disimpan sebagai catatan projek. Status Selesai tetap mengikut pengesahan v1. |
| **BP-15** | Templat D lama: **UAT dan PAT berasingan** dalam v1 → UAT/PAT gabungan dalam v2 | Siap jika **PAT** atau UAT/PAT gabungan direkod. Tarikh = tarikh terkemudian. Jika hanya UAT direkod, aktiviti belum siap. |
| **BP-16** | **Sumber status Selesai** | Status pengesahan v1 (133), bukan pengiraan semula peratus |
| **BP-17** | **24 projek 2023–2026 Lulus tetapi tiada rekod kemajuan dalam v1** | Tiada rekod pemantauan dicipta semasa import. Projek ini muncul dalam senarai **"Lulus JTICT – Belum Dimulakan Pemantauan"**. Selepas Urus Setia melantik pegawai v2, pegawai memulakan pemantauan seperti biasa. |

### 4.1 Semakan 18 permohonan "Batal" (BP-11)

Pertanyaan SQL untuk dijalankan semula dalam MySQL Workbench: `docs/rujukan-v1/semak-permohonan-batal.sql` (dikecualikan daripada git).

| Kumpulan | Bil. | Permohonan v1 | Ciri |
|---|---|---|---|
| **A. Lulus, kemudian perolehan dibatalkan** | 13 | #3, #8, #37, #43, #90, #108, #117, #156, #212, #234, #271, #273, #309 | Sebab dalam ulasan: tiada / tidak cukup peruntukan, penyebut harga melebihi anggaran, pembekal tarik diri, sebut harga ditolak, peruntukan dipindah, digabung dengan fasa lain (CCTV). **12 daripadanya mempunyai rekod kemajuan v1** (1–4 aktiviti ditanda). Empat projek (#234, #271, #273, #309) hanya mempunyai rekod "Batal" tanpa rekod "Setuju" sebelumnya, walaupun aktiviti telah dimulakan. |
| **B. Digabung atau dibawa semula sebagai permohonan lain** | 5 | #79, #81, #82, #84, #91 | Majlis Perbandaran Port Dickson, JTICTNS Bil 1/2021: digabung dengan permohonan lain "untuk mengelakkan pecahan kecil", atau dibawa semula dalam Bil 2/2021. Tiada rekod kemajuan. |

**Isu data:**
- #117: tarikh Batal (06/04/2021) lebih awal daripada tarikh Setuju (17/08/2021).
- Ulasan keputusan mengandungi HTML dan aksara rosak (contoh `Ã‚Â`). Kedua-duanya dibersihkan semasa import.

**Pilihan untuk BP-11:**

| | Pilihan 1 (cadangan) | Pilihan 2 |
|---|---|---|
| Permohonan | Status akhir **"Dibatalkan (v1)"**, dengan sejarah keputusan penuh (contoh Setuju → Batal) dan ulasan | Sama |
| Kumpulan A (dengan kemajuan) | Rekod projek dicipta dengan status **Ditutup (tanpa siap)**. Ulasan pembatalan menjadi catatan penutupan, dan aktiviti yang sempat dilaksanakan dipaparkan. Bank Projek menunjukkan sejauh mana projek berjalan sebelum dibatalkan. | Tiada rekod projek; permohonan sahaja |
| Kumpulan B (digabung) | Permohonan sahaja, tiada rekod projek | Sama |
| Statistik | Kategori **"Batal"** berasingan dalam statistik permohonan. Projek kumpulan A dikira sebagai "Ditutup". | Kategori "Batal" sahaja |

---

## 5. Seterusnya

Semua keputusan BP-10 hingga BP-17 telah dibuat (23/11/2026). **Prasyarat sebelum import sebenar (BP2):**
1. Urus Setia mendaftar agensi v2 sebenar (BP-12).
2. Urus Setia melengkapkan `01-jabatan-agensi.csv` dan mengesahkan fail padanan lain.

Pembangunan kod BP2 (migration dan arahan import dengan dry-run) boleh bermula sebelum prasyarat ini selesai. Import sebenar ditolak selagi padanan jabatan belum lengkap.

Skop **BP2**:
- migration: `source`, `legacy_id`, tahun v1 dan medan tambahan;
- arahan `sppict:import-v1` dengan `--dry-run`;
- import ke pangkalan data pembangunan dahulu, kemudian semakan sampel.

**Pangkalan data `sppict_v1_staging`** kekal di pelayan tempatan sehingga import ke pengeluaran selesai. Selepas itu ia boleh dipadam bersama fail dump.
