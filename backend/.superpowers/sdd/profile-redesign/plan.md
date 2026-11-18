# Manajemen Profil Pegawai — Rencana Implementasi

> Tujuan: Mengimplementasikan fitur Manajemen Profil Pegawai sesuai task user — 2 tab tetap (Profil Dosen + Profil Struktural) untuk SEMUA role, dengan perbaikan NIDK, foto sync, legacy cleanup, dual-profile validation, dan test coverage.

**Arsitektur:** Laravel MVC + React SPA (tanpa perubahan). Semua perubahan bersifat tambahan/perbaikan, bukan refactoring.

**Spekifikasi:** Task yang diberikan user (pasted_content e3cc) + Kebutuhanfungsional.md + RULES.md

## Task

### Task 1: Field NIDK di profils_dosen
- Migrasi: tambah kolom `nidk` string(20) nullable unique ke `profils_dosen`
- Model `ProfilDosen`: tambah `nidk` ke guarded
- Controller `ProfileDosenController`: validasi NIDK
- Frontend: input NIDK di form dosen

### Task 2: Sync foto_path saat upload dokumen tipe Foto
- `DocumentController::store()`: setelah create, jika document_type === 'Foto' → update employee.foto_path

### Task 3: Hapus migration kosong sk_tables
- Hapus/rename `2026_11_16_014051_create_sk_tables.php`

### Task 4: Cleanup referensi legacy employee_functionals
- `ProfileEducationController`: ganti `functional()->updateOrCreate` dengan `strukturalProfil()->updateOrCreate`

### Task 5: Dual-profile validation
- `ProfileDosenController`: guard 403 jika non-dosen dan non-HRD akses profil dosen
- `ProfileController`: validasi konsistensi flag is_dosen vs keberadaan baris

### Task 6: Test coverage — 8 test baru
- ProfileDosenSkTest, ProfileStrukturalSkTest, ProfileCertificationTest
- ProfileDualModeTest, ProfileNidnUniqueTest, ProfileAutoCreateTest
- ProfilePhotoUploadTest, ProfileDualValidationTest

### Task 7: Frontend — 2 tab tetap (Profil Dosen + Profil Struktural)
- Ubah `ProfilePage.tsx`: hapus logika tab dinamis, selalu 2 tab
- Empty state untuk profil yang belum diisi
- Tambah input NIDK
