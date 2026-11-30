# 04.06 — Profile Webportal IMNEHNET

**PIC:** Malik · **Panel:** Student · **Basis audit:** [commit `b3370b5`](https://github.com/Alief1150/imnehnet-iac/commit/b3370b58f5cda76e6b982cc788a1cf42ef75ecdf), 23 November 2026.

**Status:** Kode implementasi terverifikasi di `main`. Bukti pengujian fungsional disajikan terpisah.

## 1. Deskripsi Pekerjaan

Profile menangani pemutakhiran nama/email, avatar, dan password. Validasi dan otorisasi dilakukan di metode PHP/Livewire; password tidak boleh dicatat dalam log atau screenshot.

## 2. Arsitektur dan Alur Pemrosesan

1. Route panel Student memanggil Page Filament dengan pembatasan akses untuk pengguna terautentikasi.
2. Class PHP memvalidasi input/kondisi akses dan menyiapkan state; handler aksi menyimpan data bila diotorisasi.
3. Blade menyusun halaman, menunjukkan pesan dan tombol sesuai kondisi, mengirim aksi Livewire jika tersedia.
4. UI harus menunjukkan keadaan sukses, gagal, dan kosong sesuai keadaan nyata, bukan placeholder.

## 3. Analisis Implementasi PHP dan Blade

Cuplikan memuat source asli dan komentar dokumentasi yang ditandai secara eksplisit, dan tautan pada setiap blok menunjuk ke baris kode asli (tanpa komentar tambahan).

### 3.1 Menyimpan Informasi Profil Student

<sub>Implementasi: `StudentProfile.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Student/Pages/StudentProfile.php#L44-L67)</sub>

Kode di bawah menangani bagian method php — saveprofile(). Perhatikan argumen, validasi, pengembalian status, dan dependensi. Kode PHP menjalankan logika domain sedangkan Blade hanya menyusun tampilan serta interaksi yang disediakan.

```php
// PENJELASAN DOKUMENTASI (bukan bagian source): Memvalidasi dan menyimpan perubahan profil milik pengguna yang login.
    public function getHeading(): string { return ''; }

    public function saveProfile(): void
    {
        $user = auth()->user();
        abort_unless($user, 403);
        $this->name = trim($this->name);
        $this->email = trim($this->email);
        $this->validate([
            'name' => ['required','string','min:2','max:255'],
            'email' => ['required','email','max:255',Rule::unique('users','email')->ignore($user->getKey())],
            'emailPassword' => [Rule::requiredIf(fn () => $this->email !== $user->email)],
        ]);
        if ($this->email !== $user->email && ! Hash::check($this->emailPassword, $user->password)) {
            $this->addError('emailPassword', 'Password saat ini tidak sesuai.');
            return;
        }
        $user->name = $this->name;
        if ($this->email !== $user->email) {
            $user->email = $this->email;
            $user->email_verified_at = null;
        }
        $user->save();
        $this->reset('emailPassword');
```

**[Lihat source `app/Filament/Student/Pages/StudentProfile.php` (L44–L67)](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Student/Pages/StudentProfile.php#L44-L67)**

### 3.2 Mengunggah atau Mengganti Avatar

<sub>Implementasi: `StudentProfile.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Student/Pages/StudentProfile.php#L84-L107)</sub>

Kode di bawah menangani bagian method php — saveavatar(). Perhatikan argumen, validasi, pengembalian status, dan dependensi. Kode PHP menjalankan logika domain sedangkan Blade hanya menyusun tampilan serta interaksi yang disediakan.

```php
// PENJELASAN DOKUMENTASI (bukan bagian source): Memproses berkas avatar dan memperbarui profil bila valid.
    public function saveAvatar(): void
    {
        $user = auth()->user();
        abort_unless($user, 403);

        $this->validate([
            'avatarUpload' => [
                'required', 'file', 'max:2048',
                'mimetypes:image/jpeg,image/png,image/webp',
                'mimes:jpg,jpeg,png,webp',
                'dimensions:min_width=1,min_height=1,max_width=4096,max_height=4096',
            ],
        ]);

        $file = $this->avatarUpload;
        $temp = $file->getRealPath();
        $info = @getimagesize($temp);
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            $this->addError('avatarUpload', 'File harus berupa gambar JPG, PNG, atau WebP yang valid.');
            return;
        }
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagewebp')) {
```

**[Lihat source `app/Filament/Student/Pages/StudentProfile.php` (L84–L107)](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Student/Pages/StudentProfile.php#L84-L107)**

### 3.3 Validasi dan Perubahan Password

<sub>Implementasi: `StudentProfile.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Student/Pages/StudentProfile.php#L167-L188)</sub>

Kode di bawah menangani bagian method php — changepassword(). Perhatikan argumen, validasi, pengembalian status, dan dependensi. Kode PHP menjalankan logika domain sedangkan Blade hanya menyusun tampilan serta interaksi yang disediakan.

```php
// PENJELASAN DOKUMENTASI (bukan bagian source): Memvalidasi kredensial lama dan password baru sebelum menyimpan hash.
    public function changePassword(): void
    {
        $user = auth()->user();
        abort_unless($user, 403);
        $this->validate([
            'currentPassword' => ['required','current_password'],
            'newPassword' => ['required','same:newPasswordConfirmation', Password::min(8)->mixedCase()->numbers()->symbols()],
        ]);
        if (Hash::check($this->newPassword, $user->password)) {
            $this->addError('newPassword', 'Password baru harus berbeda dari password lama.');
            return;
        }
        $user->password = $this->newPassword;
        $user->save();
        $this->reset('currentPassword','newPassword','newPasswordConfirmation');
        session()->flash('profile_success', 'Password berhasil diperbarui.');
        $this->profileToast('Password berhasil diperbarui.');
    }
}

```

**[Lihat source `app/Filament/Student/Pages/StudentProfile.php` (L167–L188)](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Student/Pages/StudentProfile.php#L167-L188)**

### 3.4 Binding Form Profil dengan Livewire

<sub>Implementasi: `student-profile.blade.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-profile.blade.php#L90-L111)</sub>

Kode di bawah menangani bagian blade — wire:model. Perhatikan argumen, validasi, pengembalian status, dan dependensi. Kode PHP menjalankan logika domain sedangkan Blade hanya menyusun tampilan serta interaksi yang disediakan.

```blade
{{-- PENJELASAN DOKUMENTASI (bukan bagian source): Blade adalah lapisan presentasi: tampilkan state, lakukan binding event, jangan menaruh otorisasi hanya di markup. --}}
                                <small>JPG, PNG, atau WebP · maksimal 2 MB · otomatis tersimpan setelah dipilih.</small>
                                <small wire:loading wire:target="avatarUpload,saveAvatar" role="status">Memproses foto...</small>
                                <input id="im-avatar-file" class="im-avatar-flyon-input" type="file" wire:model="avatarUpload" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" aria-label="Pilih gambar avatar" />
                            </div>
                        </div>
                        <p class="im-avatar-flyon-alert" role="alert" aria-live="polite" hidden></p>
                    </div>
                    @error('avatarUpload')<p class="im-profile-error" role="alert">{{ $message }}</p>@enderror
                    
                </form>
                
                <form wire:submit="saveProfile" class="im-profile-form">
                    <label for="im-profile-name">Nama lengkap</label><input id="im-profile-name" type="text" wire:model="name" maxlength="255" autocomplete="name" required>@error('name')<span class="im-profile-error">{{ $message }}</span>@enderror
                    <label for="im-profile-email">Alamat email</label><input id="im-profile-email" type="email" wire:model="email" maxlength="255" autocomplete="email" required>@error('email')<span class="im-profile-error">{{ $message }}</span>@enderror
                    <div class="im-profile-email-confirm"><label for="im-profile-email-pass">Konfirmasi password saat mengubah email</label><input id="im-profile-email-pass" type="password" wire:model="emailPassword" autocomplete="current-password" placeholder="Isi hanya jika mengubah email">@error('emailPassword')<span class="im-profile-error">{{ $message }}</span>@enderror</div>
                    <div class="im-profile-actions"><button class="btn btn-gradient btn-primary im-profile-btn im-profile-primary" type="submit" wire:loading.attr="disabled" wire:target="saveProfile">Simpan profil</button><button class="btn btn-gradient btn-secondary im-profile-btn" type="button" onclick="window.location.reload()">Batal</button></div>
                </form>
            </div>
        </section>
        <section class="im-profile-card card">
            <div class="im-profile-card-head"><div><h2>Change password</h2><p>Konfirmasi password saat ini sebelum menggantinya.</p></div>{!! $svg('shield-check') !!}</div>
            <form wire:submit="changePassword" class="im-profile-card-body im-profile-form">
```

**[Lihat source `resources/views/filament/pages/student-profile.blade.php` (L90–L111)](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-profile.blade.php#L90-L111)**

### 3.5 Komponen Tampilan Profil dan Keamanan

<sub>Implementasi: `student-profile.blade.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-profile.blade.php#L48-L69)</sub>

Kode di bawah menangani bagian blade — @include. Perhatikan argumen, validasi, pengembalian status, dan dependensi. Kode PHP menjalankan logika domain sedangkan Blade hanya menyusun tampilan serta interaksi yang disediakan.

```blade
{{-- PENJELASAN DOKUMENTASI (bukan bagian source): Blade adalah lapisan presentasi: tampilkan state, lakukan binding event, jangan menaruh otorisasi hanya di markup. --}}
<div id="im-v4" class="im-v4" data-theme="dark" data-im-v4-root wire:ignore.self>
    <div class="im-v4-ambient" aria-hidden="true"></div>
    @include('filament.pages.partials.student-shell-sidebar')
    <div class="im-v4-workspace">
        @include('filament.pages.partials.student-shell-header')
        <main class="im-v4-content" id="im-v4-main">
<section class="im-profile" aria-label="Student account and security">
    <div class="im-profile-heading"><h1>Profile</h1><p>Kelola informasi pribadi, foto profil, dan keamanan akun Anda.</p></div>

    <section class="im-profile-summary card">
        <div class="im-profile-avatar im-profile-avatar-large">
            @if(auth()->user()?->getFilamentAvatarUrl())<img src="{{ auth()->user()->getFilamentAvatarUrl() }}" alt="Foto profil">@else{!! $svg('user-round') !!}@endif
        </div>
        <div class="im-profile-summary-identity"><h2>{{ auth()->user()?->name }}</h2><p>{{ auth()->user()?->email }}</p><div class="im-profile-pills"><span>Student</span><span>Active</span></div></div>
        <div class="im-profile-summary-caption"><strong>PERSONAL ACCOUNT</strong><small>Perubahan hanya untuk akun Anda.</small></div>
    </section>
    <div class="im-profile-grid">
        <section class="im-profile-card card">
            <div class="im-profile-card-head"><div><h2>Profile details</h2><p>Kelola identitas dan foto profil Anda.</p></div>{!! $svg('user-round') !!}</div>
            <div class="im-profile-card-body">
                {{-- IMNEHNET_AVATAR_SECURE_FLYON_V2: FlyonUI-style singleton upload, Livewire-owned request --}}
                <form wire:submit="saveAvatar" class="im-profile-avatar-form" enctype="multipart/form-data">
```

**[Lihat source `resources/views/filament/pages/student-profile.blade.php` (L48–L69)](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-profile.blade.php#L48-L69)**


## Interaksi dan Alur Backend

### Pemetaan tombol, aksi, dan handler

| Kontrol | Handler / state | Proses, validasi, dan hasil |
|---|---|---|
| **Save Profile** | `saveProfile` | Memvalidasi nama/email dan memproses perubahan pengguna yang sedang login. |
| **Avatar upload** | `avatarUpload / saveAvatar` | Upload terjadi pada input Livewire, penyimpanan diselesaikan oleh handler; cek format, ukuran dan penyimpanan. |
| **Remove Avatar** | `removeAvatar` | Menghapus avatar sesuai aturan dan state profil. |
| **Change Password** | `changePassword` | Memvalidasi password saat ini serta konfirmasi password baru sebelum pembaruan kredensial. |
| **Email confirmation** | `emailPassword` | Field password konfirmasi untuk perubahan email sesuai handler backend; tidak boleh hanya validasi sisi klien. |


**Penjelasan:** Blade menyajikan form, tombol, dan indikator loading; method PHP/Livewire menjalankan otorisasi, query, notifikasi, validasi, serta memanggil service atau queue ketika diperlukan. **Pengujian UI dan runtime dipisahkan** agar status keberhasilan tidak dilebihkan tanpa bukti kasus uji.

## 4. Matriks Pengujian

### Tujuan dan Metode Pengujian

Pengujian bertujuan memverifikasi kesesuaian route, class PHP, antarmuka Blade, dan interaksi/handler yang dapat diperiksa di source modul. Lingkungan pengujian: server **IAAS-MGMT**, proyek `/home/iaas/projects/webportal-iaas`, **23 November 2026**. Metode: skrip PHP CLI Laravel **read-only** tanpa mutasi database atau infrastruktur.

### Tabel Hasil Pengujian

| ID | Skenario pemeriksaan | Kriteria keberhasilan | Hasil aktual dari terminal | Status |
|---|---|---|---|---|
| ST-PR-01 | Route dan tampilan profil | Halaman Student tersedia | GET `/student/profile`, class dan view ditemukan | PASS |
| ST-PR-02 | Save Profile | Form terhubung method PHP | `wire:submit` → `saveProfile()` terdeteksi | PASS |
| ST-PR-03 | Upload Avatar | Form terhubung method PHP | `wire:submit` → `saveAvatar()` terdeteksi | PASS |
| ST-PR-04 | Remove Avatar | Handler tersedia | `removeAvatar()` ditemukan pada class | PASS |
| ST-PR-05 | Ubah Password | Form terhubung method PHP | `wire:submit` → `changePassword()` terdeteksi | PASS |

### Bukti dan Analisis

**Rekap Student:** 82 pemeriksaan PASS pada skrip awal; 1 FAIL disebabkan asumsi URL Pentest yang salah dan telah diperbaiki dengan pemeriksaan ulang route `/student/guided-ctf` (PASS). Keenam modul lolos verifikasi implementasi.

**Bukti terminal:** [Ringkasan transkrip hasil pengujian IAAS-MGMT](../evidence/2026-11-23-iaas-mgmt-verification.md). Cuplikan bukti berasal dari output yang diserahkan operator dan dikaitkan dengan source modul pada bagian implementasi dokumen ini.

**Analisis:** pada skenario yang diuji, route, class, method dan/atau hubungan binding yang relevan berhasil ditemukan. Status **PASS** pada tabel menyatakan *verifikasi implementasi*, bukan kepastian setiap operasi tombol berhasil dieksekusi secara runtime.

### Batasan Pengujian

Pengujian belum mengeksekusi klik browser, pembuatan/penghentian lab, Submit Flag, penyimpanan profil maupun perubahan password, dan belum membuktikan pembatasan akses lintas akun melalui sesi nyata. Hasil operasi tersebut harus dicatat melalui skenario end-to-end tersendiri. Untuk laporan akhir, tambahkan screenshot terminal asli yang telah disensor jika disyaratkan dosen.


## 5. Screenshot

Upload ke [`images/04-student/06-profile/`](../../images/04-student/06-profile/).

![Gambar 1 — Profile](../../images/04-student/06-profile/01-profile-overview.png)

![Gambar 2 — Profile](../../images/04-student/06-profile/02-profile-main.png)

![Gambar 3 — Profile](../../images/04-student/06-profile/03-profile-interaction.png)

![Gambar 4 — Profile](../../images/04-student/06-profile/04-profile-result.png)

## 6. Kesimpulan

Modul ini telah dikaitkan dengan implementasi PHP/Blade pada commit final. Penilaian keberhasilan sistem dilengkapi dengan tangkapan layar dan bukti pengujian nyata.

## Referensi Source

- [PHP](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Student/Pages/StudentProfile.php)
- [Blade](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-profile.blade.php)


---

## Audit kelengkapan UI & katalog screenshot — 30 November 2026

> Addendum ini melengkapi audit sebelumnya dengan pembacaan source GitHub `main`. Nama PNG adalah target unggahan, bukan klaim file sudah ada. Patch server yang belum di-commit tidak diperlakukan sebagai source repository.

### Komponen halaman, data dan handler

Blade Student Profile memuat Profile Details, Upload Photo, Change Password dan show/hide password. Verifikasi action handler mengikuti komponen Livewire pada source, jangan menyalin data asli atau password.

**Rujukan implementasi:**

- [`resources/views/filament/pages/student-profile.blade.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-profile.blade.php)
- [`app/Filament/Pages/SystemSettings.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/SystemSettings.php)

### Screenshot lengkap dan path unggah

Unggah ke `jobdesc/Portal-Developer/images/04-student/06-profile/`:

**1. Student Profile** — `01-profile-overview.png`

![Student Profile](../../images/04-student/06-profile/01-profile-overview.png)

**2. Informasi profil** — `02-profile-main.png`

![Informasi profil](../../images/04-student/06-profile/02-profile-main.png)

**3. Interaksi form** — `03-profile-interaction.png`

![Interaksi form](../../images/04-student/06-profile/03-profile-interaction.png)

**4. Hasil pembaruan profil** — `04-profile-result.png`

![Hasil pembaruan profil](../../images/04-student/06-profile/04-profile-result.png)

**5. Upload foto/avatar** — `05-profile-avatar.png`

![Upload foto/avatar](../../images/04-student/06-profile/05-profile-avatar.png)

**6. Form ganti password (tanpa nilai rahasia)** — `06-profile-change-password.png`

![Form ganti password (tanpa nilai rahasia)](../../images/04-student/06-profile/06-profile-change-password.png)

**7. Validasi profil bila terlihat** — `07-profile-validation.png`

![Validasi profil bila terlihat](../../images/04-student/06-profile/07-profile-validation.png)

**Batasan:** semua screenshot harus sesuai halaman aktual dan menyensor token, IP privat, email pribadi, flag CTF, data akun, serta kredensial. Kehadiran method PHP tidak sama dengan lolos pengujian end-to-end.


---

## Lampiran teknis: penelusuran kode asli lengkap (30 November 2026)

**Cakupan:** code walkthrough ini berdasarkan file aktual pada GitHub `main`. Cuplikan adalah potongan autentik dari source, bukan contoh rekaan atau keseluruhan file. Setiap potongan langsung diikuti tautan **kode asli lengkap** beserta line awal. Untuk perubahan terbaru yang baru dipasang lokal di server IAAS-MGMT, cek kesesuaian source sebelum mengklaim deploy/commit.

### 1. Identitas dan Keamanan Akun Student

<sub>Komponen Blade: `Student account and security` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-profile.blade.php)</sub>

Halaman Student Account and Security membagi pembaruan identitas dan keamanan akun; hanya user yang login boleh mengubah akunnya sendiri.

**Cuplikan kode asli:**

```blade
        @include('filament.pages.partials.student-shell-header')
        <main class="im-v4-content" id="im-v4-main">
<section class="im-profile" aria-label="Student account and security">
    <div class="im-profile-heading"><h1>Profile</h1><p>Kelola informasi pribadi, foto profil, dan keamanan akun Anda.</p></div>

    <section class="im-profile-summary card">
        <div class="im-profile-avatar im-profile-avatar-large">
```

**[Buka file kode asli lengkap pada baris terkait](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-profile.blade.php#L54)**. Untuk validasi dan alur yang berlanjut, baca kode di bawah baris tersebut sampai selesai.

### 2. Pengubahan Data Profil Mahasiswa

<sub>Komponen Blade: `Profile details` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-profile.blade.php)</sub>

Profile Details menampilkan isian identitas; input UI harus diverifikasi lagi oleh handler di backend sebelum disimpan.

**Cuplikan kode asli:**

```blade
    <div class="im-profile-grid">
        <section class="im-profile-card card">
            <div class="im-profile-card-head"><div><h2>Profile details</h2><p>Kelola identitas dan foto profil Anda.</p></div>{!! $svg('user-round') !!}</div>
            <div class="im-profile-card-body">
                {{-- IMNEHNET_AVATAR_SECURE_FLYON_V2: FlyonUI-style singleton upload, Livewire-owned request --}}
                <form wire:submit="saveAvatar" class="im-profile-avatar-form" enctype="multipart/form-data">
                    <div class="im-avatar-flyon" data-file-upload='{"acceptedFiles":"image/jpeg,image/png,image/webp","maxFiles":1,"singleton":true}'>
```

**[Buka file kode asli lengkap pada baris terkait](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-profile.blade.php#L66)**. Untuk validasi dan alur yang berlanjut, baca kode di bawah baris tersebut sampai selesai.

### 3. Upload Avatar dan Validasi Berkas

<sub>Komponen Blade: `Upload photo` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-profile.blade.php)</sub>

Upload Photo menampilkan kontrol file avatar; pengecekan file, ukuran, penyimpanan dan akses berada di handler server.

**Cuplikan kode asli:**

```blade
                                <strong>Foto profil</strong>
                                <div class="im-avatar-flyon-buttons">
                                    <button type="button" class="btn btn-gradient btn-primary im-avatar-flyon-upload" data-file-upload-trigger aria-label="Upload photo">
                                        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V3m-5 5 5-5 5 5"/><path d="M4 16v4h16v-4"/></svg>
                                        Upload photo
                                    </button>
                                    <button type="button" class="btn btn-gradient btn-secondary im-avatar-flyon-delete" data-file-upload-clear>Delete</button>
```

**[Buka file kode asli lengkap pada baris terkait](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-profile.blade.php#L84)**. Untuk validasi dan alur yang berlanjut, baca kode di bawah baris tersebut sampai selesai.

### 4. Validasi dan Perubahan Password

<sub>Komponen Blade: `Change password` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-profile.blade.php)</sub>

Change Password memuat field rahasia; tampil/sembunyikan password hanya perilaku UI, bukan pengganti validasi server.

**Cuplikan kode asli:**

```blade
        </section>
        <section class="im-profile-card card">
            <div class="im-profile-card-head"><div><h2>Change password</h2><p>Konfirmasi password saat ini sebelum menggantinya.</p></div>{!! $svg('shield-check') !!}</div>
            <form wire:submit="changePassword" class="im-profile-card-body im-profile-form">
                <label for="im-old-pass">Password saat ini</label><div class="im-profile-password"><input id="im-old-pass" type="password" wire:model="currentPassword" autocomplete="current-password" required><button type="button" aria-label="Tampilkan password" data-im-profile-eye>{!! $svg('eye') !!}</button></div>@error('currentPassword')<span class="im-profile-error">{{ $message }}</span>@enderror
                <label for="im-new-pass">Password baru</label><div class="im-profile-password"><input id="im-new-pass" type="password" wire:model="newPassword" autocomplete="new-password" required><button type="button" aria-label="Tampilkan password" data-im-profile-eye>{!! $svg('eye') !!}</button></div>@error('newPassword')<span class="im-profile-error">{{ $message }}</span>@enderror
                <label for="im-confirm-pass">Konfirmasi password baru</label><div class="im-profile-password"><input id="im-confirm-pass" type="password" wire:model="newPasswordConfirmation" autocomplete="new-password" required><button type="button" aria-label="Tampilkan password" data-im-profile-eye>{!! $svg('eye') !!}</button></div>@error('newPasswordConfirmation')<span class="im-profile-error">{{ $message }}</span>@enderror
```

**[Buka file kode asli lengkap pada baris terkait](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-profile.blade.php#L110)**. Untuk validasi dan alur yang berlanjut, baca kode di bawah baris tersebut sampai selesai.

### Peta data, state dan efek tindakan

- **Identitas:** data yang diambil atau diubah harus terikat pada user/sesi yang telah diautentikasi; UI tidak boleh mengandalkan ID dari browser tanpa validasi.
- **State UI:** tombol, filter, modal, badge, tab, dan spinner berasal dari kombinasi state Livewire/Blade dan status model. Status di UI tidak selalu identik dengan hasil akhir job asinkron.
- **Backend:** perubahan nyata terjadi pada service, model, job/queue atau provider setelah pemeriksaan izin dan precondition. Jangan menyimpulkan PASS tanpa hasil operasi nyata.
- **Error handling:** catatan kegagalan, terminal yang tidak siap, data kosong serta state stale wajib dijelaskan apa adanya, tidak disamarkan sebagai sukses.

### Seluruh kode asli — buka file lengkap di GitHub

- **[File utama: `webportal/resources/views/filament/pages/student-profile.blade.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-profile.blade.php)**
- **[Buka kode asli lengkap: `webportal/app/Filament/Pages/SystemSettings.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/SystemSettings.php)**
- **[Buka kode asli lengkap: `webportal/app/Models/User.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Models/User.php)**

