# SDD ledger — plan: docs/superpowers/plans/2026-11-16-profile-redesign.md

Task 1: complete (NIDK: migrasi add_nidk_to_profils_dosen + model + controller + frontend)
Task 2: complete (DocumentController: sync foto_path saat upload tipe Foto)
Task 3: complete (hapus migration sk_tables kosong → terganti migrasi NIDK)
Task 4: complete (ProfileEducationController: functional() → strukturalProfil())
Task 5: complete (ProfileDosenController: guard 403 non-dosen/non-HRD di show/update/destroy)
Task 6: complete (8 test baru, suite 170/170 pass)
Task 7: complete (ProfilePage.tsx: 2 tab tetap dosen+struktural, empty state, input NIDK; vite build sukses)

Ruling: FK relasi SK — default Laravel Eloquent mencari profil_dosen_id/profil_struktural_id (drop suffix),
  tapi kolom DB-nya profils_dosen_id/profils_struktural_id → hasMany/belongsTo di 4 model perlu explicit FK.
  Ditemukan saat test baru gagal dengan Unknown column.
Ruling: test ProfileSelfServiceTest::dosen_dapat_membuat_profil_dosen gagal 403 setelah guard task 5
  → helper test tidak set is_dosen=true. Perbaiki helper (tambah is_dosen), bukan longgarkan guard.
Ruling: ProfileController::update tanpa refresh() setelah auto-create struktural — tampak bug,
  tapi $user->load() me-reload dari DB sehingga flag has_structural_profil sudah benar.
  Fix refresh() di-revert; tidak ada bug nyata.
Final review: self-review (no subagent tool) — suite 170/170, build frontend sukses.
