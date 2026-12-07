# 04.05 — Student Documentation

**Proyek:** IMNEHNET — Lab as a Service · **PIC:** Septihadi Malik (Portal Developer)  
**Audit source:** 7 Desember 2026 · [snapshot e6f327d](https://github.com/Alief1150/imnehnet-iac/commit/e6f327d9926a576282cdadd3ac0b51d0cdd7b011)  
**Rute:** `/student/documentation; /student/documentation/terms`

## 1. Fungsi dan alur

Documentation menyediakan panduan penggunaan lab dan Manual Book PDF jika file tersedia. StudentDocumentation menentukan page/guard; Blade menampilkan materi dan navigasi anchor. Ketentuan Penggunaan memiliki page StudentDocumentationTerms tersendiri. Panduan bukan operasi provisioning atau eksekusi command.

## 2. Implementasi per komponen UI

Nama screenshot mengikuti manifest. Tautan yang belum berisi PNG adalah slot bukti. Cuplikan adalah bagian source pada snapshot, dengan indentasi diringkas; bukan file siap tempel. Penjelasan ditulis di luar kode.

### 2.1 Overview dan Manual Book

![Halaman Documentation.](../../images/04-student/05-documentation/01-documentation-overview.png)

*Bukti: `01-documentation-overview.png` — Halaman Documentation.*

![Bagian Manual Book IMNEHNET.](../../images/04-student/05-documentation/02-documentation-main.png)

*Bukti: `02-documentation-main.png` — Bagian Manual Book IMNEHNET.*

![Tampilan PDF/download tersedia atau pesan Segera Tersedia sesuai keadaan.](../../images/04-student/05-documentation/04-documentation-result.png)

*Bukti: `04-documentation-result.png` — Tampilan PDF/download tersedia atau pesan Segera Tersedia sesuai keadaan.*

File PDF ditentukan melalui public_path dan is_file. Blade hanya merender link Download PDF jika tersedia; jika tidak menampilkan Segera Tersedia. is_file bukan verifikasi isi PDF atau hasil download. Jangan menyatakan download PASS hanya karena tombol terlihat.

**Cuplikan source** — [student-documentation.blade.php · 60–62](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/student-documentation.blade.php#L60-L62)

```php
$manualBookPath = public_path('downloads/IMNEHNET-Manual-Book.pdf');

$manualBookReady = is_file($manualBookPath);
```

**Cuplikan source** — [student-documentation.blade.php · 88–102](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/student-documentation.blade.php#L88-L102)

```blade
@if($manualBookReady)

    <a href="{{ asset('downloads/IMNEHNET-Manual-Book.pdf') }}"

       download="IMNEHNET-Manual-Book.pdf">

        ↓ Download PDF

    </a>

@else

    <span class="im-doc-unavailable">Segera Tersedia</span>

@endif
```

**Source pendukung:** [StudentDocumentation.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/StudentDocumentation.php) · [student-documentation.blade.php · 53-107](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/student-documentation.blade.php#L53-L107).

### 2.2 Navigasi dan lab pertama

![Daftar isi/anchor navigasi panduan.](../../images/04-student/05-documentation/03-documentation-interaction.png)

*Bukti: `03-documentation-interaction.png` — Daftar isi/anchor navigasi panduan.*

![Bagian Mulai lab pertama Anda.](../../images/04-student/05-documentation/05-documentation-first-lab.png)

*Bukti: `05-documentation-first-lab.png` — Bagian Mulai lab pertama Anda.*

![Bagian Kenali containers Anda.](../../images/04-student/05-documentation/06-documentation-containers.png)

*Bukti: `06-documentation-containers.png` — Bagian Kenali containers Anda.*

Daftar isi menghubungkan section id first dan containers; ini anchor HTML, bukan pencarian backend atau provisioning. Petunjuk menuntun ke lab sendiri dan target sesi aktif. Tidak menjalankan command saat section dibuka.


**Source pendukung:** [student-documentation.blade.php · 174-206](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/student-documentation.blade.php#L174-L206).

### 2.3 Pentest, lifecycle dan troubleshooting

![Panduan menyelesaikan Pentest/kirim flag.](../../images/04-student/05-documentation/07-documentation-pentest-flag.png)

*Bukti: `07-documentation-pentest-flag.png` — Panduan menyelesaikan Pentest/kirim flag.*

![Panduan Stop, Reset dan Delete.](../../images/04-student/05-documentation/08-documentation-session-lifecycle.png)

*Bukti: `08-documentation-session-lifecycle.png` — Panduan Stop, Reset dan Delete.*

![Troubleshooting provisioning dan terminal.](../../images/04-student/05-documentation/09-documentation-troubleshooting.png)

*Bukti: `09-documentation-troubleshooting.png` — Troubleshooting provisioning dan terminal.*

Section pentest/session/troubleshooting menjelaskan alur operasional; fitur yang menjalankan operasi berada pada MyLabs, GuidedCtf dan lifecycle service, bukan teks dokumentasi. Ketentuan Penggunaan memakai slug documentation/terms dan guard panel Student aktif. Tidak ada slot screenshot baru untuk Terms dalam manifest saat ini.

**Cuplikan source** — [StudentDocumentationTerms.php · 27–33](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/StudentDocumentationTerms.php#L27-L33)

```php
public static function getSlug(?Panel $panel = null): string

{

    return 'documentation/terms';

}
```

**Source pendukung:** [student-documentation.blade.php · 198-206](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/student-documentation.blade.php#L198-L206) · [StudentDocumentationTerms.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/StudentDocumentationTerms.php) · [student-documentation-terms.blade.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/student-documentation-terms.blade.php) · [My Labs](02-my-labs.md) · [Pentest](03-pentest.md).

## Verifikasi dan batasan

| Bukti | Hasil |
|---|---|
| Audit source | Pemetaan UI, handler dan source pada snapshot di atas. |
| Bukti operator | 23 November: route dan manualBookReady ditemukan PASS read-only. Ketersediaan/unduhan PDF aktual harus diperiksa ketika screenshot diambil; materi tidak membuktikan skenario lab lulus. |
| Regression yang perlu dibuktikan | Role panel aktif, anchor navigasi, PDF tersedia/tidak tersedia, download file, Terms. |

[Laporan verifikasi IAAS-MGMT 23 November](../evidence/2026-11-23-iaas-mgmt-verification.md). Penggunaan web bersama dilaporkan operator; bukan bukti semua skenario telah diuji. Lihat [ringkasan audit dan status pengujian](../evidence/2026-12-07-portal-source-audit.md). Gunakan akun/lab uji; sensor secret dan data pribadi; jangan confirm tindakan destruktif untuk screenshot.
