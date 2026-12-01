# SimprasLab - Sistem Informasi Manajemen Peminjaman Sarpras & Lab Komputer

PHP Native + MySQL/MariaDB + HTML/CSS/JavaScript native. Berjalan lokal di XAMPP tanpa internet.

## Instalasi (XAMPP)
1. Salin folder `si_peminjaman_sarpras` ke `C:\xampp\htdocs\`.
2. Jalankan **Apache** dan **MySQL** di XAMPP Control Panel.
3. Buka `http://localhost/phpmyadmin` -> tab **Import** -> pilih `database/si_peminjaman_sarpras.sql` -> **Go** (database dibuat ulang otomatis; database lama bernama sama akan ditimpa).
   Jika muncul pesan *Unknown column* atau *Struktur database belum sesuai*, impor ulang file ini.
4. Jika MySQL memakai password, ubah `config/database.php`.
5. Buka `http://localhost/si_peminjaman_sarpras/`.

## Akun demo
| Role | Username | Password |
|---|---|---|
| Admin | admin | admin123 |
| Petugas / Toolman | petugas | petugas123 |
| Guru | guru | guru123 |
| Siswa | siswa | siswa123 |
| Siswa 2 | siswa2 | siswa123 |

Pada halaman login, pilih role yang sesuai dengan akun (sesuai flowchart: "Akun valid & sesuai role?").

## Fitur
- Login/logout (session, `password_hash/verify`, regenerasi session ID), proteksi halaman per role, halaman 403/404.
- **Admin/Petugas**: dashboard statistik + grafik + aktivitas; CRUD pengguna (hanya Admin); CRUD barang dan laboratorium dengan pencarian/filter; verifikasi pengajuan; serah terima; pencatatan pengembalian + kondisi; laporan cetak (filter tanggal/bulan/status), rekap barang terbanyak, rekap kondisi.
- **Guru**: dashboard, daftar pengajuan, detail, setujui/tolak (alasan wajib), riwayat persetujuan.
- **Siswa**: dashboard, katalog lab/barang, form pengajuan (lab atau banyak barang), riwayat dan alasan penolakan.
- Keamanan: prepared statements, validasi server + JS, `htmlspecialchars`, token CSRF, POST untuk semua perubahan data.
- Grafik memakai canvas native dengan data dari database (tanpa library eksternal).

## Alur sistem
Login -> siswa cek katalog -> ajukan (status **Pending**; lab dicek bentrok jadwal, barang dicek stok) -> guru/petugas **Setujui** atau **Tolak** (alasan disimpan) -> petugas **Serah Terima** (status menjadi *Dipakai*, stok berkurang) -> petugas **Pengembalian** + kondisi (Baik/Rusak) -> status **Selesai**, stok/status lab diperbarui -> riwayat dan laporan.

Aturan stok: Pending/Approved tidak mengubah stok; stok hanya berkurang saat serah terima (sekali, dijaga row lock + transaksi); pengembalian Baik menambah `jumlah_stok`, barang Rusak masuk `jumlah_rusak`, bukan stok siap pakai; pengembalian ganda ditolak (UNIQUE `id_peminjaman` + cek status).

## Relasi database
`users` 1-N `peminjaman` (peminjam & verifikator) - `lab_komputer` 1-N `peminjaman` (opsional) - `peminjaman` 1-N `detail_peminjaman` N-1 `barang_sarpras` - `peminjaman` 1-1 `pengembalian_verifikasi` N-1 `users` (petugas).

## Penyesuaian terhadap ERD / flowchart / prompt
1. Prompt menyebut tabel `barang_lab` tunggal; ERD memisahkan `lab_komputer` dan `barang_sarpras`. **Mengikuti ERD** (enam tabel, nama tabel/kolom sesuai gambar).
2. Role: ERD memuat Admin/Petugas/Guru/Siswa, prompt 3 role. Dipakai 4 role; Admin dan Petugas berbagi area `admin/`, manajemen pengguna hanya Admin.
3. Verifikasi: flowchart menyebut Petugas/Toolman, prompt menyebut Guru. Keduanya dapat menyetujui/menolak; pemroses disimpan di `id_petugas_verifikasi`.
4. Kolom tambahan (diperlukan prompt): `peminjaman.tgl_rencana_kembali`, `alasan_tolak`, `tgl_serah` (penanda status "Dipakai"), `barang_sarpras.jumlah_rusak`, `detail_peminjaman.jumlah_rusak`, `keterangan` pada lab/barang, dan status lab `Perbaikan` (lab rusak tidak otomatis tersedia).
5. Flowchart mengulang input saat jadwal bentrok: diimplementasikan sebagai validasi saat pengajuan lab (pengajuan ditolak dengan pesan agar memilih jam lain).
6. Pengajuan hanya oleh Siswa (sesuai prompt); Guru bertugas menyetujui.
7. Registrasi mandiri tidak disediakan; akun dibuat Admin.
8. Dokumen PDF Jobsheet/Roadmap tidak terlampir; acuan yang dibaca: prompt, template laporan Week 1, ERD, dan flowchart.

## Checklist pengujian Blackbox (isi hasil saat uji manual)
| No | Skenario | Hasil diharapkan | Hasil |
|---|---|---|---|
| 1 | Login akun valid + role benar | Masuk dashboard sesuai role | [ ] |
| 2 | Login password salah | Pesan "Username atau password salah." | [ ] |
| 3 | Logout | Kembali ke login, session hilang | [ ] |
| 4 | Buka `admin/dashboard.php` tanpa login | Redirect ke login | [ ] |
| 5 | Siswa ajukan peminjaman valid | Status Menunggu muncul di riwayat | [ ] |
| 6 | Siswa ajukan jumlah > stok | Ditolak dengan pesan stok | [ ] |
| 7 | Siswa ajukan lab pada jam bentrok | Pesan jadwal bentrok | [ ] |
| 8 | Guru menyetujui | Status Disetujui, stok belum berubah | [ ] |
| 9 | Guru menolak tanpa alasan | Ditolak validasi; dengan alasan tersimpan dan tampil ke siswa | [ ] |
| 10 | Siswa buka halaman admin | Halaman 403 | [ ] |
| 11 | Admin tambah dan ubah barang | Data tersimpan, tampil di daftar | [ ] |
| 12 | Admin hapus barang tanpa riwayat | Terhapus satu baris; barang berriwayat ditolak | [ ] |
| 13 | Serah terima | Status Dipakai, stok berkurang sekali | [ ] |
| 14 | Pengembalian kondisi Baik | Stok bertambah, status Selesai | [ ] |
| 15 | Pengembalian kondisi Rusak | `jumlah_rusak` bertambah, stok siap pakai tidak | [ ] |
| 16 | Kirim ulang pengembalian yang sama | Ditolak (tidak ganda) | [ ] |
| 17 | Stok tidak negatif / ganda | Stok konsisten setelah semua alur | [ ] |
| 18 | Filter laporan tanggal/bulan | Data sesuai periode | [ ] |
| 19 | Cetak laporan | Pratinjau print rapi (menu disembunyikan) | [ ] |
| 20 | Submit form kosong | Pesan validasi bahasa Indonesia | [ ] |
| 21 | Input `<script>` / `' OR 1=1` | Tampil sebagai teks, tidak dieksekusi | [ ] |
| 22 | Tampilan desktop dan mobile | Sidebar menjadi menu geser, tabel bisa digulir | [ ] |

> Catatan kejujuran: kode ditulis dan diperiksa secara statis, **belum dijalankan** di PHP/MySQL (lingkungan pembuatan tidak memiliki PHP). Lakukan checklist di atas setelah instalasi.
