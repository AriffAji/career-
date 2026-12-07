# FLOWCHART SI-CAREER

Versi 1 (Hari 3). Setiap flowchart disertai Input, Output, Kondisi gagal, dan Verifikasi manual.
Semua nilai aturan (siklus KGB, jendela notifikasi, dan lain-lain) diambil dari `application_settings`, bukan ditulis tetap di kode.

---

## 1. Login administrator
- **Input:** email, password.
- **Output:** sesi aktif, diarahkan ke dashboard, aktivitas login dicatat.
- **Gagal:** kredensial salah, terkunci rate limit.
- **Manual:** tidak ada.

```mermaid
flowchart TD
    A[Input email dan password] --> B{Format valid?}
    B -- Tidak --> X1[Tampilkan error validasi]
    B -- Ya --> C{Terkunci rate limit?}
    C -- Ya --> X2[Tolak, tampilkan sisa detik]
    C -- Tidak --> D{Kredensial cocok?}
    D -- Tidak --> E[Catat percobaan gagal] --> X3[Pesan: email atau password salah]
    D -- Ya --> F[Regenerasi sesi] --> G[Catat log login] --> H[Dashboard]
```

## 2. Tambah pegawai manual
- **Input:** form pegawai.
- **Output:** pegawai tersimpan, riwayat pangkat awal dan timeline awal dibuat.
- **Gagal:** NIP ganda, wajib diisi kosong, tanggal tidak logis.
- **Manual:** TMT tidak lengkap, pegawai tetap bisa disimpan dengan penanda "data belum lengkap".

```mermaid
flowchart TD
    A[Isi form Tambah Pegawai] --> B[Validasi data - alur 4]
    B --> C{Lolos?}
    C -- Tidak --> X1[Tampilkan error per kolom]
    C -- Ya --> D{NIP sudah ada?}
    D -- Ya --> X2[Tolak: NIP ganda, tampilkan pegawai yang ada]
    D -- Tidak --> E[Mulai transaksi DB]
    E --> F[Simpan employees, source = manual]
    F --> G[Buat riwayat pangkat awal]
    G --> H[Buat event timeline CPNS dan PNS]
    H --> I{Semua berhasil?}
    I -- Tidak --> X3[Rollback, tampilkan error]
    I -- Ya --> J[Commit] --> K{TMT PNS atau pangkat kosong?}
    K -- Ya --> L[Tandai: perlu verifikasi manual]
    K -- Tidak --> M[Halaman detail pegawai]
    L --> M
```

## 3. Impor dan sinkronisasi Excel
- **Input:** file Excel.
- **Output:** pegawai baru dan berubah tersinkron, riwayat impor, laporan error.
- **Gagal:** file rusak atau bukan Excel, kolom wajib tidak ter-mapping, baris error.
- **Manual:** perubahan yang memengaruhi perhitungan masuk `employee_change_flags`, tidak langsung menimpa riwayat.

```mermaid
flowchart TD
    A[Upload file] --> B{File valid dan terbaca?}
    B -- Tidak --> X1[Tolak: file rusak atau format salah]
    B -- Ya --> C[Baca header, buat import_batch]
    C --> D[Mapping kolom]
    D --> E{Kolom wajib ter-mapping?}
    E -- Tidak --> X2[Minta mapping dilengkapi]
    E -- Ya --> F[Isi import_staging_rows]
    F --> G[Validasi tiap baris - alur 4]
    G --> H[Klasifikasi: baru, berubah, sama, error]
    H --> I[Tampilkan preview dan ringkasan]
    I --> J{Administrator konfirmasi?}
    J -- Tidak --> X3[Batch dibatalkan, data tidak berubah]
    J -- Ya --> K[Mulai transaksi DB]
    K --> L[Tambah pegawai baru]
    L --> M[Perbarui data induk yang berubah]
    M --> N{Perubahan memengaruhi perhitungan?}
    N -- Ya --> O[Buat employee_change_flags status menunggu]
    N -- Tidak --> P[Lanjut]
    O --> P
    P --> Q[Commit, status batch = tersinkron]
    Q --> R[Sediakan unduhan laporan error]
```

