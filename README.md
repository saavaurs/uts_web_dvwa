SAVA AURELLIA SALSABILA / C2C023071


## Ringkasan folder `secure/`

Folder `secure/` berisi versi "aman" dari beberapa modul demo (broken access control, file upload, SQL Injection, XSS). Tujuan utamanya adalah menampilkan implementasi mitigasi nyata untuk masalah keamanan umum yang dipelajari pada versi `vulnerable/`.

README ini menjelaskan perbedaan utama antara versi `secure` dan `vulnerable`, teknik mitigasi yang diterapkan, cara pengujian dasar, dan rekomendasi peningkatan lebih lanjut.

## Perbedaan umum antara `secure/` dan `vulnerable/`

- Validasi input: versi `secure` menambahkan validasi server-side (panjang, format, tipe mime, ekstensi) dan pembatasan ukuran untuk file upload, input teks, username, dsb.
- SQL: penggunaan PDO + prepared statements untuk mencegah SQL Injection pada query yang menerima input pengguna.
- XSS: semua output yang berasal dari pengguna di-escape secara eksplisit (htmlspecialchars, nl2br + htmlspecialchars) sebelum dirender.
- CSRF: form penting dilindungi dengan token CSRF yang disimpan di session dan diverifikasi pada POST.
- Auth & Access Control: ada pemeriksaan akses (ownership) pada resource, dan halaman-halaman `secure/modules/*` dilindungi oleh guard autentikasi berbasis session/token.
- Upload handling: file upload divalidasi MIME type, ekstensi, ukuran; file disimpan dengan nama acak dan di luar jalur eksekusi bila memungkinkan.

## Ringkasan modul dan mitigasi spesifik

- broken_access_control/
  - Perbedaan: versi `secure` memaksa verifikasi kepemilikan resource (user_id match) sebelum menampilkan, mengedit, atau menghapus.
  - Mitigasi: owner check di server-side, session-based authentication, token CSRF pada aksi berbahaya (delete/POST).

- kerentanan_upload/
  - Perbedaan: versi `secure` memvalidasi ekstensi (jpg, png, gif, pdf), ukuran (maks 2MB), dan MIME type dengan `finfo_file()`; menyimpan file dengan nama acak.
  - Mitigasi: blocking eksekusi file di folder upload, validasi MIME + ekstensi, pembatasan ukuran, dan pemberian nama file acak. Juga sebaiknya simpan file upload di lokasi non-webroot atau pakai konfigurasi webserver untuk mencegah eksekusi PHP.

- sql_Injection/
  - Perbedaan: penggunaan `PDO` + prepared statements, password disimpan dengan `password_hash()` dan verifikasi dengan `password_verify()`.
  - Mitigasi: prepared statements, validasi input, penggunaan hashing untuk password, dan CSRF token untuk form sensitif.

- xss/
  - Perbedaan: komentar dan input pengguna di-escape sebelum ditampilkan. Safe pages menggunakan helper `esc_nl()` atau `htmlspecialchars()`.
  - Mitigasi: escape semua konten yang berasal dari pengguna; gunakan Content Security Policy (CSP) pada level header untuk lapisan pertahanan tambahan.

## Autentikasi session + UUID (yang baru ditambahkan)

Untuk folder `secure/modules` dibuat helper `secure/modules/auth.php` yang menyediakan:

- `uuid_v4()` — untuk membuat UUID (dipakai jika diperlukan).
- `login_user(array $user)` — menginisialisasi `$_SESSION['user']` dengan fields (id, username, full_name, uuid, token) dan set cookie `session_token` (httpOnly).
- `require_auth()` — guard yang memverifikasi kecocokan token cookie dengan token di session; jika gagal, redirect ke halaman login secure.
- `current_user()` — helper untuk membaca data user dari session.

Desain ini memadukan sesi server-side dengan cookie token httpOnly. Keuntungan: mudah untuk diimplementasikan dan cocok untuk demo. Keterbatasan dan catatan:

