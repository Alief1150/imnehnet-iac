# P2 — Automation & Provisioning checkpoint

Tanggal: 7 Desember 2026. Status: pengujian fungsional selesai; benchmark komparatif ditunda. Dokumentasi BAB V 5.3 B disiapkan, bukan perubahan aplikasi production.

| ID | Skenario | Hasil aktual | Status |
|---|---|---|---|
| P2-01 | OpenTofu validation | v1.12.6, Incus provider v1.2.0, valid (audit historis) | Pass |
| P2-02 | Workspace management | 3/3 targeted tests, 14 assertions | Pass |
| P2-03 | Ansible validation | 6/6 syntax checks dengan peringatan inventory; staging lint 0 failure, 0 warning | Pass |
| P2-04 | Two-phase provisioning | 4/4 targeted tests, 13 assertions, fake driver | Pass |
| P2-05 | Provisioning | 2/2 sesi Ready, 63 dan 40 detik; 4/4 container Running | Pass |
| P2-06 | Configuration | 4/4 CPU/RAM/pool sesuai, 10/10 tools tersedia, 2/2 wordlist valid (4614 baris), 2/2 HTTP 200; disk quota 8 GB belum terverifikasi | Partial Pass |
| P2-07 | Busy queue | Start dan Delete: masing-masing 2/2 selesai, pending 1 dan reserved 1 teramati, tidak ada tambahan failed jobs | Pass |
| P2-08 | Cleanup | 4/4 container dan 4/4 workspace tidak ditemukan setelah teardown, 23 dan 21 detik | Pass |

## Dataset grafik

7 Pass (87.5%), 1 Partial Pass (12.5%), 0 Fail dari 8 skenario. Ini bukan tingkat keberhasilan seluruh sistem atau seluruh automated test suite.

| Session | Provisioning (s) | Delete (s) |
|---|---:|---:|
| 129 | 63 | 23 |
| 130 | 40 | 21 |
| Mean | 51.5 | 22 |

Provisioning: DB created_at hingga Ready. Delete: lifecycle delete-queued hingga delete-done. Kedua sesi menggunakan Btrfs. Delete worker processing 19/18 s, queue wait 4/3 s. Grafik donut dan grouped bar dark glassmorphism telah dibuat dan direview dalam percakapan; PNG belum diunggah melalui commit ini.

## Busy queue evidence (UTC)

- 11:49:33: pending=1, reserved=1, failed=36; session 131 PROVISIONING, 132 CREATING.
- Session 131 created 11:49:25, Ready 11:50:02 (37 s); session 132 created 11:49:32, Ready 11:50:39 (67 s). Durasi ini tidak digabung dengan sampel dasar.
- 11:52:14: pending=1, reserved=1, kedua sesi DELETING.
- 11:52:47: pending=0, reserved=0, failed=36, tidak ada sesi aktif. Audit berikutnya menunjukkan kedua sesi DELETED, tidak ada container pengujian dalam inventaris. Workspace sesi 131/132 belum diverifikasi secara terpisah.
- Posisi antrean Delete tidak tampak di UI berdasarkan observasi operator; backend berfungsi.
- Failed jobs historis 36, delta 0. Full application test suite tidak diklaim lulus.

## Temuan dan kelanjutan

Disk quota: metadata 8 GB, root disk tidak menunjukkan size, volume config kosong, default volume.size kosong, df menampilkan 64 GiB. Enforcement belum terbukti; jangan mengubah production saat pengujian.

Benchmark DIR vs Btrfs: audit source selesai, belum ada patch atau hasil komparatif. UID 68 (ALIEF-INT1) dir/default, UID 29 (Kaneki Ken) btrfs/imnehnet-btrfs-prod. Global rollout tetap aktif. Tambahkan scoped override hanya untuk UID 68, pertahankan Golden Image sama (attacker imnehnet-gi-attacker-p3, victim imnehnet-gi-victim-v1). Source LabSessionManager menyimpan image/pool saat session creation; provision/destroy membaca pool environment. Verifikasi default OpenTofu pool dan reset path sebelum patch. Server HEAD 575a74a dengan working tree banyak perubahan; backup dan scoped patch, jangan reset/pull sembarangan.

Pilot masing-masing driver, kemudian 5 trial resmi per driver, serial dan urutan bergantian. Catat lifecycle timings, CPU/RAM/I/O di kedua compute plane, queue, storage consumption dan cleanup. UID berbeda dan loop-backed Btrfs merupakan keterbatasan metodologi. Jangan gabungkan sampel busy queue dengan benchmark.

## Work B checkpoint

V4 60 s dipertahankan. V5 pure-motion prototype 6 s (180 frames, 1280x720, 30 fps) dilaporkan render 2.9 s tanpa horizontal banding; inspector 25 possible pops, visual belum disetujui. Paused karena kuota dan perlu revisi creative direction. Tidak ada source/video lokal yang diunggah oleh commit ini.

## Evidence sources

Audit DevOps 16 November 2026; runtime logs 7 Desember 2026: provisioning, environment verification, disk quota audit, final cleanup audit, busy queue monitor, storage override source audit. Ringkasan ini mencatat hasil yang dilaporkan operator; raw logs belum disalin ke repository melalui checkpoint ini.