## 4. Validasi data pegawai
- **Input:** satu baris data (form atau staging).
- **Output:** lolos, atau daftar error dan peringatan.
- **Gagal:** NIP kosong atau bukan 18 digit, tanggal salah format, tanggal lahir setelah TMT.
- **Manual:** peringatan (bukan error) untuk TMT atau pangkat kosong.

```mermaid
flowchart TD
    A[Baris data] --> B{NIP terisi dan 18 digit angka?}
    B -- Tidak --> E1[Error: NIP tidak valid]
    B -- Ya --> C{Nama terisi?}
    C -- Tidak --> E2[Error: nama kosong]
    C -- Ya --> D{Tanggal terbaca dan logis?}
    D -- Tidak --> E3[Error: tanggal salah]
    D -- Ya --> F{NIP ganda dalam file?}
    F -- Ya --> E4[Error: NIP ganda]
    F -- Tidak --> G{TMT PNS atau golongan kosong?}
    G -- Ya --> W[Peringatan: verifikasi manual]
    G -- Tidak --> OK[Lolos]
    W --> OK
```

## 5. Perhitungan jadwal KGB
- **Input:** `pns_tmt`, KGB terakhir yang ditetapkan, penundaan, `kgb.cycle_months`.
- **Output:** `scheduled_tmt` KGB berikutnya.
- **Gagal:** TMT PNS kosong.
- **Manual:** rantai KGB tidak konsisten (misalnya ada celah).

```mermaid
flowchart TD
    A[Pilih pegawai] --> B{TMT PNS ada?}
    B -- Tidak --> X1[Gagal: tandai data TMT tidak lengkap]
    B -- Ya --> C{Ada KGB terakhir yang ditetapkan?}
    C -- Tidak --> D[Dasar = TMT PNS]
    C -- Ya --> E[Dasar = effective_tmt KGB terakhir]
    D --> F[Jadwal = dasar + siklus dari pengaturan]
    E --> F
    F --> G{Rantai KGB konsisten?}
    G -- Tidak --> H[Tandai verifikasi manual]
    G -- Ya --> I[Buat atau perbarui kgb_records]
    H --> I
    I --> J[Pembentukan notifikasi - alur 16]
```

## 6. Pengecekan riwayat pangkat
- **Input:** pegawai, tanggal efektif KGB.
- **Output:** pangkat dan golongan yang berlaku pada tanggal itu, `rank_history_id`.
- **Gagal:** tidak ada riwayat pangkat.
- **Manual:** kenaikan pangkat dalam 2 tahun sebelum tanggal efektif, dilaporkan untuk ditinjau.

```mermaid
flowchart TD
    A[Tanggal efektif KGB] --> B[Ambil riwayat pangkat dengan TMT lebih kecil atau sama dengan tanggal efektif]
    B --> C{Ada hasil?}
    C -- Tidak --> X1[Gagal: riwayat pangkat kosong, verifikasi manual]
    C -- Ya --> D[Ambil yang TMT terbaru]
    D --> E{Ada perubahan pangkat dalam 2 tahun sebelum tanggal efektif?}
    E -- Ya --> F[Tampilkan catatan perubahan untuk ditinjau]
    E -- Tidak --> G[Lanjut]
    F --> G
    G --> H[Kembalikan golongan dan rank_history_id]
```
Kenaikan pangkat setelah tanggal efektif tidak dipakai.

## 7. Perhitungan gaji
- **Input:** golongan, masa kerja, tanggal efektif.
- **Output:** gaji lama, gaji baru, snapshot di transaksi.
- **Gagal:** tabel gaji untuk tanggal itu tidak ada, kombinasi golongan dan masa kerja tidak ada.
- **Manual:** nominal tidak ditemukan, tidak pernah dikarang oleh sistem.

```mermaid
flowchart TD
    A[Golongan, masa kerja, tanggal efektif] --> B[Cari versi tabel gaji yang berlaku pada tanggal efektif]
    B --> C{Versi ditemukan?}
    C -- Tidak --> X1[Gagal: minta impor tabel gaji]
    C -- Ya --> D[Cari baris golongan dan masa kerja]
    D --> E{Ditemukan?}
    E -- Tidak --> X2[Gagal: verifikasi manual, nominal tidak diisi]
    E -- Ya --> F[Gaji baru = nominal tabel]
    F --> G[Gaji lama = gaji baru KGB sebelumnya atau input manual]
    G --> H[Simpan snapshot: golongan, masa kerja, versi, gaji lama dan baru]
```