- Saat ini token disimpan hanya di session (volatile). Untuk kemampuan invalidasi remote atau multi-server, pertimbangkan menyimpan token di DB.
- Cookie `secure` flag diset `false` untuk pengembangan lokal (HTTP). Set ke `true` di produksi (HTTPS).
- Token expiry belum diterapkan — tambahkan timestamp `expires` pada session dan periksa di `require_auth()` untuk meningkatkan keamanan.

## Cara menguji (quick checks)

1. Jalankan webserver (Laragon) sehingga project dapat diakses.
2. Buat akun aman (jika belum ada):
   - `secure/modules/sql_Injection/create_user_safe.php`
3. Login di halaman aman:
   - `secure/modules/sql_Injection/login_safe.php`
   - Verifikasi: setelah login, lihat cookie `session_token` (HttpOnly — tidak terlihat via JS) dan session server-side (via debugging) memiliki `$_SESSION['user']` dengan token.
4. Akses halaman proteksi:
   - `secure/modules/broken_access_control/list.php` (harus mengizinkan akses jika login berhasil).
5. Coba skenario kegagalan:
   - Hapus atau ubah cookie `session_token` di devtools, reload halaman proteksi -> harus redirect ke login.
   - Submit form tanpa CSRF token atau dengan token salah -> server menolak.
   - Upload file berbahaya (mis. `.php`) -> server menolak karena ekstensi/MIME.

## Rekomendasi peningkatan (next steps)

- Persisten UUID per-user: tambahkan kolom `uuid` ke tabel `users_safe` dan assign saat registrasi. Ini membantu audit dan identifikasi.
- Token expiry & refresh: simpan expiry untuk token dan buat mekanisme refresh/renew.
- Server-side token store: simpan token aktif di DB (per-user) untuk kemampuan invalidasi (logout remote) dan audit.
- Hardening upload: simpan file upload di folder non-webroot, atau atur webserver (.htaccess / nginx config) untuk menolak eksekusi file di folder upload.
- CSP headers: tambahkan header Content-Security-Policy untuk meminimalkan kemungkinan XSS yang lolos.
- HTTPS: pastikan cookie `secure` diset `true` di produksi dan aktifkan HSTS.
- Logging & monitoring: catat peristiwa login, kegagalan otentikasi, dan upload berbahaya untuk forensik.

## Catatan developer / integrasi

- Di proyek ini ada juga `auth.php` dan `auth_simple.php` (pada root). `secure/modules/auth.php` adalah helper lokal untuk versi `secure/modules/*`. Jika ingin konsolidasi, kita dapat menggabungkan fungsi pdo_connect(), current_user(), dan login helpers agar satu sumber kebenaran.
- Beberapa file di `secure/` masih menggunakan helper lain (mis. `require_login()`); saya menambahkan `require_auth()` secara bertahap agar kompatibel dan tidak merusak alur yang ada.

## Referensi singkat mitigasi teknis

- SQL Injection: gunakan prepared statements (parameterized queries).
- XSS: escape output dengan `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')` dan gunakan `nl2br()` hanya pada data yang telah di-escape.
- CSRF: token per-session, kirim via hidden input, verifikasi saat menerima POST.
- Auth/session: gunakan session_regenerate_id(true) pada login, cookie HttpOnly, secure=true di HTTPS, dan token per-session untuk double-submit cookie atau verifikasi server-side.
- File upload: cek MIME dengan `finfo_file()`, cek ekstensi, cek ukuran, beri nama acak dan simpan di lokasi non-eksekusi.

---

Jika Anda mau, saya bisa:

- Menambahkan endpoint `logout.php` yang membersihkan session + cookie token; atau
- Menyimpan UUID permanen pada pendaftaran user (`create_user_safe.php`) dan menyesuaikan `login_user()` untuk menggunakan UUID dari DB; atau
- Menjalankan pemeriksaan sintaks PHP (`php -l`) pada file-file yang diubah (jika PHP tersedia di environment).

Beritahu mana yang mau saya lanjutkan.
