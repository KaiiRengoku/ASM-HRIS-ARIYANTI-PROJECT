# Spec: Sistem Dua Profil Pegawai — ASM HRIS

Tanggal: 2026-11-16

---

## 1. Latar Belakang

Sistem saat ini menumpuk semua data kepegawaian (dosen dan struktural) dalam satu struktur tabel yang tidak memisahkan concern masing-masing profil. Contoh: `employee_functionals` menyatu antara pangkat/golongan (untuk struktural) dan riwayat penelitian (untuk dosen). Riwayat SK juga digabung tanpa membedakan sumbernya.

Spesifikasi ini merombak ulang modul profil agar mendukung dua jenis profil secara eksplisit:

- **Profil Dosen** — data akademik & fungsional
- **Profil Struktural** — data jabatan & administratif

Satu pegawai dapat memiliki kedua profil sekaligus (mis. Direktur yang juga dosen).

---

## 2. Batasan Lingkup

**Termasuk:**
- Perubahan database (migration + model baru)
- Controller REST API baru untuk dua profil
- Re-write halaman frontend `ProfilePage.tsx`
- Depresiasi controller lama (`ProfileController`, `ProfileFunctionalController`, dll.)

**Tidak termasuk (luar scope):**
- Form input pegawai oleh HRD (Form Pegawai)
- Dashboard
- Modul cuti/izin
- Autentikasi & authorization (tetap pakai role yang ada)

---

## 3. Struktur Database Baru

### 3.1 Tabel Shared (Data Diri Utama)

Tetap menggunakan tabel `employees` yang sudah ada. Tambah satu kolom penanda profil:

```sql
ALTER TABLE employees ADD COLUMN has_dosen_profile BOOLEAN DEFAULT FALSE;
ALTER TABLE employees ADD COLUMN has_structural_profile BOOLEAN DEFAULT FALSE;
```

Kedua flag ini diisi otomatis berdasarkan keberadaan baris di tabel profil masing-masing (bukan input manual).

Kolom `nip`, `nidn`, `is_dosen` tetap ada tapi peran `is_dosen` kini beralih ke keberadaan baris `profils_dosen`.

### 3.2 Tabel Baru: `fakultas`