## 8. Penundaan KGB
- **Input:** KGB terjadwal, TMT hasil penundaan, durasi, alasan, nomor dan tanggal keputusan, dokumen.
- **Output:** baris penundaan baru, status Ditunda.
- **Gagal:** TMT baru lebih awal dari jadwal awal, KGB sudah memiliki SK.
- **Manual:** penundaan tidak otomatis dianggap KGB terealisasi.

```mermaid
flowchart TD
    A[Form penundaan] --> B{KGB sudah efektif atau ber-SK?}
    B -- Ya --> X1[Tolak: gunakan koreksi, bukan penundaan]
    B -- Tidak --> C{TMT baru setelah jadwal awal?}
    C -- Tidak --> X2[Tolak: TMT tidak logis]
    C -- Ya --> D[Mulai transaksi DB]
    D --> E[Simpan baris kgb_postponements baru]
    E --> F[Status KGB = Ditunda, catat kgb_status_histories]
    F --> G[Simpan dokumen jika ada - alur 19]
    G --> H[Catat event timeline]
    H --> I[Commit]
    I --> J[Pembaruan jadwal - alur 9]
```

## 9. Pembaruan jadwal KGB setelah penundaan
- **Input:** penundaan baru.
- **Output:** KGB berikutnya dihitung dari TMT hasil penundaan, notifikasi diperbarui.
- **Gagal:** KGB berikutnya sudah ber-SK.
- **Manual:** jadwal lanjutan yang sudah diproses tidak ditimpa.

```mermaid
flowchart TD
    A[Penundaan tersimpan] --> B[Dasar siklus = new_tmt terbaru]
    B --> C{Ada KGB lanjutan yang belum diproses?}
    C -- Ya --> D[Hitung ulang scheduled_tmt dari dasar baru]
    C -- Tidak --> E[Buat KGB berikutnya dari dasar baru]
    D --> F{Ada KGB lanjutan yang sudah ber-SK?}
    E --> G[Tandai reminder lama superseded, buat reminder baru - alur 16]
    F -- Ya --> H[Jangan timpa, verifikasi manual]
    F -- Tidak --> G
    H --> G
```
Jadwal awal dan catatan penundaan lama tidak pernah dihapus.

## 10. Pembuatan draft SK KGB
- **Input:** KGB berstatus siap, template DOCX aktif.
- **Output:** pratinjau, lalu DOCX (dan PDF jika perlu), tercatat di `generated_documents`.
- **Gagal:** template belum ada, placeholder tidak terpetakan, data wajib kosong.
- **Manual:** draft wajib diperiksa sebelum digunakan. Format resmi menunggu template dari Anda.

```mermaid
flowchart TD
    A[Pilih KGB] --> B{Template aktif ada?}
    B -- Tidak --> X1[Tunda: menunggu template resmi]
    B -- Ya --> C[Kumpulkan data: pegawai, golongan, gaji, TMT, nomor dan tanggal]
    C --> D{Semua placeholder terisi?}
    D -- Tidak --> X2[Tampilkan daftar data kosong]
    D -- Ya --> E[Pratinjau]
    E --> F{Administrator setuju?}
    F -- Tidak --> G[Perbaiki data] --> C
    F -- Ya --> H[Hasilkan DOCX, opsional PDF]
    H --> I[Simpan file privat dan data_snapshot]
```

## 11. Proses administrasi kenaikan pangkat
- **Input:** pegawai, pangkat baru, checklist.
- **Output:** status proses sampai selesai, riwayat pangkat bertambah.
- **Gagal:** pangkat lama tidak sesuai riwayat.
- **Manual:** kelayakan tidak disimpulkan otomatis dari masa kerja.

```mermaid
flowchart TD
    A[Daftar monitoring pangkat] --> B[Pilih pegawai, buat promotion_record]
    B --> C[Isi checklist persyaratan dari pengaturan]
    C --> D{Checklist lengkap?}
    D -- Tidak --> E[Status: menunggu dokumen]
    D -- Ya --> F[Status: dalam proses]
    E --> C
    F --> G{SK terbit?}
    G -- Tidak --> F
    G -- Ya --> H[Upload SK - alur 12]
```

