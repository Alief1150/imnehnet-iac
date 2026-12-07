# 04.05 — Student Documentation

**Proyek:** IMNEHNET — Lab as a Service · **PIC:** Septihadi Malik (Portal Developer)  
**Audit source:** 7 Desember 2026 · [snapshot source 891d542](https://github.com/Alief1150/imnehnet-iac/commit/891d54256e4e6a687b16a769d81687e14a42a281) · uraian per gambar terbaru  
**Rute:** `/student/documentation; /student/documentation/terms`

## 1. Fungsi dan alur

Documentation menyediakan panduan penggunaan lab dan Manual Book PDF jika file tersedia. StudentDocumentation menentukan page/guard; Blade menampilkan materi dan navigasi anchor. Ketentuan Penggunaan memiliki page StudentDocumentationTerms tersendiri. Panduan bukan operasi provisioning atau eksekusi command.

## 2. Implementasi per gambar dan action

Cuplikan source asli ditautkan ke snapshot GitHub. Setiap gambar memiliki pembahasan fungsi, alur, validasi dan batas bukti tersendiri.

### 2.1 Documentation overview

![Halaman Documentation.](../../images/04-student/05-documentation/01-documentation-overview.png)

*Bukti: `01-documentation-overview.png` — Halaman Documentation.*

**Fungsi dan mekanisme implementasi**

Page menyediakan panduan statis penggunaan lab dengan navigasi ke Dashboard dan ketentuan penggunaan. Blade menata isi menjadi section dan anchor; membuka halaman tidak membuat environment atau mengeksekusi command. Guard page memastikan panel Student sesuai akses.

**Cuplikan source — [StudentDocumentation.php · 1–35](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/StudentDocumentation.php#L1-L35)**

```php
<?php



namespace App\Filament\Pages;



use Filament\Pages\Page;

use Filament\Panel;



// IMNEHNET_STUDENT_HD_V3

class StudentDocumentation extends Page

{

    protected string $view = 'filament.pages.student-documentation';

    protected static ?int $navigationSort = 5;



    public static function getSlug(?Panel $panel = null): string

    {

        return 'documentation';

    }


```

**Cuplikan source — [student-documentation.blade.php · 49–56](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-documentation.blade.php#L49-L56)**

```blade
        <main class="im-v4-content" id="im-v4-main">
<!-- IMNEHNET_STUDENT_LAYOUT_V4 -->
<div class="im-v4-student-page im-v4-student-enter">
{{-- IMNEHNET_STUDENT_HD_V3 --}}

<div class="imd"><div class="imd-bar"><span>IMNEHNET / DOCS</span><a href="{{ url('/student') }}">Ke Dashboard ↗</a></div>

{{-- IMNEHNET Manual Book: upload PDF to public/downloads/IMNEHNET-Manual-Book.pdf --}}
```

### 2.2 Manual Book

![Bagian Manual Book IMNEHNET.](../../images/04-student/05-documentation/02-documentation-main.png)

*Bukti: `02-documentation-main.png` — Bagian Manual Book IMNEHNET.*

**Fungsi dan mekanisme implementasi**

Blade menentukan path PDF melalui public_path dan memeriksa is_file. Kartu Manual Book membedakan file tersedia dan belum tersedia. Ini pemeriksaan keberadaan file, bukan validasi konten PDF atau keberhasilan download.

**Cuplikan source — [student-documentation.blade.php · 56–82](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-documentation.blade.php#L56-L82)**

```blade
{{-- IMNEHNET Manual Book: upload PDF to public/downloads/IMNEHNET-Manual-Book.pdf --}}

@php

    $manualBookPath = public_path('downloads/IMNEHNET-Manual-Book.pdf');

    $manualBookReady = is_file($manualBookPath);

@endphp

<div class="im-doc-manual">

    <div>

        <strong>Manual Book IMNEHNET</strong>

        <p>

            @if($manualBookReady)

                Panduan lengkap tersedia dalam format PDF.

            @else

                Manual Book sedang disiapkan. Download akan aktif setelah PDF tersedia.

            @endif
```

### 2.3 Navigasi dokumentasi

![Daftar isi/anchor navigasi panduan.](../../images/04-student/05-documentation/03-documentation-interaction.png)

*Bukti: `03-documentation-interaction.png` — Daftar isi/anchor navigasi panduan.*

**Fungsi dan mekanisme implementasi**

Daftar isi merujuk anchor #about, #first, #containers, #pentest, #session dan #troubleshooting. Klik link membawa browser ke section yang memiliki id sesuai; tidak memanggil handler provisioning. Link Ketentuan Penggunaan menuju page terpisah.

**Cuplikan source — [student-documentation.blade.php · 148–166](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-documentation.blade.php#L148-L166)**

```blade
<a href="{{ url('/student/documentation') }}">Panduan Penggunaan Lab</a>

<a href="{{ url('/student/documentation') }}#about">Mengenal IMNEHNET</a>

<b>PANDUAN LAB</b>

<a href="{{ url('/student/documentation') }}#first">Membuat Lab</a>

<a href="{{ url('/student/documentation') }}#containers">Mengakses Containers</a>

<a href="{{ url('/student/documentation') }}#pentest">Pentest & Submit Flag</a>

<a href="{{ url('/student/documentation') }}#session">Mengelola Sesi Lab</a>

<b>BANTUAN & KEBIJAKAN</b>

<a href="{{ url('/student/documentation') }}#troubleshooting">Troubleshooting</a>

<a href="{{ url('/student/documentation/terms') }}">Ketentuan Penggunaan</a>
```

**Cuplikan source — [student-documentation.blade.php · 204–206](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-documentation.blade.php#L204-L206)**

```blade
<a class="imd-next" href="{{ url('/student/documentation/terms') }}">Selanjutnya: Ketentuan Penggunaan →</a>

</main><aside class="imd-toc"><b>DI HALAMAN INI</b><a href="#about">Sebelum memulai</a><a href="#first">Mulai lab pertama</a><a href="#containers">Kenali containers</a><a href="#pentest">Selesaikan Pentest</a><a href="#session">Kelola sesi lab</a><a href="#troubleshooting">Troubleshooting</a></aside></div></div>
```

### 2.4 Download PDF atau Segera Tersedia

![Tampilan PDF/download tersedia atau pesan Segera Tersedia sesuai keadaan.](../../images/04-student/05-documentation/04-documentation-result.png)

*Bukti: `04-documentation-result.png` — Tampilan PDF/download tersedia atau pesan Segera Tersedia sesuai keadaan.*

**Fungsi dan mekanisme implementasi**

Jika manualBookReady true, Blade merender asset URL dan atribut download dengan nama PDF. Bila false, tampilan memberi pesan Segera Tersedia alih-alih link aktif. File existence bukan bukti unduhan berhasil; gunakan hasil aktual untuk screenshot.

**Cuplikan source — [student-documentation.blade.php · 60–62](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-documentation.blade.php#L60-L62)**

```blade
    $manualBookPath = public_path('downloads/IMNEHNET-Manual-Book.pdf');

    $manualBookReady = is_file($manualBookPath);
```

**Cuplikan source — [student-documentation.blade.php · 88–107](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-documentation.blade.php#L88-L107)**

```blade
    @if($manualBookReady)

        <a href="{{ asset('downloads/IMNEHNET-Manual-Book.pdf') }}"

           download="IMNEHNET-Manual-Book.pdf">

            ↓ Download PDF

        </a>

    @else

        <span class="im-doc-unavailable">Segera Tersedia</span>

    @endif

</div>

<div class="imd-grid">

```

### 2.5 Mulai lab pertama

![Bagian Mulai lab pertama Anda.](../../images/04-student/05-documentation/05-documentation-first-lab.png)

*Bukti: `05-documentation-first-lab.png` — Bagian Mulai lab pertama Anda.*

**Fungsi dan mekanisme implementasi**

Section id first menyajikan langkah pembuatan lab dan masuk workspace. Ini instruksi HTML statis; backend pembuatan berada pada MyLabs::startLab, bukan section tersebut. Menekan anchor tidak memulai provisioning; pembaca perlu mengikuti langkah pada halaman My Labs.

**Cuplikan source — [student-documentation.blade.php · 180–192](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-documentation.blade.php#L180-L192)**

```blade
<section id="first"><h2>Mulai lab pertama Anda</h2>

<ol>

<li><strong>Pilih course di My Labs.</strong><p>Buka My Labs dan pilih course yang tersedia.</p></li>

<li><strong>Tunggu proses Creating Lab.</strong><p>Environment disiapkan secara otomatis. Tunggu hingga status Running atau Ready.</p></li>

<li><strong>Buka terminal container.</strong><p>Gunakan terminal LAB-ATK atau LAB-ENV sesuai instruksi course.</p></li>

<li><strong>Masuk ke workspace Pentest.</strong><p>Ikuti objective, gunakan hints bila perlu, dan validasi jawaban Anda.</p></li>

</ol></section>
```

**Cuplikan source — [MyLabs.php · 108–128](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/MyLabs.php#L108-L128)**

```php
    public function startLab(): void
    {
        $user = auth()->user();
        $course = $this->course();

        if (! $user || ! $course) {
            Notification::make()
                ->title('Course unavailable')
                ->danger()
                ->send();
            return;
        }

        if ($this->currentSession()) {
            Notification::make()
                ->title('Lab limit reached')
                ->body('You already have a lab. Complete or delete it before creating another.')
                ->warning()
                ->send();
            return;
        }
```

### 2.6 Kenali containers

![Bagian Kenali containers Anda.](../../images/04-student/05-documentation/06-documentation-containers.png)

*Bukti: `06-documentation-containers.png` — Bagian Kenali containers Anda.*

**Fungsi dan mekanisme implementasi**

Section id containers menjelaskan peran Attacker/Victim dan penggunaan alamat target sesi aktif. Konten tidak mengambil IP live; detail resource yang sebenarnya berasal dari My Labs. Gunakan hanya resource milik sesi praktikum sendiri.

**Cuplikan source — [student-documentation.blade.php · 194–196](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-documentation.blade.php#L194-L196)**

```blade
<section id="containers"><h2>Kenali containers Anda</h2><p>Satu lab menggunakan container dengan peran berbeda. Selalu gunakan alamat target dari sesi lab aktif.</p>

<div class="imd-cards"><div><strong>LAB-ATK · Attacker</strong><p>Lingkungan untuk menjalankan pengujian.</p></div><div><strong>LAB-ENV · Victim</strong><p>Target latihan yang boleh diuji sesuai course.</p></div></div></section>
```

**Cuplikan source — [MyLabs.php · 90–107](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/MyLabs.php#L90-L107)**

```php
    public function course(): ?Course
    {
        return Course::webServerBreach();
    }

    public function currentSession(): ?LabSession
    {
        $user = auth()->user();
        $course = $this->course();

        if (! $user || ! $course) {
            return null;
        }

        return app(LabSessionManager::class)
            ->activeSessionFor($user, $course);
    }

```

### 2.7 Panduan Pentest dan Submit Flag

![Panduan menyelesaikan Pentest/kirim flag.](../../images/04-student/05-documentation/07-documentation-pentest-flag.png)

*Bukti: `07-documentation-pentest-flag.png` — Panduan menyelesaikan Pentest/kirim flag.*

**Fungsi dan mekanisme implementasi**

Section id pentest menyajikan instruksi urutan objective dan format jawaban. Blade hanya merender teks; validasi flag nyata diproses GuidedCtf::submitFlag dengan pemeriksaan sesi dan lock lifecycle. Tidak ada flag atau validator privat pada materi ini.

**Cuplikan source — [student-documentation.blade.php · 198–198](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-documentation.blade.php#L198-L198)**

```blade
<section id="pentest"><h2>Selesaikan Pentest & kirim flag</h2><p>Kerjakan objective secara berurutan. Gunakan format jawaban sesuai instruksi. Jika jawaban ditolak, periksa kapitalisasi, spasi, dan karakter khusus.</p></section>
```

**Cuplikan source — [GuidedCtf.php · 294–317](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/GuidedCtf.php#L294-L317)**

```php
    public function submitFlag(): void
    {
        $session = $this->session();

        if ($session === null) {
            return;
        }

        if (trim($this->flag) === '') {
            $this->failure('Type the flag you retrieved first.');

            return;
        }

        $verdict = Cache::lock('imnehnet:ctf:session-lifecycle:'.$session->id, 60)
            ->block(5, function () use ($session) {
                $session->refresh();
                if (! auth()->user()?->isActive() || ! $this->canWork($session)
                    || Cache::has('imnehnet:terminal-hold:'.$session->id)) {
                    return ObjectiveVerdict::unproven('Lab belum siap.');
                }

                return app(LabSessionManager::class)->submitFlag($session, $this->flag);
            });
```

### 2.8 Panduan lifecycle sesi

![Panduan Stop, Reset dan Delete.](../../images/04-student/05-documentation/08-documentation-session-lifecycle.png)

*Bukti: `08-documentation-session-lifecycle.png` — Panduan Stop, Reset dan Delete.*

**Fungsi dan mekanisme implementasi**

Section id session menjelaskan Stop, Reset dan Hapus Lab. Teks ini tidak melakukan operasi; handler MyLabs memeriksa sesi dan menjadwalkan power/reset/delete. Stop tidak sama dengan Reset/Delete, dan penghapusan dapat kehilangan data. Tidak perlu menjalankan aksi untuk screenshot panduan.

**Cuplikan source — [student-documentation.blade.php · 200–200](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-documentation.blade.php#L200-L200)**

```blade
<section id="session"><h2>Kelola sesi lab dengan aman</h2><p><strong>Stop:</strong> hentikan lab yang sedang berjalan. <strong>Reset:</strong> ulangi environment sesuai ketentuan. <strong>Hapus Lab:</strong> menghapus sesi dan data terkait; simpan catatan penting terlebih dahulu.</p></section>
```

**Cuplikan source — [MyLabs.php · 295–320](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/MyLabs.php#L295-L320)**

```php
    public function stopLab(): void
    {
        $this->showStopConfirmation = false;
        $this->queuePower(false);
    }

    public function resumeLab(): void
    {
        $this->queuePower(true);
    }

    private function queuePower(bool $start): void
    {
        $lab = $this->currentSession();
        if (! $lab) {
            return;
        }
        try {
            app(TerminalService::class)->queueOwnedLabPower($lab, $start);
            Notification::make()->title(($start ? 'Resume' : 'Stop').' dijadwalkan')
                ->body('Status berubah setelah kedua container diverifikasi.')->info()->send();
        } catch (Throwable $error) {
            $message = LifecycleFailure::record((int) $lab->id, $start ? 'Resume Lab' : 'Stop Lab', $error);
            Notification::make()->title('Operasi belum dijalankan')->body($message)->danger()->send();
        }
    }
```

### 2.9 Troubleshooting

![Troubleshooting provisioning dan terminal.](../../images/04-student/05-documentation/09-documentation-troubleshooting.png)

*Bukti: `09-documentation-troubleshooting.png` — Troubleshooting provisioning dan terminal.*

**Fungsi dan mekanisme implementasi**

Section id troubleshooting menyarankan pemeriksaan kuota, sesi aktif, terminal dan Lab ID/error. Ini petunjuk operasional, bukan otomatis menjalankan diagnosis. Link berikutnya mengarahkan ke Terms; page tersebut memakai slug sendiri serta guard Student aktif.

**Cuplikan source — [student-documentation.blade.php · 202–206](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-documentation.blade.php#L202-L206)**

```blade
<section id="troubleshooting"><h2>Troubleshooting</h2><p>Jika kuota penuh, periksa sesi aktif di My Labs. Jika terminal tidak terhubung, pastikan lab Running lalu coba kembali. Jika pembuatan lab gagal, catat Lab ID dan pesan error untuk pengelola.</p></section>

<a class="imd-next" href="{{ url('/student/documentation/terms') }}">Selanjutnya: Ketentuan Penggunaan →</a>

</main><aside class="imd-toc"><b>DI HALAMAN INI</b><a href="#about">Sebelum memulai</a><a href="#first">Mulai lab pertama</a><a href="#containers">Kenali containers</a><a href="#pentest">Selesaikan Pentest</a><a href="#session">Kelola sesi lab</a><a href="#troubleshooting">Troubleshooting</a></aside></div></div>
```

**Cuplikan source — [StudentDocumentationTerms.php · 27–33](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/StudentDocumentationTerms.php#L27-L33)**

```php
    public static function getSlug(?Panel $panel = null): string

    {

        return 'documentation/terms';

    }
```

## Hasil Pengujian

**Pengujian fungsional bersama tim: PASS.** Panduan penggunaan lab dapat diakses.

### Rincian pemeriksaan per fitur

| ID | Skenario | Hasil yang diharapkan | Hasil aktual | Status |
|---|---|---|---|---|
| STD-DOC-01 | Akses Documentation | Route tersedia. | GET /student/documentation terverifikasi. | PASS — implementasi |
| STD-DOC-02 | Manual Book | Link PDF mengikuti ketersediaan file. | manualBookReady lolos pemeriksaan. | PASS — implementasi |
| STD-DOC-03 | Navigasi panduan | Daftar isi menuju section terkait. | Anchor HTML dan section panduan tersedia. | PASS — implementasi |
| STD-DOC-04 | Panduan lab dan Pentest | Materi praktikum dan lifecycle tersedia. | Section panduan ditemukan pada Blade. | PASS — implementasi |
| STD-DOC-05 | Ketentuan Penggunaan | Halaman terms mempunyai guard akses. | Route slug dan guard Student aktif tersedia. | PASS — implementasi |

PASS — implementasi: pemeriksaan route, binding, handler atau source. PASS — runtime: hasil eksekusi yang tercatat. [Rekap pengujian tim dan bukti teknis](../evidence/2026-12-07-portal-source-audit.md).
