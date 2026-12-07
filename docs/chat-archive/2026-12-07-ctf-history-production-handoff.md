# Handoff — CTF Management & Student History V41.1 (7 Desember 2026)

## Source dan scope

[Source commit 891d542](https://github.com/Alief1150/imnehnet-iac/commit/891d54256e4e6a687b16a769d81687e14a42a281) diterapkan langsung pada main melalui GitHub non-force dengan expected parent bb4f473. Snapshot production operator: SHA-256 `250f3d5f6360a2ce4f817c529ccb1086217323d435d87f08a616984c76eb07b5`. Sebelas file cocok dengan Git blob production: sembilan berubah, inspector partial dan inventory service sudah identik. Tidak ada perubahan pada server saat commit.

## Bukti deployment dan keputusan

- V40 gagal pada anchor pagination; V40.1 mempertahankan 10/30/50/100 dan CtfCompletion; migration dua timestamp berhasil. Pengujian read-only: 16 current, 48 history, Completed+Deleted 17, Incomplete+Deleted 29, Completed+Ready 1; semua page size lulus.
- V40.2 memperbaiki compiled Blade mode 700 yang tidak terbaca PHP-FPM www-data. V40.3 membatasi pilihan lifecycle Current/History; COMPLETED lifecycle diberi label Session Finished. V41 Lite menambah Permanent Delete hanya untuk Archived eligible dengan popup biasa tanpa password. V41.1 membatasi pilihan Lab Status Student berdasarkan visibility dan status milik sendiri; CSS dropdown dark mode.
- Archive/Restore independen via admin_history_hidden_at/student_history_hidden_at. Ordinary Delete tidak menghapus sesi atau progres; Permanent Delete menghapus record dan cascade progress, termasuk Student History. Audit lintas database best effort. Migration down sengaja menolak rollback otomatis.
- Operator mengonfirmasi CTF Management sudah benar; screenshot History 45, Archived 3, Completed 21. PHP lint, compiled Blade dan health lulus. Browser Student V41.1, destructive permanent delete, cross-role mutation, audit persistence dan CI belum terverifikasi secara terpisah. Full portal parity tidak diklaim.

## Inventory yang masih berbeda

443 path: 296 identik, 17 tracked berbeda, 130 untracked (129 backup/eksperimen dan satu migration baru). Jangan commit backup atau source yang belum diaudit. Berikut 17 tracked paths relatif webportal:

- `app/Drivers/LiveLifecycleDriver.php`
- `app/Filament/Resources/Environments/EnvironmentResource.php`
- `app/Filament/Resources/Environments/Pages/ListEnvironments.php`
- `app/Filament/Resources/Environments/Tables/EnvironmentActions.php`
- `app/Jobs/ChangePairedLabPower.php`
- `app/Jobs/OperateStudentPairRuntime.php`
- `app/Jobs/ProvisionLabSession.php`
- `app/Jobs/ResetLabSession.php`
- `app/Services/GuidedCtf/LabSessionManager.php`
- `app/Services/OpenTofuService.php`
- `resources/views/filament/pages/my-labs.blade.php`
- `resources/views/filament/pages/partials/my-labs-active.blade.php`
- `resources/views/filament/pages/partials/security-alerts-modal.blade.php`
- `resources/views/filament/pages/partials/security-alerts-style.blade.php`
- `resources/views/filament/pages/partials/student-shell-global.blade.php`
- `resources/views/imnehnet/auth/login.blade.php`
- `routes/web.php`
- `database/migrations/2026_11_26_000001_add_storage_pool_to_lab_environments.php (untracked migration)`

## Dokumentasi dan langkah berikut

- [Admin CTF Management](../../jobdesc/Portal-Developer/notes/03-admin/08-ctf-management.md) dan [Student History](../../jobdesc/Portal-Developer/notes/04-student/04-history.md): source terbaru, test matrix, slot screenshot tetap. Verifikasi dan unggah screenshot aktual; jangan memasukkan kredensial/data pribadi.
- Ambil source 18 path tersisa dengan allowlist dan review perubahan anggota lain sebelum commit; tidak perlu pull/reset checkout production lama.
- Rollback server harus memakai backup operator per versi: ctf-v40-20261207-100745-3053903, ctf-v403-20261207-102012, ctf-v41-lite-20261207-102907, student-v411-20261207-103540. Jangan jalankan migration down otomatis. Recompile affected Blade as www-data. Untuk GitHub gunakan revert non-force setelah review; jangan menimpa database production.