## 12. Upload SK kenaikan pangkat
- **Input:** file SK, nomor SK, tanggal SK, TMT baru, pangkat dan golongan baru.
- **Output:** riwayat pangkat baru, profil diperbarui, timeline, dokumen privat.
- **Gagal:** file tidak valid, pangkat lama tidak cocok, upload gagal.
- **Manual:** perubahan pangkat memengaruhi KGB yang sudah terjadwal.

```mermaid
flowchart TD
    A[Form SK pangkat] --> B{Validasi data dan file - alur 19}
    B -- Gagal --> X1[Tampilkan error]
    B -- Lolos --> C[Mulai transaksi DB]
    C --> D[Simpan promotion_record: nomor, tanggal, TMT]
    D --> E[Simpan dokumen privat]
    E --> F[Tambah employee_rank_histories, riwayat lama tetap]
    F --> G[Perbarui pangkat saat ini di profil]
    G --> H[Catat event timeline]
    H --> I{Ada KGB belum selesai yang terpengaruh?}
    I -- Ya --> J[Tandai KGB untuk ditinjau ulang]
    I -- Tidak --> K[Lanjut]
    J --> K
    K --> L{Semua berhasil?}
    L -- Tidak --> X2[Rollback dan hapus file yang terlanjur tersimpan]
    L -- Ya --> M[Commit]
```

## 13. Proses kenaikan jabatan fungsional
- **Input:** pegawai, jabatan dan jenjang baru, checklist.
- **Output:** status proses, informasi potensi kebutuhan formasi.
- **Gagal:** jabatan lama tidak sesuai riwayat.
- **Manual:** jabatan yang ditinggalkan tidak otomatis menjadi formasi tersedia.

```mermaid
flowchart TD
    A[Monitoring jabatan per jurusan] --> B[Buat functional_position_record]
    B --> C[Isi checklist persyaratan]
    C --> D{Lengkap?}
    D -- Tidak --> E[Menunggu dokumen] --> C
    D -- Ya --> F[Dalam proses]
    F --> G{SK terbit?}
    G -- Tidak --> F
    G -- Ya --> H[Upload SK - alur 14]
    H --> I[Tampilkan potensi perubahan formasi, validasi formasi manual]
```

## 14. Upload SK kenaikan jabatan
- **Input:** file SK, nomor, tanggal, TMT, jabatan dan jenjang baru.
- **Output:** riwayat jabatan baru, profil diperbarui, timeline.
- **Gagal:** file tidak valid, data tidak lengkap.
- **Manual:** validasi formasi.

```mermaid
flowchart TD
    A[Form SK jabatan] --> B{Validasi data dan file}
    B -- Gagal --> X1[Tampilkan error]
    B -- Lolos --> C[Mulai transaksi DB]
    C --> D[Simpan record jabatan]
    D --> E[Simpan dokumen privat]
    E --> F[Tambah employee_position_histories]
    F --> G[Perbarui jabatan di profil]
    G --> H[Catat event timeline]
    H --> I{Berhasil?}
    I -- Tidak --> X2[Rollback]
    I -- Ya --> J[Commit]
```

## 15. Monitoring pensiun
- **Input:** `retirement_date` atau tanggal lahir dan aturan usia pensiun dari pengaturan.
- **Output:** daftar pensiun per periode, notifikasi 6 sampai 10 bulan sebelumnya, administrasi SK pensiun.
- **Gagal:** tanggal lahir kosong dan tidak ada tanggal pensiun.
- **Manual:** batas usia berbeda per jabatan, perlu konfirmasi regulasi.

```mermaid
flowchart TD
    A[Data pegawai aktif] --> B{retirement_date terisi?}
    B -- Ya --> E[Pakai retirement_date]
    B -- Tidak --> C{Tanggal lahir dan aturan usia pensiun tersedia?}
    C -- Tidak --> X1[Tandai: perkiraan pensiun tidak bisa dihitung]
    C -- Ya --> D[Hitung perkiraan dari aturan di pengaturan]
    D --> F[Tandai: perkiraan, verifikasi manual]
    E --> G[Simpan estimated_date di retirement_records]
    F --> G
    G --> H{Masuk jendela notifikasi?}
    H -- Ya --> I[Buat reminder - alur 16]
    H -- Tidak --> J[Selesai]
    I --> K[Administrasi: checklist, upload SK, TMT pensiun, timeline]
```

