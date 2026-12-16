# REST API Katalog Sepatu

Implementasi tugas REST API dan Laravel Sanctum untuk **Dzaki Ainur Ridho**. API ini menyediakan katalog sepatu dengan atribut wajib `brand`, `type`, dan `size`.

## Teknologi

- Laravel 13
- Laravel Sanctum 4
- SQLite/MySQL melalui konfigurasi Laravel
- Pest untuk pengujian

## Menjalankan project

1. Install dependency:

   ```bash
   composer install
   ```

2. Salin `.env.example` menjadi `.env`, lalu atur koneksi database yang digunakan.

   ```bash
   copy .env.example .env
   php artisan key:generate
   ```

3. Jalankan migration dan masukkan lima data contoh:

   ```bash
   php artisan migrate --seed
   ```

4. Jalankan server lokal:

   ```bash
   php artisan serve
   ```

   URL dasar: `http://127.0.0.1:8000`

Jangan mengumpulkan file `.env`, password pribadi, atau token akses asli. Gunakan kredensial khusus untuk pengujian.

## Aturan data sepatu

| Atribut | Tipe | Validasi |
| --- | --- | --- |
| `brand` | string | wajib, maksimal 100 karakter |
| `type` | string | wajib, maksimal 100 karakter |
| `size` | integer | wajib, ukuran EU 20 sampai 50 |

`PUT` mewajibkan ketiga atribut. `PATCH` menerima satu atau lebih atribut. Request tanpa atribut atau dengan data tidak valid menghasilkan `422`.

## Endpoint

Semua endpoint menggunakan prefix `/api`. Kirim dan terima JSON dengan header `Accept: application/json`. Untuk endpoint terproteksi, kirim `Authorization: Bearer <token>` yang diterima dari register atau login.

| Method | Endpoint | Akses | Hasil |
| --- | --- | --- | --- |
| `POST` | `/api/register` | Public | Registrasi pengguna, `201` |
| `POST` | `/api/login` | Public | Login dan token Sanctum, `200` |
| `GET` | `/api/profile` | Protected | Profil pengguna aktif, `200` |
| `POST` | `/api/logout` | Protected | Cabut token aktif, `200` |
| `GET` | `/api/shoes` | Public | Seluruh sepatu, `200` |
| `GET` | `/api/shoes/{id}` | Public | Detail sepatu, `200` |
| `POST` | `/api/shoes` | Protected | Tambah sepatu, `201` |
| `PUT` | `/api/shoes/{id}` | Protected | Ganti seluruh atribut, `200` |
| `PATCH` | `/api/shoes/{id}` | Protected | Ubah sebagian atribut, `200` |
| `DELETE` | `/api/shoes/{id}` | Protected | Hapus sepatu, `204` |

### Register

`POST /api/register`

```json
{
  "name": "Dzaki Ainur Ridho",
  "email": "dzaki@example.test",
  "password": "Password123!",
  "password_confirmation": "Password123!"
}
```

Email harus unik; password minimal 8 karakter dan harus dikonfirmasi. Response `201` berisi `data.user` dan token sekali tampil.

### Login

`POST /api/login`

```json
{
  "email": "dzaki@example.test",
  "password": "Password123!",
  "device_name": "Postman"
}
```

Kredensial valid menghasilkan `200` beserta token. Kredensial salah menghasilkan `401`; input yang tidak lolos validasi menghasilkan `422`.

### Profile dan logout

Gunakan token bearer pada `GET /api/profile` dan `POST /api/logout`. Logout menghapus token yang sedang digunakan; token tersebut akan mendapat `401` pada request berikutnya.

### Contoh request CRUD

```json
{
  "brand": "Nike",
  "type": "Air Max",
  "size": 42
}
```

List dan detail memakai Laravel API Resource dengan struktur `data`. Jika ID tidak tersedia atau telah dihapus, API mengembalikan `404`. Validation error berstatus `422` dan menyertakan daftar `errors`; request tanpa token atau token tidak valid menghasilkan `401`.

## Data contoh

Seeder memasukkan minimal lima sepatu: Nike Air Force 1, Adidas Ultraboost, Converse Chuck Taylor All Star, New Balance 574 Core, dan Puma Suede Classic.

```bash
php artisan db:seed
```

Seeder menggunakan `firstOrCreate`, sehingga pemanggilan berulang tidak menggandakan record contoh.

## Pengujian

Jalankan semua feature test:

```bash
php artisan test --compact
```

`tests/Feature/ShoeApiTest.php` menguji seluruh 18 skenario wajib di instruksi, termasuk status response, validasi, perubahan database, token palsu, token setelah logout, dan seeder yang dapat dijalankan berulang.

## Postman

Import koleksi `postman/Shoe Catalog API.postman_collection.json`, jalankan server dan seeder terlebih dahulu, lalu jalankan request secara berurutan menggunakan Collection Runner. Koleksi membuat email uji unik untuk setiap run dan mengisi token/ID dari response secara otomatis.

Koleksi mencakup 18 skenario wajib beserta pemeriksaan status dan response. Simpan screenshot hasil eksekusi Postman di `screenshots/` sebelum pengumpulan. Pastikan screenshot tidak menampilkan token atau password asli.

## Bukti pengujian alternatif

Selain Postman, seluruh 18 skenario juga diuji langsung melalui HTTP menggunakan `fetch` bawaan Node.js. Hasil pengujian menunjukkan `18/18 HTTP scenarios passed`.

- `screenshots/Node-fetch-test-results.txt` berisi keluaran pengujian.
- `screenshots/Node-fetch-test-results.jpeg` adalah screenshot hasil pengujian.

## Struktur utama

- `app/Models/Shoe.php` dan migration `create_shoes_table`
- `app/Http/Controllers/Api/` untuk autentikasi dan CRUD
- `app/Http/Requests/Api/` untuk validasi
- `app/Http/Resources/ShoeResource.php` untuk format response katalog
- `routes/api.php` untuk endpoint public dan `auth:sanctum`
- `database/seeders/ShoeSeeder.php` untuk data contoh
- `postman/` untuk koleksi pengujian Postman
