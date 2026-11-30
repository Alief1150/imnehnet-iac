# Katalog Screenshot Portal Developer — mulai Monitoring

**Diperiksa:** 30 November 2026 · **Repositori:** `Alief1150/imnehnet-iac` · **Branch:** `main`

Daftar ini merupakan *manifest nama file* untuk screenshot yang akan diunggah. Screenshot harus berasal dari aplikasi asli, bukan placeholder. PNG belum tersedia pada lokasi yang hanya mempunyai README.

## Cara unggah

1. Masuk ke folder screenshot yang sesuai di bawah `jobdesc/Portal-Developer/images/`.
2. Cocokkan screenshot dengan konten gambarnya. Rename sesuai path tepat di tabel berikut.
3. Upload PNG lewat GitHub (Add file → Upload files) dan commit ke `main`.
4. Buka dokumen di `jobdesc/Portal-Developer/notes/` untuk memastikan gambar termuat. Jika Markdown masih menampilkan gambar rusak, periksa ejaan nama file termasuk huruf besar/kecil.
5. Sensor email pribadi, token, sesi terminal sensitif, kredensial dan informasi rahasia sebelum unggah.

## Admin — dimulai setelah Infrastructure

| Modul / folder | Nama screenshot yang direferensikan dokumentasi |
|---|---|
| `03-admin/04-monitoring/` | `01-monitoring-overview.png`, `02-physical-host.png`, `03-vm-metrics.png`, `04-telemetry-endpoints.png` |
| `03-admin/05-security/` | `01-security-overview.png`, `02-security-alert-trend.png`, `03-severity-filter.png`, `04-security-integrations.png` |
| `03-admin/06-environments/` | `01-environments-overview.png`, `02-environments-filters.png`, `03-environments-actions.png`, `04-environment-details.png` |
| `03-admin/07-users/` | `01-users-overview.png`, `02-users-presence-last-seen.png`, `03-users-filter.png`, `04-users-detail-edit.png` |
| `03-admin/08-ctf-management/` | `01-ctf-management-overview.png`, `02-ctf-current-history.png`, `03-ctf-session-inspector.png`, `04-ctf-course-objective.png` |
| `03-admin/09-activity-logs/` | `01-activity-logs-overview.png`, `02-logs-search-filters.png`, `03-logs-view-detail.png`, `04-logs-export.png` |
| `03-admin/10-system-settings/` | `01-system-settings-overview.png`, `02-edit-overview.png`, `03-account-profile.png`, `04-change-password.png` |

**Screenshot baru untuk Admin Environments:**

| Nama | Isi yang harus terlihat |
|---|---|
| `03-admin/06-environments/05-create-lab-modal.png` | Modal Create Lab dan dua opsi **For Admin / For Student** |
| `03-admin/06-environments/06-create-admin-pair.png` | Isian Pair Name dan informasi resource pair |
| `03-admin/06-environments/07-create-student-lab.png` | Pemilihan akun Student aktif |
| `03-admin/06-environments/08-student-pair-runtime-actions.png` | Tampilan Student Pair serta Start/Stop/Reset |
| `03-admin/06-environments/09-admin-reset-confirmation.png` | Dialog konfirmasi Reset sesuai perilaku skenario saat ini |

## Student

| Modul / folder | Nama screenshot utama yang direferensikan |
|---|---|
| `04-student/01-dashboard/` | `01-dashboard-overview.png`, `02-dashboard-main.png`, `03-dashboard-interaction.png`, `04-dashboard-detail.png` |
| `04-student/02-my-labs/` | `01-my-labs-overview.png`, `02-my-labs-main.png`, `03-my-labs-interaction.png`, `04-my-labs-detail.png` |
| `04-student/03-pentest/` | `01-pentest-overview.png`, `02-pentest-status.png`, `03-pentest-details.png`, `04-pentest-action.png` |
| `04-student/04-history/` | `01-history-overview.png`, `02-history-status.png`, `03-history-details.png`, `04-history-action.png` |
| `04-student/05-documentation/` | `01-documentation-overview.png`, `02-documentation-main.png`, `03-documentation-interaction.png`, `04-documentation-result.png` |
| `04-student/06-profile/` | `01-profile-overview.png`, `02-profile-main.png`, `03-profile-interaction.png`, `04-profile-result.png` |

**Screenshot baru Student My Labs:** `05-create-lab-start.png`, `06-provisioning-queue.png`, `07-lab-provisioning-progress.png`, `08-student-pair-ready.png`, `09-stop-resume-controls.png`, `10-admin-reset-notification.png`.

Gambar antrean harus menampilkan posisi queue yang nyata; jangan mengarang angka. Gambar notifikasi Admin hanya bisa diambil saat benar-benar terjadi reset; jangan mengubah progres lab aktif hanya untuk screenshot.

## Cakupan bukti

Dokumentasi source, screenshot antarmuka, dan pengujian runtime adalah tiga bukti terpisah. Label **PASS** pada pemeriksaan struktur/route tidak berarti seluruh tindakan di UI sudah terbukti berjalan. Status lokal server yang belum dipush ke GitHub ditandai terpisah dalam catatan fitur terbaru.


> **Katalog mutakhir (16 halaman, 118 nama PNG):** [SCREENSHOT-NAMING-COMPLETE-2026-11-30.md](SCREENSHOT-NAMING-COMPLETE-2026-11-30.md). Katalog lama di bawah adalah arsip rancangan awal, bukan daftar lengkap.