```sql
CREATE TABLE fakultas (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

### 3.3 Tabel Baru: `program_studi`

```sql
CREATE TABLE program_studi (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL,
    name VARCHAR(150) NOT NULL,
    fakultas_id BIGINT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (fakultas_id) REFERENCES fakultas(id) ON DELETE SET NULL
);
```

### 3.4 Tabel Baru: `profils_dosen`

Satu baris per pegawai (one-to-one).

```sql
CREATE TABLE profils_dosen (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employee_id BIGINT UNSIGNED NOT NULL UNIQUE,
    nidn VARCHAR(20) NOT NULL UNIQUE,
    fakultas_id BIGINT UNSIGNED NULL,
    program_studi_id BIGINT UNSIGNED NULL,
    jabatan_fungsional ENUM('Asisten Ahli','Lektor','Lektor Kepala','Guru Besar') NULL,
    tmt_jabatan_fungsional DATE NULL,
    bidang_keahlian VARCHAR(150) NULL,
    unit_kerja VARCHAR(150) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
    FOREIGN KEY (fakultas_id) REFERENCES fakultas(id) ON DELETE SET NULL,
    FOREIGN KEY (program_studi_id) REFERENCES program_studi(id) ON DELETE SET NULL,
    CONSTRAINT uq_nidn UNIQUE (nidn)
);
```

### 3.5 Tabel Baru: `profils_struktural`

Satu baris per pegawai (one-to-one).

```sql
CREATE TABLE profils_struktural (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employee_id BIGINT UNSIGNED NOT NULL UNIQUE,
    status_kepegawaian ENUM('Tetap','Tidak Tetap') NULL,
    pangkat VARCHAR(100) NULL,  -- DIHAPUS OTONOMIS: field read-only, diisi dari role
    golongan_ruang VARCHAR(50) NULL,
    tmt_pangkat DATE NULL,
    sertifikasi TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
);
```

**Catatan:** Field `pangkat` sengaja dipertahankan sebagai read-only display (diisi otomatis dari role), bukan dihapus dari tabel. Ini menjaga konsistensi dengan migration down yang aman.

### 3.6 Tabel Baru: `profils_dosen_sk`

Riwayat SK khusus dosen (Fungsional & PAK).

```sql
CREATE TABLE profils_dosen_sk (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    profils_dosen_id BIGINT UNSIGNED NOT NULL,
    jenis_sk ENUM('JABATAN_FUNGSIONAL','ANGKA_KREDIT_PAK') NOT NULL,
    nomor_sk VARCHAR(100) NULL,
    tanggal_sk DATE NULL,
    tmt DATE NULL,
    pejabat_penetap VARCHAR(150) NULL,
    keterangan TEXT NULL,
    document_id BIGINT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (profils_dosen_id) REFERENCES profils_dosen(id) ON DELETE CASCADE,
    FOREIGN KEY (document_id) REFERENCES employee_documents(id) ON DELETE SET NULL
);
```

### 3.7 Tabel Baru: `profils_struktural_sk`

Riwayat SK jabatan struktural.

```sql
CREATE TABLE profils_struktural_sk (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    profils_struktural_id BIGINT UNSIGNED NOT NULL,
    nomor_sk VARCHAR(100) NULL,
    tanggal_sk DATE NULL,
    tmt DATE NULL,
    jabatan AS JSON NULL COMMENT 'jabatan_lama dan jabatan_baru',
    pejabat_penetap VARCHAR(150) NULL,
    keterangan TEXT NULL,
    document_id BIGINT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (profils_struktural_id) REFERENCES profils_struktural(id) ON DELETE CASCADE,
    FOREIGN KEY (document_id) REFERENCES employee_documents(id) ON DELETE SET NULL
);
```

**Penjelasan struktur `jabatan` JSON:** Untuk mempertahankan konteks historis, setiap entri SK struktural menyimpan jabatan lama dan jabatan baru yang tercakup dalam SK tersebut. Format:
```json
{"dari":"Kabag Keuangan","ke":"Direktur"}
```

### 3.8 Tabel yang Digunakan Bersama

| Tabel Lama | Fungsi | Status |
|-----------|--------|--------|
| `employee_educations` | Riwayat pendidikan S1/S2/S3 | **Digunakan bersama** (tidak diubah) |
| `employee_certifications` | Sertifikat/Pelatihan/Seminar/Nonformal | **Digunakan bersama** (tidak diubah) |
| `employee_position_histories` | Riwayat jabatan struktural | **Diganti** → migrasi data ke `profils_struktural_sk` |
| `employee_sk_records` | SK Fungsional & PAK (lama) | **Dipindahkan** → `profils_dosen_sk` + `profils_struktural_sk` |
| `teaching_assignments` | Mata kuliah dosen | **Digunakan bersama** (tidak diubah, relasi ke employee_id tetap) |
| `employee_functionals` | Data fungsional campur aduk | **Diganti** → `profils_dosen` (riset) + `profils_struktural` (pangkat/status) |

### 3.9 Migrasi Data (Data Migration)

Sebelum menghapus tabel lama, jalankan migrasi pemindahan data:

1. **Dari `employee_functionals` → `profils_dosen`**:
   - `riwayat_penelitian_pengabdian` → pindah ke `profils_dosen`
   - Baris dengan `employee_id` yang punya `position.code = 'DOSEN'` atau user punya role DOSEN → masuk `profils_dosen`

2. **Dari `employee_functionals` → `profils_struktural`**:
   - Field `status_kepegawaian_detail`, `golongan_ruang`, `tmt_pangkat`, `sertifikasi` → pindah ke `profils_struktural`
   - Baris yang bukan dosen → masuk `profils_struktural`

3. **Dari `employee_sk_records` → dua tabel baru**:
   - `jenis_sk IN ('JABATAN_FUNGSIONAL','ANGKA_KREDIT_PAK')` → `profils_dosen_sk` (join via `profils_dosen.employee_id`)
   - `jenis_sk = 'KENAIKAN_PANGKAT'` → tetap di `profils_struktural_sk` (dengan adaptasi kolom)

4. **Dari `employee_position_histories` → `profils_struktural_sk`**:
   - Konversi `jabatan`, `unit_kerja`, `no_sk`, `start_date`, `end_date` → format JSON jabatan + field SK

5. **Setelah migrasi selesai**, set flag `has_dosen_profile` / `has_structural_profile` di tabel `employees` berdasarkan apakah baris di tabel profil baru sudah ada.

---

## 4. Model Eloquent Baru

### 4.1 `Fakultas` (Model + Migration)
```php
// app/Models/Fakultas.php
class Fakultas extends Model {
    protected $table = 'fakultas';
    public function programStudis() { return $this->hasMany(ProgramStudi::class); }
    public function dosenProfiles() { return $this->hasMany(ProfilDosen::class); }
}
```

### 4.2 `ProgramStudi` (Model + Migration)
```php
// app/Models/ProgramStudi.php
class ProgramStudi extends Model {
    protected $table = 'program_studi';
    public function fakultas() { return $this->belongsTo(Fakultas::class); }
    public function dosenProfiles() { return $this->hasMany(ProfilDosen::class); }
}
```

### 4.3 `ProfilDosen` (Model + Migration)
```php
// app/Models/ProfilDosen.php
class ProfilDosen extends Model {
    protected $table = 'profils_dosen';
    protected $fillable = ['employee_id','nidn','fakultas_id','program_studi_id',
        'jabatan_fungsional','tmt_jabatan_fungsional','bidang_keahlian','unit_kerja'];
    public function employee() { return $this->belongsTo(Employee::class); }
    public function fakultas() { return $this->belongsTo(Fakultas::class); }
    public function programStudi() { return $this->belongsTo(ProgramStudi::class); }
    public function skRecords() { return $this->hasMany(ProfilDosenSk::class); }
}
```

### 4.4 `ProfilStruktural` (Model + Migration)
```php
// app/Models/ProfilStruktural.php
class ProfilStruktural extends Model {
    protected $table = 'profils_struktural';
    protected $fillable = ['employee_id','status_kepegawaian','golongan_ruang',
        'tmt_pangkat','sertifikasi'];
    // pangkat diisi otomatis dari role, tidak fillable
    public function employee() { return $this->belongsTo(Employee::class); }
    public function skRecords() { return $this->hasMany(ProfilStrukturalSk::class); }
}
```

### 4.5 `ProfilDosenSk` (Model + Migration)
```php
// app/Models/ProfilDosenSk.php
class ProfilDosenSk extends Model {
    protected $table = 'profils_dosen_sk';
    const JENIS = ['JABATAN_FUNGSIONAL','ANGKA_KREDIT_PAK'];
    protected $fillable = ['profils_dosen_id','jenis_sk','nomor_sk','tanggal_sk',
        'tmt','pejabat_penetap','keterangan','document_id'];
    public function profilDosen() { return $this->belongsTo(ProfilDosen::class); }
    public function document() { return $this->belongsTo(EmployeeDocument::class); }
}
```

### 4.6 `ProfilStrukturalSk` (Model + Migration)
```php
// app/Models/ProfilStrukturalSk.php
class ProfilStrukturalSk extends Model {
    protected $table = 'profils_struktural_sk';
    protected $casts = ['jabatan' => 'array'];
    protected $fillable = ['profils_struktural_id','nomor_sk','tanggal_sk',
        'tmt','jabatan','pejabat_penetap','keterangan','document_id'];
    public function profilStruktural() { return $this->belongsTo(ProfilStruktural::class); }
    public function document() { return $this->belongsTo(EmployeeDocument::class); }
}
```

### 4.7 Update Model `Employee`

Tambahkan relasi:
```php
public function dosenProfil() { return $this->hasOne(ProfilDosen::class); }
public function strukturalProfil() { return $this->hasOne(ProfilStruktural::class); }

