# Portal Developer

## Ruang lingkup

Portal Developer bertanggung jawab atas aplikasi Laravel/Filament sebagai control-plane IMNEHNET, termasuk:

- autentikasi, otorisasi, dan pembatasan kepemilikan resource;
- UI/API lifecycle environment dan status operasi asynchronous;
- integrasi melalui contract/service dengan OpenTofu, Ansible, Incus, dan monitoring;
- validasi input, sanitasi error, audit activity, dan notification flow;
- pengujian aplikasi, build frontend, serta kesiapan deployment.

## Batas dokumentasi

Portal mengorkestrasi provider dan tidak menggantikan tanggung jawab OpenTofu atau Ansible. Folder ini tidak menyatakan fitur deployed, sehat, atau production-ready tanpa hasil pengujian dan verifikasi endpoint aktual. `.env`, credential database, token, state, dan material private key tidak boleh disimpan di repository.

## Struktur folder terstandar

- [scripts/](scripts/) — rujukan script dan prosedur.
- [notes/](notes/) — catatan serta dokumentasi teknis.
- [pengujian/](pengujian/) — bukti/hasil pengujian.
- [images/](images/) — screenshot bukti konfigurasi.


**Audit 7 Desember 2026:** [Login/Register, 10 Admin, 6 Student dan indeks bukti](notes/README.md) diperbarui berdasarkan [snapshot source `e6f327d`](https://github.com/Alief1150/imnehnet-iac/commit/e6f327d9926a576282cdadd3ac0b51d0cdd7b011). [Status pengujian](notes/evidence/2026-12-07-portal-source-audit.md) membedakan audit source, penggunaan operator, runtime dan CI.

**Status kontribusi individu:** dokumentasi implementasi tersedia di [notes/](notes/), termasuk 10 modul Admin dan 6 modul Student. Pembaruan runtime 5 Desember tercatat dalam [handoff](../../docs/chat-archive/2026-12-05-runtime-inventory-handoff.md). Bukti source, hasil runtime, dan pengujian browser dibedakan.