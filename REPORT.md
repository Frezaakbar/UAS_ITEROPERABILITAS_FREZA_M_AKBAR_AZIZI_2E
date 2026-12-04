# Laporan Praktikum — API Event (Authentikasi, Otorisasi, CRUD, Validation, Unit & Integration Testing)

## Identitas Mahasiswa

| Keterangan | Data |
| :--- | :--- |
| **Nama** | Freza M Akbar Azizi |
| **NIM** | 362558302076 |
| **Kelas** | `[Isi Kelas, misal: TRPL 3A]` |
| **Mata Kuliah** | Interprobabilitas (Semester 3 — TRPL) |

---

## 1. Tujuan Praktikum

1. Membangun REST API **Event** menggunakan **Laravel** (`v13.31.0`, PHP `8.4.24`) yang mencakup **Authentikasi** (Laravel Sanctum), **Otorisasi** (Token Abilities & kepemilikan data), **CRUD**, dan **Validation**.
2. Mengimplementasikan **Unit Testing** dan **Integration/Feature Testing** menggunakan **Pest PHP** (`v5.1.4`) dan `pestphp/pest-plugin-laravel` (`v5.0.1`), mengikuti pola dari referensi [`mattripaldi/praktikum-api`](https://github.com/mattripaldi/praktikum-api).

---

## 2. Arsitektur & Cakupan Implementasi

| Komponen | Status | Implementasi |
| :--- | :--- | :--- |
| **Authentikasi** | Terpenuhi | Laravel Sanctum (`HasApiTokens` pada `User`, `AuthController`: `register`, `login`, `profile`, `logout`, middleware `auth:sanctum`) |
| **Otorisasi** | Terpenuhi | Token Abilities (`events:read`, `events:create`, `events:update`, `events:delete` via alias `abilities` / `ability` di `bootstrap/app.php`) dan kepemilikan `user_id` (`EventOwnership::allows()` & `EventController::ensureOwner()`) |
| **CRUD** | Terpenuhi | `EventController` (`index`, `show`, `store`, `update`, `destroy`) pada `/api/events` |
| **Validation** | Terpenuhi | `$request->validate(...)` pada `AuthController` (`register`, `login`) dan `Validator::make(...)` pada `EventController` (`store`, `update`) |
| **Integration Testing** | Terpenuhi | `tests/Feature/Api/AuthTest.php` dan `tests/Feature/Api/EventCrudTest.php` |
| **Unit Testing** | Terpenuhi | `tests/Unit/EventPricingTest.php` dan `tests/Unit/EventOwnershipTest.php` |

---

## 3. Struktur Database & Relasi

### 3.1 Tabel `users` & `events`
- `database/migrations/2026_09_14_134228_create_e_v_e_n_t_s_table.php` mendefinisikan tabel `events` dengan primary key `kode_event` (`string`, non-incrementing), `nama_event`, `penyelenggara`, `lokasi`, `harga_tiket`, dan `timestamps`.
- `database/migrations/2026_12_04_030500_add_role_and_event_owner.php` menambahkan:
  - kolom `role` (`string`, nullable) pada tabel `users`
  - kolom `user_id` (`foreignId` nullable ke `users.id`, `nullOnDelete`) pada tabel `events`
- Relasi model:
  - `App\Models\User::events(): HasMany` (`app/Models/User.php`) beserta trait `Laravel\Sanctum\HasApiTokens`
  - `App\Models\Event::user(): BelongsTo` (`app/Models/Event.php`)

---

## 4. Daftar Endpoint API (`routes/api.php`)

### 4.1 Authentikasi (`App\Http\Controllers\Api\AuthController`)

| Method | Endpoint | Middleware | Keterangan |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/register` | Publik | Registrasi akun baru (`name`, `email`, `password`, `password_confirmation`, opsional `role`) -> HTTP `201` |
| `POST` | `/api/login` | Publik | Login dan membuat Bearer Token dengan `mode` (`read`, `edit`, `delete`, atau default `manage`) -> HTTP `200` |
| `GET` | `/api/profile` | `auth:sanctum` | Menampilkan profil user yang sedang login -> HTTP `200` / `401` |
| `POST` | `/api/logout` | `auth:sanctum` | Mencabut token akses yang sedang digunakan -> HTTP `200` / `401` |

### 4.2 CRUD & Otorisasi Event (`App\Http\Controllers\EventController`)

Seluruh endpoint berada dalam grup `auth:sanctum` dan dilindungi middleware token abilities (`abilities:...`) serta pengecekan kepemilikan `user_id` (`403` jika bukan pemilik pada `show`, `update`, `destroy`):

| Method | Endpoint | Ability Middleware | Controller | Status Code |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/api/events` | `abilities:events:read` | `index` | `200` / `401` / `403` |
| `GET` | `/api/events/{kode_event}` | `abilities:events:read` | `show` | `200` / `401` / `403` / `404` |
| `POST` | `/api/events` | `abilities:events:create` | `store` | `201` / `400` / `401` / `403` |
| `PUT` / `PATCH` | `/api/events/{kode_event}` | `abilities:events:update` | `update` | `200` / `400` / `401` / `403` / `404` |
| `DELETE` | `/api/events/{kode_event}` | `abilities:events:delete` | `destroy` | `200` / `401` / `403` / `404` |

Pemetaan `mode` login ke abilities token:
- `read`: `['events:read']`
- `edit`: `['events:read', 'events:update']`
- `delete`: `['events:read', 'events:delete']`
- `manage` (default): `['events:read', 'events:create', 'events:update', 'events:delete']`

---

## 5. Implementasi Testing

### 5.1 Unit Testing
1. `app/Support/EventPricing.php` & `tests/Unit/EventPricingTest.php`:
   - Menguji `EventPricing::isFree()` (3 dataset) dan `EventPricing::totalPrice()` (4 dataset).
2. `app/Support/EventOwnership.php` & `tests/Unit/EventOwnershipTest.php`:
   - Menguji `EventOwnership::allows(int $userId, ?int $ownerId): bool` dengan 3 dataset (`pemilik`, `pengguna lain`, `tanpa owner`).

### 5.2 Integration Testing
Menggunakan SQLite `:memory:` (`phpunit.xml`), `RefreshDatabase` (`tests/Pest.php`), dan `Database\Factories\EventFactory`:
1. `tests/Feature/Api/AuthTest.php`:
   - Registrasi berhasil (`201` + hash password) & gagal validasi (`422`)
   - Login untuk semua mode abilities (`read`, `edit`, `delete`, `manage`) & login kredensial salah (`422`)
   - Akses `/api/profile` dengan token (`200`) dan tanpa token (`401`)
   - Logout mencabut token dari `personal_access_tokens` (`200`)
2. `tests/Feature/Api/EventCrudTest.php`:
   - Penolakan akses tanpa autentikasi (`401`)
   - Create event dengan ability `events:create` (`201`, menyimpan `user_id`), penolakan tanpa ability (`403`), dan gagal validasi (`400`)
   - List & show event dengan ability `events:read`, penolakan tanpa ability (`403`), penolakan akses milik user lain (`403`), dan data tidak ditemukan (`404`)
   - Update & delete event milik sendiri dengan ability yang sesuai (`200`), serta penolakan untuk user lain atau token tanpa ability (`403`)

---

## 6. Hasil Verifikasi

### 6.1 Pest Test Suite
Perintah:
```bash
php artisan test --compact
```
Hasil:
- **Status**: `passed`
- **Total Tests**: `34` (`34 passed`)
- **Total Assertions**: `94`
- **Durasi**: `2764 ms`

### 6.2 Laravel Pint
Perintah:
```bash
php vendor/bin/pint app/Http/Controllers/Api/AuthController.php --format agent
```
(dan pemeriksaan seluruh file baru/diubah sebelumnya) — hasil: **`passed`**.

### 6.3 Static Analysis (`PHPStan` / `Larastan`)
Perintah:
```bash
php vendor/bin/phpstan analyse --memory-limit=512M
```
Hasil:
- **0 error** pada seluruh file di `app/`, `bootstrap/app.php`, `database/`, dan `routes/`.
- 1 error bawaan (pre-existing) pada `config/sanctum.php` baris 21.

---

## 7. Kesimpulan

Project **Event API** kini telah memenuhi keenam aspek: **Authentikasi** (Sanctum), **Otorisasi** (token abilities & kepemilikan `user_id`), **CRUD**, **Validation**, **Integration Testing**, dan **Unit Testing**. Seluruh 34 test (94 assertion) lulus tanpa error.