// Helper
public function hasDosenProfil(): bool { return $this->dosenProfil()->exists(); }
public function hasStrukturalProfil(): bool { return $this->strukturalProfil()->exists(); }
```

### 4.8 Update Model `User`

Tambahkan helper:
```php
public function hasDosenProfil(): bool { return $this->employee?->hasDosenProfil() ?? false; }
public function hasStrukturalProfil(): bool { return $this->employee?->hasStrukturalProfil() ?? false; }
```

---

## 5. API Endpoints Baru

Semua endpoint berada di route group `auth:sanctum` dan `/api`.

### 5.1 Profil Dosen

| Method | Endpoint | Deskripsi |
|--------|----------|-----------|
| GET | `/api/profile/dosen` | Ambil profil dosen user saat ini |
| PUT | `/api/profile/dosen` | Update profil dosen (nidn, fakultas, prodi, jabatan fungsional, unit kerja) |
| GET | `/api/profile/dosen/sk` | Daftar SK dosen (Fungsional + PAK) |
| POST | `/api/profile/dosen/sk` | Tambah SK dosen |
| PUT | `/api/profile/dosen/sk/{id}` | Edit SK dosen |
| DELETE | `/api/profile/dosen/sk/{id}` | Hapus SK dosen |

### 5.2 Profil Struktural

| Method | Endpoint | Deskripsi |
|--------|----------|-----------|
| GET | `/api/profile/struktural` | Ambil profil struktural user saat ini |
| PUT | `/api/profile/struktural` | Update profil struktural (status, golongan, TMT pangkat, sertifikasi) |
| GET | `/api/profile/struktural/sk` | Daftar SK jabatan |
| POST | `/api/profile/struktural/sk` | Tambah SK jabatan |
| PUT | `/api/profile/struktural/sk/{id}` | Edit SK jabatan |
| DELETE | `/api/profile/struktural/sk/{id}` | Hapus SK jabatan |
| GET | `/api/profile/struktural/position-histories` | Riwayat jabatan (diganti oleh SK list di atas) |
| POST | `/api/profile/struktural/position-histories` | Tambah riwayat jabatan baru |

### 5.3 Data Shared (tetap sama)

| Method | Endpoint | Deskripsi |
|--------|----------|-----------|
| GET | `/api/profile` | Data diri utama + badge profil (existing) |
| PUT | `/api/profile` | Update data diri utama (existing) |
| GET | `/api/profile/education` | Pendidikan S1/S2/S3 (existing) |
| PUT | `/api/profile/education` | Update pendidikan (existing) |
| GET | `/api/profile/certifications` | Sertifikat/Pelatihan/Seminar (existing) |
| POST | `/api/profile/certifications` | Tambah sertifikat (existing) |
| GET | `/api/profile/teaching-assignments` | Mata kuliah (existing) |
| POST | `/api/profile/teaching-assignments` | Tambah mata kuliah (existing) |
| POST | `/api/profile/password` | Ganti password (existing) |

### 5.4 Hak Akses

- **Pegawai biasa**: hanya CRUD data dirinya sendiri
- **HRD**: CRUD semua pegawai (sama seperti pola `canManage()` di controller lama)
- Validasi pada backend, bukan hanya menyembunyikan tombol di frontend

---

## 6. Frontend — Struktur Halaman

Halaman tetap di `/profile` (route unchanged), tapi komponen di-rebuild total.

### 6.1 Tab Navigation

| Tab | Kondisi | Konten |
|-----|---------|--------|
| **Data Diri** | Semua | NIK, nama, email, NIP, NIDN (jika dosen), alamat, kontak, foto, masa kerja (otomatis hitung) |
| **Profil Dosen** | `hasDosenProfil == true` | NIDN, fakultas, prodi, jabatan fungsional, unit kerja, riwayat SK, riwayat pendidikan, pelatihan/seminar, sertifikat |
| **Profil Struktural** | `hasStrukturalProfil == true` | Status kepegawaian, golongan ruang, TMT pangkat, sertifikasi, riwayat SK jabatan, riwayat pendidikan, pelatihan/seminar, sertifikat |
| **Mata Kuliah** | `hasDosenProfil == true` | Daftar matkul (same as existing) |
| **Export Biodata** | Semua | Tombol unduh PDF & Word (existing) |

### 6.2 Aturan Tampilan

- Jika pegawai hanya dosen → hanya muncul tab "Data Diri" + "Profil Dosen" + "Mata Kuliah" + "Export"
- Jika pegawai hanya struktural → hanya muncul tab "Data Diri" + "Profil Struktural" + "Export"
- Jika keduanya → semua tab muncul
- Form kosong tidak ditampilkan (hanya form terkait profil yang aktif)

### 6.3 Masa Kerja

Dihitung otomatis di frontend dari `tanggal_masuk_kerja`:
```ts
function hitungMasaKerja(tanggalMasuk: string): string {
  const start = parseDate(tanggalMasuk);
  const now = new Date();
  const years = now.getFullYear() - start.getFullYear();
  const months = now.getMonth() - start.getMonth();
  return `${years} tahun ${months} bulan`;
}
```
Tidak disimpan di database.

### 6.4 Pangkat Otomatis

Sama seperti sekarang: `PANGKAT_BY_ROLE` map di frontend, dikirim ke backend sebagai read-only value. Tidak bisa diedit manual.

---

## 7. File yang Berubah

### 7.1 Backend (Baru)

| File | Aksi |
|------|------|
| `database/migrations/*_create_fakultas_table.php` | Buat baru |
| `database/migrations/*_create_program_studi_table.php` | Buat baru |
| `database/migrations/*_create_profils_dosen_table.php` | Buat baru |
| `database/migrations/*_create_profils_struktural_table.php` | Buat baru |
| `database/migrations/*_create_profils_dosen_sk_table.php` | Buat baru |
| `database/migrations/*_create_profils_struktural_sk_table.php` | Buat baru |
| `database/migrations/*_migrate_legacy_profile_data.php` | Buat baru (migrasi data) |
| `app/Models/Fakultas.php` | Buat baru |
| `app/Models/ProgramStudi.php` | Buat baru |
| `app/Models/ProfilDosen.php` | Buat baru |
| `app/Models/ProfilStruktural.php` | Buat baru |
| `app/Models/ProfilDosenSk.php` | Buat baru |
| `app/Models/ProfilStrukturalSk.php` | Buat baru |
| `app/Http/Controllers/ProfileDosenController.php` | Buat baru |
| `app/Http/Controllers/ProfileStrukturalController.php` | Buat baru |
| `app/Http/Controllers/ProfileDosenSkRecordController.php` | Buat baru |
| `app/Http/Controllers/ProfileStrukturalSkRecordController.php` | Buat baru |
| `routes/api.php` | Edit (tambah route baru) |

### 7.2 Backend (Edit Existing)

| File | Perubahan |
|------|-----------|
| `app/Models/Employee.php` | Tambah relasi `dosenProfil()`, `strukturalProfil()`, helper method |
| `app/Models/User.php` | Tambah helper `hasDosenProfil()`, `hasStrukturalProfil()` |
| `app/Http/Controllers/ProfileController.php` | Remove (diganti oleh controller baru) |
| `app/Http/Controllers/ProfileFunctionalController.php` | Remove |
| `app/Http/Controllers/ProfileSkRecordController.php` | Remove |
| `app/Http/Controllers/ProfilePositionHistoryController.php` | Remove |
| `database/migrations/*_create_employee_profile_tables.php` | **Tetap ada** (tidak di-drop — tabel lama masih bisa dibaca selama transisi) |

### 7.3 Frontend (Rewrite)

| File | Perubahan |
|------|-----------|
| `frontend/src/features/profile/pages/ProfilePage.tsx` | Rewrite total |
| `frontend/src/routes/router.tsx` | Tambah route baru jika diperlukan (opsional) |

### 7.4 Frontend (Tetap)

| File | Status |
|------|--------|
| `ProfilePage.test.tsx` | Update sesuai perubahan struktur |
| `ChangePasswordPage.tsx` | Tidak berubah |

---

## 8. Tahapan Implementasi

### Tahap 1 — Database (Migration + Seed)
1. Buat migrasi tabel baru (`fakultas`, `program_studi`, `profils_dosen`, `profils_struktural`, `profils_dosen_sk`, `profils_struktural_sk`)
2. Jalankan migrasi
3. Buat seeder data awal untuk `fakultas` dan `program_studi` (data contoh dari struktur organisasi ASM)
4. Buat migrasi perpindahan data dari tabel lama ke tabel baru
5. Jalankan migrasi perpindahan data
6. Verifikasi: cek jumlah baris sebelum-sesudah migrasi

### Tahap 2 — Model + Controller Backend
1. Buat 6 model baru + update `Employee` & `User`
2. Buat 4 controller baru (Dosen, Struktural, Dosen SK, Struktural SK)
3. Terapkan validasi & authorization (HRD vs self-service)
4. Tambah route di `api.php`
5. Tes API menggunakan Postman atau test suite (Pest)

### Tahap 3 — Frontend ProfilePage
1. Re-write `ProfilePage.tsx` dengan tab navigation baru
2. Integrasikan dengan API endpoints baru
3. Implementasikan masa kerja otomatis (hitung dari tanggal masuk kerja)
4. Implementasikan pangkat otomatis (read-only dari role)
5. Implementasikan conditional rendering per tipe profil
6. Tes UI: Pegawai dosen only / struktural only / double profile

### Tahap 4 — Integration & Testing
1. Test case: pegawai dosen saja
2. Test case: pegawai struktural saja
3. Test case: pegawai double profile (direktur + dosen)
4. Test case: edit & hapus data profil
5. Test case: upload dokumen SK
6. Test case: akses permission (HRD vs pegawai biasa)
7. Regression test: pastikan fitur lama (cuti, dashboard) tidak rusak

---

## 9. Acceptance Criteria

- [ ] Tabel `profils_dosen`, `profils_struktural`, `profils_dosen_sk`, `profils_struktural_sk`, `fakultas`, `program_studi` terbuat dan terisi data
- [ ] Satu pegawai bisa memiliki profil Dosen saja, Struktural saja, atau keduanya
- [ ] API endpoint `/api/profile/dosen` mengembalikan data profil dosen yang benar
- [ ] API endpoint `/api/profile/struktural` mengembalikan data profil struktural yang benar
- [ ] Riwayat SK dosen dan struktural tersimpan terpisah
- [ ] Riwayat pendidikan, sertifikat, pelatihan, seminar tetap berfungsi (satu data shared)
- [ ] Masa kerja dihitung otomatis dan ditampilkan dengan benar
- [ ] Pangkat ditampilkan otomatis dari role (readonly)
- [ ] Unit kerja diambil otomatis dari posisi saat ini
- [ ] NIDN wajib unik (tidak boleh ganda)
- [ ] HRD bisa mengelola data semua pegawai, pegawai biasa hanya datanya sendiri
- [ ] Penghapusan profil struktural tidak menghapus profil dosen (dan sebaliknya)
- [ ] Data existing dari tabel lama berhasil dimigrasikan (no data loss)
- [ ] Fitur lama (cuti, dashboard, notifikasi) tidak mengalami regresi

---

## 10. Aspek Keamanan

- Semua endpoint dilindungi middleware `auth:sanctum`
- Autorisasi berbasis role (`HRD` bisa semua, selain itu hanya diri sendiri)
- Validasi tipe & ukuran file upload (PDF/JPG/PNG, maks 10MB)
- NIDN unique constraint mencegah duplikasi
- `cascadeOnDelete` hanya pada relasi child (SK record), data diri utama (`employees`) tidak pernah soft-delete melalui profil
