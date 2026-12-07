# Manifest Screenshot Portal Developer (Audit Kode 30 November 2026)

**Penting:** daftar ini memuat 118 **slot bukti screenshot** yang dirujuk dari 16 catatan Admin/Student. Banyak file PNG belum diunggah. Jangan menganggap placeholder gambar di Markdown sebagai bukti sudah ada atau sudah teruji.

**Cara menggunakan:** buka satu folder di bawah `jobdesc/Portal-Developer/images/`, salin tepat satu nama termasuk `.png`, rename screenshot asli sesuai section yang terlihat, lalu upload ke folder tersebut. Huruf besar/kecil dan ekstensi harus tepat. Setiap catatan di `notes/03-admin/` dan `notes/04-student/` kini menampilkan tautan gambar beserta sumber kode dan fungsi terkait.

## `03-admin/01-dashboard/`

```text
01-dashboard-overview.png
02-kpi-cards.png
03-lab-activity.png
04-course-status.png
05-recent-activity.png
```


## `03-admin/02-terminal/`

```text
01-terminal-overview.png
02-terminal-target.png
03-terminal-session.png
04-terminal-status.png
```


## `03-admin/03-infrastructure/`

```text
01-infrastructure-overview.png
02-host-topology.png
03-network-segments.png
04-service-probes.png
05-provisioning-stack.png
```


## `03-admin/04-monitoring/`

**Physical Host dan Physical Storage & Swap Health digabung menjadi satu screenshot:** `02-physical-host.png`. Buka panel Storage/Swap sebelum menangkap gambar; tidak ada file `08` terpisah.


```text
01-monitoring-overview.png
02-physical-host.png
03-vm-metrics.png
04-telemetry-endpoints.png
05-container-state.png
06-infrastructure-performance.png
07-live-data-integrity.png
```

**Panduan:** `03-vm-metrics.png` = tiga kartu VM; `05-container-state.png` = ringkasan Incus Running/Stopped/Other; `06-infrastructure-performance.png` = grafik CPU/Memory/Storage; `07-live-data-integrity.png` = freshness/timestamp.


## `03-admin/05-security/`

```text
01-security-overview.png
02-security-alert-trend.png
03-severity-filter.png
04-security-integrations.png
05-security-environment-coverage.png
06-recent-security-alerts.png
07-security-time-range.png
```


## `03-admin/06-environments/`

```text
01-environments-overview.png
02-environments-filters.png
03-environments-actions.png
04-environment-details.png
05-create-lab-modal.png
06-create-admin-pair.png
07-create-student-lab.png
08-student-pair-runtime-actions.png
09-admin-reset-confirmation.png
10-environments-status-runtime.png
11-admin-student-pair-grouping.png
12-delete-pair-confirmation.png
```


## `03-admin/07-users/`

```text
01-users-overview.png
02-users-presence-last-seen.png
03-users-filter.png
04-users-detail-edit.png
05-users-create.png
06-users-environments-summary.png
07-users-delete-confirmation.png
```


## `03-admin/08-ctf-management/`

```text
01-ctf-management-overview.png
02-ctf-current-history.png
03-ctf-session-inspector.png
04-ctf-course-objective.png
05-ctf-edit-course.png
06-ctf-challenge-locked.png
07-ctf-history-delete.png
```


## `03-admin/09-activity-logs/`

```text
01-activity-logs-overview.png
02-logs-search-filters.png
03-logs-view-detail.png
04-logs-export.png
05-logs-status-resource.png
```


## `03-admin/10-system-settings/`

```text
01-system-settings-overview.png
02-edit-overview.png
03-account-profile.png
04-change-password.png
05-software-versions.png
06-infrastructure-architecture.png
07-team-developers.png
08-project-objectives.png
```


## `04-student/01-dashboard/`

```text
01-dashboard-overview.png
02-dashboard-main.png
03-dashboard-interaction.png
04-dashboard-detail.png
05-usage-statistics.png
06-lab-session-activity.png
07-pentest-objective-progress.png
08-pentest-terminal-usage.png
```


## `04-student/02-my-labs/`

```text
01-my-labs-overview.png
02-my-labs-main.png
03-my-labs-interaction.png
04-my-labs-detail.png
05-create-lab-start.png
06-provisioning-queue.png
07-lab-provisioning-progress.png
08-student-pair-ready.png
09-stop-resume-controls.png
10-admin-reset-notification.png
11-dual-terminal.png
12-reset-delete-confirmation.png
```


## `04-student/03-pentest/`

```text
01-pentest-overview.png
02-pentest-status.png
03-pentest-details.png
04-pentest-action.png
05-pentest-objective-list.png
06-pentest-terminal.png
07-pentest-submit-flag.png
08-pentest-hints.png
09-pentest-results.png
```


## `04-student/04-history/`

```text
01-history-overview.png
02-history-status.png
03-history-details.png
04-history-action.png
05-history-status-filter.png
06-history-records.png
```


## `04-student/05-documentation/`

```text
01-documentation-overview.png
02-documentation-main.png
03-documentation-interaction.png
04-documentation-result.png
05-documentation-first-lab.png
06-documentation-containers.png
07-documentation-pentest-flag.png
08-documentation-session-lifecycle.png
09-documentation-troubleshooting.png
```


## `04-student/06-profile/`

```text
01-profile-overview.png
02-profile-main.png
03-profile-interaction.png
04-profile-result.png
05-profile-avatar.png
06-profile-change-password.png
07-profile-validation.png
```


## Rujukan dan keamanan

- [Catatan Admin lengkap](../notes/03-admin/README.md)
- [Catatan Student lengkap](../notes/04-student/README.md)
- [Pemetaan Monitoring](../notes/03-admin/04-monitoring.md)
- Kegiatan CLI reset, delete, deploy, submit flag **bukan** bagian dari pengambilan screenshot biasa. Jangan memicu operasi destruktif hanya untuk bukti.
- Jangan unggah password, cookies, token, session key, private flag, atau data mahasiswa.
- Fitur yang hanya tersedia dalam patch lokal server perlu dipush dan diuji sebelum dokumentasi source GitHub diklaim sesuai versi produksi. Jika action tidak tersedia pada UI, catat sebagai belum teruji, bukan membuat gambar pengganti.

## Pembaruan petunjuk CTF/History — V41.1 (7 Desember 2026)

Nama dan jumlah slot tetap. Admin `02-ctf-current-history.png`: History dengan filter Completed + Deleted dan pilihan visibility. `07-ctf-history-delete.png`: popup Permanent Delete dari Archived, kemudian Cancel. Student `02-history-status.png`: dua badge; `05-history-status-filter.png`: dropdown independen dan pilihan Lab Status yang relevan; `04-history-action.png`: pagination dan Archive/Restore. Gunakan data milik sendiri dan jangan menghapus permanen record akademik untuk screenshot.
