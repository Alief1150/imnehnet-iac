# IMNEHNET handoff — 2026-12-05 — Runtime inventory & lifecycle consistency

**Sumber:** output operator IAAS-MGMT dan kedua VM sekitar 00:44–01:26 WIB, 5 Desember 2026; GitHub main diperiksa langsung melalui connector. Tidak ada SSH langsung oleh AI. Ini ringkasan bukti, bukan log mentah.

## Hasil aktual

| Pemeriksaan | Hasil | Status |
|---|---|---|
| Inventory awal | 20 Running / 15 Stopped, 35 total | Observed |
| Recovery | 14/14 student pair; 28 nilai auto-start false | PASS operator |
| Snapshot 01:19 WIB | 4 Running / 31 Stopped | Observed |
| Snapshot sekitar 01:26 WIB | 6 Running / 29 Stopped / 0 Other, 2/2 plane | Observed |
| DB vs Incus | 34/34 cocok, 0 mismatch | PASS operator |
| PHP lint / Blade cache / HTTP | Valid; compiled; /up HTTP 200 | PASS operator |
| Timer | active/enabled; Result=success; ExecMainStatus=0 | PASS operator |
| OpenTofu path | /home/iaas/imnehnet-iac/tofu; 1.12.6 | PASS operator |
| Browser, klik lifecycle, reboot, failure/race, full suite | Bukti baru belum lengkap | BELUM DIUJI |

Awal audit: 14 victim Running ketika DB runtime Stopped dan attacker Stopped. Auto-start true merupakan kandidat penyebab; event restart belum dibuktikan. Satu audit instance di luar database tetap ada. Perubahan 4 menjadi 6 Running tidak membuktikan siapa yang melakukan operasi atau tombol tertentu digunakan. Recovery tidak menulis session/objective. READY dan Stopped dapat valid.

## Source dan konfigurasi

Commit [750b317](https://github.com/Alief1150/imnehnet-iac/commit/750b3174b3b37f09ea7416f2e953d63fb73d4a94) telah diverifikasi berada pada main.

- IncusInventoryMonitoringService.php: CLI-only, lock 60 detik, freshness 45 detik, dua plane, optimistic reconciliation record READY/STOPPED, skip protected/non-default.
- EnvironmentsTable.php: polling 4 detik in-flight / 5 detik settled, tindakan existing dipertahankan.
- monitoring.blade.php: chart poll 5 detik, kosongkan seri saat stale/partial/error/invalid/zero; Blade poll 10 detik terpisah.
- tofu/main.tf: policy false; tidak membawa perubahan BTRFS lokal.
- webportal/scripts/systemd/: service oneshot dan timer, cron inventory lama dihapus operator; scheduler lain tetap.
- Notes Portal Developer: Dashboard, Infrastructure, Monitoring, Environments, instalasi dan indeks diperbarui.

V4 berhenti karena find pada storage/app/exports tidak dapat diakses. Tidak ada perubahan permission. V4.1 memverifikasi effective tofu path dan menerapkan patch ke worktree dari main 1d2dfe0, lalu abort pada parity EnvironmentsTable.php. Isi perbedaan di luar hunk belum diberikan. Commit connector mengambil hunk terfokus dari patch yang diketahui, bukan salinan penuh production. Tidak ada force push, branch lain, perubahan storage/network, secrets, atau state. Full byte parity hanya dilaporkan PASS untuk service dalam V4.1.

## Pending

1. Enam instance existing di luar recovery masih true pada audit; termasuk pair stopped. Verifikasi kebijakan lintas versi Incus sebelum reboot. Jangan mengubah power tanpa maintenance.
2. Outage dapat meninggalkan runtime DB terakhir; freshness UI dan race/failure regression perlu diuji. Optimistic guard bukan atomisitas lintas operasi.
3. Uji browser ketiga halaman dan Start/Stop pada lab uji yang disetujui. Reset/Delete hanya disposable; jangan mengganggu progres mahasiswa.
4. Review parity diff V4.1 sebelum sinkronisasi luas; jangan git reset/clean/pull paksa.
5. Periksa CI main, dokumentasikan screenshot aktual. Jangan menganggap source lint atau commit sebagai full-suite PASS.

## Rollback

Backup production runtime-v2-20261204-181204, recovery runtime-recovery-v3-20261204-181617. Restore source dan cron matching, disable timer sesuai [runbook](../runbook.md#2026-12-05--runtime-inventory-collector). Jangan restore true massal atau global apply. GitHub rollback dengan revert commit terisolasi setelah review, bukan force push.