## 16. Pembentukan notifikasi
- **Input:** Scheduler harian, jadwal KGB, pensiun, pengaturan jendela.
- **Output:** reminder baru, tanpa duplikasi.
- **Gagal:** pengaturan jendela tidak ada, pakai default dan catat.
- **Manual:** tidak ada.

```mermaid
flowchart TD
    A[Scheduler harian] --> B[Ambil kejadian yang jatuh dalam jendela]
    B --> C[Susun dedupe_key: tipe, pegawai, tanggal sasaran]
    C --> D{dedupe_key sudah ada?}
    D -- Ya --> E[Lewati, tidak dobel]
    D -- Tidak --> F[Buat reminder baru]
    F --> G{Jadwal berubah dari reminder lama?}
    G -- Ya --> H[Reminder lama is_superseded = true, histori tetap]
    G -- Tidak --> I[Selesai]
    H --> I
    I --> J[Tampil di dashboard, status dibaca atau belum]
```

## 17. Pembentukan Career Timeline
- **Input:** transaksi baru (KGB, penundaan, pangkat, jabatan, pensiun) atau peristiwa manual.
- **Output:** satu baris event per transaksi.
- **Gagal:** transaksi sumber tidak ada, event sudah ada.
- **Manual:** tidak ada.

```mermaid
flowchart TD
    A[Transaksi tersimpan] --> B{Event untuk sumber ini sudah ada?}
    B -- Ya --> C[Perbarui judul dan tanggal event, tidak membuat baris baru]
    B -- Tidak --> D[Buat employee_career_events dengan satu FK sumber]
    C --> E[Selesai]
    D --> E
    E --> F[Tampil: urut tanggal, filter kategori dan tahun]
    F --> G[Klik item, buka detail transaksi sumber]
```

## 18. Pembuatan laporan bulanan dan tahunan
- **Input:** jenis laporan, periode, filter.
- **Output:** tabel, cetak, PDF, Excel.
- **Gagal:** periode tidak valid, tidak ada data (tampilkan empty state).
- **Manual:** tidak ada.

```mermaid
flowchart TD
    A[Pilih jenis laporan, periode, filter] --> B{Periode valid?}
    B -- Tidak --> X1[Error validasi]
    B -- Ya --> C[Query database]
    C --> D[Pisahkan: rencana, berubah, berjalan, realisasi berdasarkan TMT efektif, tanggal SK]
    D --> E{Ada data?}
    E -- Tidak --> F[Tampilkan empty state]
    E -- Ya --> G[Tampilkan hasil]
    G --> H{Output?}
    H -- Cetak --> I[Layout print]
    H -- PDF --> J[Generate PDF]
    H -- Excel --> K[Generate Excel]
```

## 19. Penyimpanan dan pengunduhan dokumen
- **Input:** file, kategori, nomor dan tanggal dokumen, relasi pegawai dan transaksi.
- **Output:** file privat, tercatat di `employee_documents`, dapat diunduh oleh administrator.
- **Gagal:** jenis atau ukuran file tidak diizinkan, penyimpanan gagal, bukan administrator.
- **Manual:** tidak ada.

```mermaid
flowchart TD
    A[Pilih file] --> B{Jenis file diizinkan dan ukuran sesuai batas?}
    B -- Tidak --> X1[Tolak file]
    B -- Ya --> C[Nama simpan acak, simpan di disk privat]
    C --> D{Tersimpan?}
    D -- Tidak --> X2[Error, tidak membuat catatan]
    D -- Ya --> E[Hitung checksum, simpan metadata]
    E --> F{Menggantikan dokumen lama?}
    F -- Ya --> G[Dokumen lama is_current = false, replaced_by_id diisi, tidak dihapus]
    F -- Tidak --> H[Selesai]
    G --> H
    H --> I[Unduh atau pratinjau]
    I --> J{Sudah login sebagai administrator?}
    J -- Tidak --> X3[Tolak, arahkan ke login]
    J -- Ya --> K[Kirim file lewat controller, bukan URL publik]
```
