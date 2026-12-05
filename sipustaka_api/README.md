
# SiPustaka API (Tugas Praktikum Modul 11)

Zip ini berisi **project Laravel lengkap** (tanpa folder `vendor` dan `node_modules`, keduanya dibuat ulang oleh Composer di komputer Anda). Cara menjalankan cepat:

```
composer install
copy .env.example .env        (Mac/Linux: cp .env.example .env)
php artisan key:generate
php artisan migrate
php artisan serve
```

Struktur kode yang ditulis untuk tugas ini (sama seperti contoh Blog Post di modul):

```
app/Models/            Book.php, Loan.php
app/Http/Controllers/  AuthController.php, BookController.php, LoanController.php
app/Http/Requests/     Register, Login, StoreBook, UpdateBook, StoreLoan, UpdateLoan
database/migrations/   books, loans, tambah kolom cover
routes/api.php         daftar endpoint
config/cors.php        pengaturan CORS
postman/               SiPustaka_API.postman_collection.json
```

## Langkah menerapkan (urutan mengikuti modul)

### Langkah 1 - Buat project (modul Langkah 1-2)
```
composer create-project laravel/laravel sipustaka_api_nim
cd sipustaka_api_nim
code .
php artisan serve
```
Buka http://localhost:8000, harus tampil halaman Laravel. Biarkan terminal ini jalan; pakai terminal baru untuk perintah lain.

### Langkah 2 - Database (modul Langkah 3-5)
1. Nyalakan Apache dan MySQL di XAMPP.
2. phpMyAdmin (http://localhost/phpmyadmin) > Databases > nama `db_sipustaka`, collation `utf8mb4_unicode_ci` > Create.
3. Edit `.env`:
```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_sipustaka
DB_USERNAME=root
DB_PASSWORD=
```
4. `php artisan migrate` (tabel users, cache, jobs, sessions terbentuk). Screenshot untuk laporan.

### Langkah 3 - Aktifkan API + Sanctum (modul Langkah 10)
```
php artisan install:api
```
Pilih `yes` jika ditanya migration. Perintah ini membuat `routes/api.php` dan tabel `personal_access_tokens`.

### Langkah 4 - Error selalu JSON (modul Langkah 11)
Buka `bootstrap/app.php`, ubah bagian `withMiddleware` dan `withExceptions`:
```php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->redirectGuestsTo(fn () => null);
})
->withExceptions(function (Exceptions $exceptions): void {
    $exceptions->shouldRenderJsonWhen(
        fn ($request, $e) => $request->is('api/*')
    );
})
```

### Langkah 5 - Model User (modul Langkah 8 dan 26)
Buka `app/Models/User.php`, tambahkan:
```php
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;   // tambahkan HasApiTokens
    // ... kode lain tetap

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }
}
```

### Langkah 6 - Salin file dari zip
Salin isi folder zip ke project Anda (pilih **Replace** jika ditanya):
`app/`, `database/`, `routes/api.php`, `config/cors.php`.
Lakukan **setelah** Langkah 3, supaya `routes/api.php` buatan Laravel tertimpa file dari zip.

### Langkah 7 - Jalankan migration (modul Langkah 6-9 dan 34)
```
php artisan migrate
```
Hasil: tabel `books` (judul, penulis, penerbit, tahun_terbit, stok, cover_path, cover_name) dan `loans` (book_id, user_id, tanggal_pinjam, tanggal_kembali, status). Cek strukturnya di phpMyAdmin dan screenshot.

### Langkah 8 - CORS (modul Langkah 42-43, opsional untuk React)
Tambahkan di `.env`: `FRONTEND_URL=http://localhost:5173`. File `config/cors.php` sudah ada di zip. Lalu:
```
php artisan config:clear
```
Hentikan server (Ctrl+C) dan jalankan lagi `php artisan serve`.

### Langkah 9 - Cek route (modul Langkah 44)
```
php artisan route:list --path=api
```
Harus muncul **15 route**: register, login, me, logout, 5 route books (index, show, store, update, destroy), 1 route cover, dan 5 route loans.

### Langkah 10 - Pengujian di Postman
Import `postman/SiPustaka_API.postman_collection.json` (Import > pilih file). Variabel `base_url`, `token_budi`, `token_andi`, `book_id`, `loan_id` sudah disiapkan; token dan id tersimpan otomatis setelah login/tambah data. Untuk request upload, buka tab Body > form-data > pada baris `cover` klik **Select Files** lalu pilih gambar Anda.

Jalankan berurutan dan screenshot **setiap** hasilnya:

| No | Request | Hasil yang diharapkan |
|----|---------|-----------------------|
| 1 | Register Budi, Andi | 201 Created |
| 2 | Register email sama | 409 Conflict |
| 3 | Cek kolom password di phpMyAdmin | berawalan `$2y$` (hash) |
| 4 | Login Budi, Andi | 200, ada `access_token` |
| 5 | Login password salah | 401 |
| 6 | GET /api/books (tanpa token) | 200 |
| 7 | POST /api/books tanpa token | 401 |
| 8 | POST /api/books token Budi | 201 |
| 9 | POST /api/books stok "abc" / judul kosong | 422 |
| 10 | GET /api/books/9999 | 404 |
| 11 | PATCH /api/books/{id} | 200 |
| 12 | POST /api/books + file `cover` (jpg/png <= 2 MB) | 201, ada `cover_url` |
| 13 | GET /api/books/{id}/cover | 200, gambar tampil |
| 14 | POST /api/books/{id} + `_method=PATCH` + file baru | 200, sampul lama terhapus dari `storage/app/private/covers` |
| 15 | PATCH {"remove_cover": true} | 200, `cover_url` null |
| 16 | Upload file `.pdf` | 422, "Sampul harus berformat jpg, jpeg, atau png." |
| 17 | Upload file > 2 MB | 422, "Ukuran sampul maksimal 2 MB." |
| 18 | POST /api/loans token Budi | 201, stok buku berkurang 1 |
| 19 | PATCH/DELETE /api/loans/{id} token **Andi** | 403 |
| 20 | PATCH /api/loans/{id} token Budi, status Dikembalikan | 200, stok bertambah 1 |
| 21 | DELETE buku | 200, file sampul ikut terhapus |
| 22 | Logout lalu GET /api/auth/me | 200 lalu 401 |

Catatan: file `cover` tidak muncul di Postman sebagai nilai bawaan, jadi pilih sendiri filenya. Untuk mengubah buku **beserta file**, wajib POST + `_method=PATCH` (PHP tidak membaca file pada PATCH).

## Perilaku yang perlu Anda ketahui
- `GET /api/loans` dan `GET /api/loans/{id}` hanya menampilkan peminjaman milik pengguna yang login (milik orang lain: 403).
- Meminjam buku mengurangi `stok`; stok 0 ditolak dengan 422. Status diubah ke "Dikembalikan" menambah stok lagi. Bagian stok ini tambahan di luar soal; hapus jika dosen tidak memintanya.
- Tambah/ubah/hapus buku hanya butuh login (sesuai soal), tidak dibatasi per pemilik.

## Lampiran laporan (Format Pengumpulan Tugas)
- Push ke GitHub (jangan unggah `vendor` dan `.env`).
- Export Collection Postman: klik kanan koleksi > Export > JSON.
- Sampul, tujuan, alat bahan, langkah, hasil (screenshot Postman + phpMyAdmin), analisis, kesimpulan disusun sesuai bagian G modul.
