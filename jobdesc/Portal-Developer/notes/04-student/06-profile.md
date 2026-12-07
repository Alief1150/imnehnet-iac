# 04.06 — Student Profile

**Proyek:** IMNEHNET — Lab as a Service · **PIC:** Septihadi Malik (Portal Developer)  
**Audit source:** 7 Desember 2026 · [snapshot source 891d542](https://github.com/Alief1150/imnehnet-iac/commit/891d54256e4e6a687b16a769d81687e14a42a281) · uraian per gambar terbaru  
**Rute:** `/student/profile`

## 1. Fungsi dan alur

Profile mengelola nama, email, avatar dan password milik akun login. Blade mengikat field ke StudentProfile dan menampilkan validation errors/toast; backend memeriksa data sebelum menyimpan ke User. Password menggunakan cast hashed yang sama dengan registrasi.

## 2. Implementasi per gambar dan action

Cuplikan source asli ditautkan ke snapshot GitHub. Setiap gambar memiliki pembahasan fungsi, alur, validasi dan batas bukti tersendiri.

### 2.1 Profile overview

![Halaman Profile Student.](../../images/04-student/06-profile/01-profile-overview.png)

*Bukti: `01-profile-overview.png` — Halaman Profile Student.*

**Fungsi dan mekanisme implementasi**

Page canAccess membatasi akses panel/akun, mount mengambil identitas pengguna saat ini. Blade membangun form profil, avatar dan password yang terpisah; perubahan berlaku pada akun yang login, bukan record user yang dipilih dari browser.

**Cuplikan source — [StudentProfile.php · 30–44](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Student/Pages/StudentProfile.php#L30-L44)**

```php
    public static function canAccess(): bool
    {
        return filament()->getCurrentPanel()?->getId() === 'student'
            && auth()->check();
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->name = (string) auth()->user()->name;
        $this->email = (string) auth()->user()->email;
    }

    public function getTitle(): string { return 'Profile'; }
    public function getHeading(): string { return ''; }
```

**Cuplikan source — [student-profile.blade.php · 101–107](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-profile.blade.php#L101-L107)**

```blade
                <form wire:submit="saveProfile" class="im-profile-form">
                    <label for="im-profile-name">Nama lengkap</label><input id="im-profile-name" type="text" wire:model="name" maxlength="255" autocomplete="name" required>@error('name')<span class="im-profile-error">{{ $message }}</span>@enderror
                    <label for="im-profile-email">Alamat email</label><input id="im-profile-email" type="email" wire:model="email" maxlength="255" autocomplete="email" required>@error('email')<span class="im-profile-error">{{ $message }}</span>@enderror
                    <div class="im-profile-email-confirm"><label for="im-profile-email-pass">Konfirmasi password saat mengubah email</label><input id="im-profile-email-pass" type="password" wire:model="emailPassword" autocomplete="current-password" placeholder="Isi hanya jika mengubah email">@error('emailPassword')<span class="im-profile-error">{{ $message }}</span>@enderror</div>
                    <div class="im-profile-actions"><button class="btn btn-gradient btn-primary im-profile-btn im-profile-primary" type="submit" wire:loading.attr="disabled" wire:target="saveProfile">Simpan profil</button><button class="btn btn-gradient btn-secondary im-profile-btn" type="button" onclick="window.location.reload()">Batal</button></div>
                </form>
            </div>
```

### 2.2 Form identitas akun

![Form identitas akun uji.](../../images/04-student/06-profile/02-profile-main.png)

*Bukti: `02-profile-main.png` — Form identitas akun uji.*

**Fungsi dan mekanisme implementasi**

Form mengikat name, email dan emailPassword. saveProfile melakukan trim nama/email, memeriksa nama 2–255 karakter, email valid dan unik kecuali record sendiri. Bila email berubah, password akun harus diverifikasi; perubahan email mereset email_verified_at. Input yang salah tidak diteruskan ke save.

**Cuplikan source — [student-profile.blade.php · 101–104](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-profile.blade.php#L101-L104)**

```blade
                <form wire:submit="saveProfile" class="im-profile-form">
                    <label for="im-profile-name">Nama lengkap</label><input id="im-profile-name" type="text" wire:model="name" maxlength="255" autocomplete="name" required>@error('name')<span class="im-profile-error">{{ $message }}</span>@enderror
                    <label for="im-profile-email">Alamat email</label><input id="im-profile-email" type="email" wire:model="email" maxlength="255" autocomplete="email" required>@error('email')<span class="im-profile-error">{{ $message }}</span>@enderror
                    <div class="im-profile-email-confirm"><label for="im-profile-email-pass">Konfirmasi password saat mengubah email</label><input id="im-profile-email-pass" type="password" wire:model="emailPassword" autocomplete="current-password" placeholder="Isi hanya jika mengubah email">@error('emailPassword')<span class="im-profile-error">{{ $message }}</span>@enderror</div>
```

**Cuplikan source — [StudentProfile.php · 46–61](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Student/Pages/StudentProfile.php#L46-L61)**

```php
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
```

### 2.3 Save Profile dan Cancel

![Field dan tombol Save Profile.](../../images/04-student/06-profile/03-profile-interaction.png)

*Bukti: `03-profile-interaction.png` — Field dan tombol Save Profile.*

**Fungsi dan mekanisme implementasi**

wire:submit memanggil saveProfile, tombol disabled saat loading. Handler mengisi model User milik akun, menyimpan, membersihkan emailPassword dan mengirim toast. Cancel pada Blade melakukan reload, bukan mutasi record. Validasi server tetap berlaku meskipun browser mengirim request langsung.

**Cuplikan source — [student-profile.blade.php · 101–107](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-profile.blade.php#L101-L107)**

```blade
                <form wire:submit="saveProfile" class="im-profile-form">
                    <label for="im-profile-name">Nama lengkap</label><input id="im-profile-name" type="text" wire:model="name" maxlength="255" autocomplete="name" required>@error('name')<span class="im-profile-error">{{ $message }}</span>@enderror
                    <label for="im-profile-email">Alamat email</label><input id="im-profile-email" type="email" wire:model="email" maxlength="255" autocomplete="email" required>@error('email')<span class="im-profile-error">{{ $message }}</span>@enderror
                    <div class="im-profile-email-confirm"><label for="im-profile-email-pass">Konfirmasi password saat mengubah email</label><input id="im-profile-email-pass" type="password" wire:model="emailPassword" autocomplete="current-password" placeholder="Isi hanya jika mengubah email">@error('emailPassword')<span class="im-profile-error">{{ $message }}</span>@enderror</div>
                    <div class="im-profile-actions"><button class="btn btn-gradient btn-primary im-profile-btn im-profile-primary" type="submit" wire:loading.attr="disabled" wire:target="saveProfile">Simpan profil</button><button class="btn btn-gradient btn-secondary im-profile-btn" type="button" onclick="window.location.reload()">Batal</button></div>
                </form>
            </div>
```

**Cuplikan source — [StudentProfile.php · 46–70](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Student/Pages/StudentProfile.php#L46-L70)**

```php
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
        session()->flash('profile_success', 'Profil berhasil diperbarui.');
        $this->profileToast('Profil berhasil diperbarui.');
    }
```

### 2.4 Hasil penyimpanan profil

![Pesan sukses aktual setelah update yang sah.](../../images/04-student/06-profile/04-profile-result.png)

*Bukti: `04-profile-result.png` — Pesan sukses aktual setelah update yang sah.*

**Fungsi dan mekanisme implementasi**

Setelah validasi dan save, handler memanggil profileToast dengan pesan berhasil. Toast adalah respons dari aksi aktual; screenshot sebelum submit tidak membuktikan data tersimpan. Field verifikasi email dikosongkan. Jangan menampilkan informasi pribadi akun lain.

**Cuplikan source — [StudentProfile.php · 62–83](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Student/Pages/StudentProfile.php#L62-L83)**

```php
        if ($this->email !== $user->email) {
            $user->email = $this->email;
            $user->email_verified_at = null;
        }
        $user->save();
        $this->reset('emailPassword');
        session()->flash('profile_success', 'Profil berhasil diperbarui.');
        $this->profileToast('Profil berhasil diperbarui.');
    }

    // IMNEHNET_AVATAR_SECURE_FLYON_V2
    // IMNEHNET_STUDENT_PROFILE_V3: upload completes -> server validates and saves immediately.
    public function updatedAvatarUpload(): void
    {
        if ($this->avatarUpload !== null) {
            $this->saveAvatar();
        }
    }

    private function profileToast(string $message, string $type = 'success'): void
    {
        $this->dispatch('imnehnet-profile-toast', message: $message, type: $type);
```

### 2.5 Avatar upload

![Upload/Change Avatar dan preview akun uji.](../../images/04-student/06-profile/05-profile-avatar.png)

*Bukti: `05-profile-avatar.png` — Upload/Change Avatar dan preview akun uji.*

**Fungsi dan mekanisme implementasi**

File input menerima jpg/jpeg/png/webp dan wire:model avatarUpload; updatedAvatarUpload memicu saveAvatar. Backend memvalidasi MIME, ekstensi, maksimum 2048 KB dan dimensi 1–4096; getimagesize dan GD decode memeriksa data gambar. Gambar di-encode WebP quality 85 dan disimpan dengan path per user/UUID. Jika save gagal file baru dihapus, foto lama dibersihkan hanya pada direktori akun. Re-encoding bukan jaminan mutlak keamanan.

**Cuplikan source — [student-profile.blade.php · 69–99](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-profile.blade.php#L69-L99)**

```blade
                <form wire:submit="saveAvatar" class="im-profile-avatar-form" enctype="multipart/form-data">
                    <div class="im-avatar-flyon" data-file-upload='{"acceptedFiles":"image/jpeg,image/png,image/webp","maxFiles":1,"singleton":true}'>
                        <div class="im-avatar-flyon-row">
                            <div class="im-avatar-flyon-preview" data-file-upload-previews>
                                @if($avatarUpload)
                                    <img src="{{ $avatarUpload->temporaryUrl() }}" alt="Preview foto profil" />
                                @elseif(auth()->user()?->getFilamentAvatarUrl())
                                    <img src="{{ auth()->user()->getFilamentAvatarUrl() }}" alt="Foto profil" />
                                @else
                                    {!! $svg('user-round') !!}
                                @endif
                            </div>
                            <div class="im-avatar-flyon-actions">
                                <strong>Foto profil</strong>
                                <div class="im-avatar-flyon-buttons">
                                    <button type="button" class="btn btn-gradient btn-primary im-avatar-flyon-upload" data-file-upload-trigger aria-label="Upload photo">
                                        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V3m-5 5 5-5 5 5"/><path d="M4 16v4h16v-4"/></svg>
                                        Upload photo
                                    </button>
                                    <button type="button" class="btn btn-gradient btn-secondary im-avatar-flyon-delete" data-file-upload-clear>Delete</button>
                                </div>
                                <small>JPG, PNG, atau WebP · maksimal 2 MB · otomatis tersimpan setelah dipilih.</small>
                                <small wire:loading wire:target="avatarUpload,saveAvatar" role="status">Memproses foto...</small>
                                <input id="im-avatar-file" class="im-avatar-flyon-input" type="file" wire:model="avatarUpload" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" aria-label="Pilih gambar avatar" />
                            </div>
                        </div>
                        <p class="im-avatar-flyon-alert" role="alert" aria-live="polite" hidden></p>
                    </div>
                    @error('avatarUpload')<p class="im-profile-error" role="alert">{{ $message }}</p>@enderror
                    
                </form>
```

**Cuplikan source — [StudentProfile.php · 74–110](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Student/Pages/StudentProfile.php#L74-L110)**

```php
    public function updatedAvatarUpload(): void
    {
        if ($this->avatarUpload !== null) {
            $this->saveAvatar();
        }
    }

    private function profileToast(string $message, string $type = 'success'): void
    {
        $this->dispatch('imnehnet-profile-toast', message: $message, type: $type);
    }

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
            $this->addError('avatarUpload', 'Pemrosesan gambar tidak tersedia di server (PHP GD).');
            return;
        }
```

**Cuplikan source — [StudentProfile.php · 111–153](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Student/Pages/StudentProfile.php#L111-L153)**

```php

        // Decode and re-encode the image: never store raw uploaded bytes.
        // This strips embedded scripts, metadata and most image polyglot payloads.
        $image = @imagecreatefromstring(file_get_contents($temp));
        if ($image === false) {
            $this->addError('avatarUpload', 'Gambar tidak dapat diproses.');
            return;
        }
        $encoded = null;
        try {
            ob_start();
            $ok = imagewebp($image, null, 85);
            $encoded = ob_get_clean();
            if (! $ok || ! is_string($encoded) || $encoded === '') {
                $this->addError('avatarUpload', 'Gagal memproses gambar.');
                return;
            }
        } finally {
            imagedestroy($image);
        }

        $directory = 'student-avatars/'.$user->getKey();
        $path = $directory.'/'.(string) \Illuminate\Support\Str::uuid().'.webp';
        if (! \Illuminate\Support\Facades\Storage::disk('public')->put($path, $encoded)) {
            $this->addError('avatarUpload', 'Gagal menyimpan foto profil.');
            return;
        }
        $old = $user->avatar_url;
        try {
            $user->avatar_url = $path;
            $user->save();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($path);
            throw $e;
        }
        if ($old && str_starts_with($old, $directory.'/')) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($old);
        }
        $this->reset('avatarUpload');
        session()->flash('profile_success', 'Foto profil berhasil diperbarui.');
        $this->profileToast('Foto profil berhasil diperbarui.');
    }

```

### 2.6 Change Password

![Form password lama, baru, konfirmasi kosong.](../../images/04-student/06-profile/06-profile-change-password.png)

*Bukti: `06-profile-change-password.png` — Form password lama, baru, konfirmasi kosong.*

**Fungsi dan mekanisme implementasi**

Form mengikat tiga field dan memanggil changePassword. Backend memeriksa password saat ini, min 8, mixedCase, numbers, symbols, confirmed; Hash::check menolak reuse password lama. Assignment ke model diolah oleh cast hashed ketika save. Input direset dan toast tampil; handler tidak secara eksplisit meregenerasi session seperti Admin System Settings.

**Cuplikan source — [student-profile.blade.php · 111–119](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-profile.blade.php#L111-L119)**

```blade
            <form wire:submit="changePassword" class="im-profile-card-body im-profile-form">
                <label for="im-old-pass">Password saat ini</label><div class="im-profile-password"><input id="im-old-pass" type="password" wire:model="currentPassword" autocomplete="current-password" required><button type="button" aria-label="Tampilkan password" data-im-profile-eye>{!! $svg('eye') !!}</button></div>@error('currentPassword')<span class="im-profile-error">{{ $message }}</span>@enderror
                <label for="im-new-pass">Password baru</label><div class="im-profile-password"><input id="im-new-pass" type="password" wire:model="newPassword" autocomplete="new-password" required><button type="button" aria-label="Tampilkan password" data-im-profile-eye>{!! $svg('eye') !!}</button></div>@error('newPassword')<span class="im-profile-error">{{ $message }}</span>@enderror
                <label for="im-confirm-pass">Konfirmasi password baru</label><div class="im-profile-password"><input id="im-confirm-pass" type="password" wire:model="newPasswordConfirmation" autocomplete="new-password" required><button type="button" aria-label="Tampilkan password" data-im-profile-eye>{!! $svg('eye') !!}</button></div>@error('newPasswordConfirmation')<span class="im-profile-error">{{ $message }}</span>@enderror
                <div class="im-profile-rules">Password baru harus memenuhi:<span>○ Minimal 8 karakter</span><span>○ Minimal satu huruf besar dan kecil</span><span>○ Minimal satu angka</span><span>○ Minimal satu simbol</span></div>
                <div class="im-profile-actions"><button type="submit" class="btn btn-gradient btn-primary im-profile-btn im-profile-primary" wire:loading.attr="disabled" wire:target="changePassword">Perbarui password</button><button type="reset" class="btn btn-gradient btn-secondary im-profile-btn">Batal</button></div>
            </form>
        </section>
    </div>
```

**Cuplikan source — [StudentProfile.php · 169–186](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Student/Pages/StudentProfile.php#L169-L186)**

```php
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
```

**Cuplikan source — [User.php · 53–65](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Models/User.php#L53-L65)**

```php
            'password' => 'hashed',
            'role' => UserRole::class,
            'status' => UserStatus::class,
            'must_change_password' => 'boolean',
            'last_login_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    /**
     * The environments this account owns.
     *
     * A student may own more than one: the inventory keys ownership on a
```

### 2.7 Validation feedback

![Pesan validasi pada input akun uji.](../../images/04-student/06-profile/07-profile-validation.png)

*Bukti: `07-profile-validation.png` — Pesan validasi pada input akun uji.*

**Fungsi dan mekanisme implementasi**

Error per field dirender dengan @error, sementara validate dan pemeriksaan Hash::check menentukan validitas server. Email berubah memerlukan verifikasi password; password baru harus memenuhi policy dan berbeda dari password lama. Pesan validasi harus berasal dari pengujian input yang sah; biarkan password asli tidak terlihat.

**Cuplikan source — [student-profile.blade.php · 101–104](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-profile.blade.php#L101-L104)**

```blade
                <form wire:submit="saveProfile" class="im-profile-form">
                    <label for="im-profile-name">Nama lengkap</label><input id="im-profile-name" type="text" wire:model="name" maxlength="255" autocomplete="name" required>@error('name')<span class="im-profile-error">{{ $message }}</span>@enderror
                    <label for="im-profile-email">Alamat email</label><input id="im-profile-email" type="email" wire:model="email" maxlength="255" autocomplete="email" required>@error('email')<span class="im-profile-error">{{ $message }}</span>@enderror
                    <div class="im-profile-email-confirm"><label for="im-profile-email-pass">Konfirmasi password saat mengubah email</label><input id="im-profile-email-pass" type="password" wire:model="emailPassword" autocomplete="current-password" placeholder="Isi hanya jika mengubah email">@error('emailPassword')<span class="im-profile-error">{{ $message }}</span>@enderror</div>
```

**Cuplikan source — [student-profile.blade.php · 111–116](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-profile.blade.php#L111-L116)**

```blade
            <form wire:submit="changePassword" class="im-profile-card-body im-profile-form">
                <label for="im-old-pass">Password saat ini</label><div class="im-profile-password"><input id="im-old-pass" type="password" wire:model="currentPassword" autocomplete="current-password" required><button type="button" aria-label="Tampilkan password" data-im-profile-eye>{!! $svg('eye') !!}</button></div>@error('currentPassword')<span class="im-profile-error">{{ $message }}</span>@enderror
                <label for="im-new-pass">Password baru</label><div class="im-profile-password"><input id="im-new-pass" type="password" wire:model="newPassword" autocomplete="new-password" required><button type="button" aria-label="Tampilkan password" data-im-profile-eye>{!! $svg('eye') !!}</button></div>@error('newPassword')<span class="im-profile-error">{{ $message }}</span>@enderror
                <label for="im-confirm-pass">Konfirmasi password baru</label><div class="im-profile-password"><input id="im-confirm-pass" type="password" wire:model="newPasswordConfirmation" autocomplete="new-password" required><button type="button" aria-label="Tampilkan password" data-im-profile-eye>{!! $svg('eye') !!}</button></div>@error('newPasswordConfirmation')<span class="im-profile-error">{{ $message }}</span>@enderror
                <div class="im-profile-rules">Password baru harus memenuhi:<span>○ Minimal 8 karakter</span><span>○ Minimal satu huruf besar dan kecil</span><span>○ Minimal satu angka</span><span>○ Minimal satu simbol</span></div>
                <div class="im-profile-actions"><button type="submit" class="btn btn-gradient btn-primary im-profile-btn im-profile-primary" wire:loading.attr="disabled" wire:target="changePassword">Perbarui password</button><button type="reset" class="btn btn-gradient btn-secondary im-profile-btn">Batal</button></div>
```

**Cuplikan source — [StudentProfile.php · 52–61](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Student/Pages/StudentProfile.php#L52-L61)**

```php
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
```

**Cuplikan source — [StudentProfile.php · 169–180](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Student/Pages/StudentProfile.php#L169-L180)**

```php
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
```

## Hasil Pengujian

**Pengujian fungsional bersama tim: PASS.** Halaman pengaturan akun Student dapat digunakan.

### Rincian pemeriksaan per fitur

| ID | Skenario | Hasil yang diharapkan | Hasil aktual | Status |
|---|---|---|---|---|
| STD-PROF-01 | Akses Profile | Route tersedia. | GET /student/profile terverifikasi. | PASS — implementasi |
| STD-PROF-02 | Edit profil | Form terhubung ke saveProfile(). | Binding lolos audit. | PASS — implementasi |
| STD-PROF-03 | Validasi email | Perubahan email memerlukan validasi dan password akun. | Rule unique dan Hash::check tersedia. | PASS — implementasi |
| STD-PROF-04 | Avatar | Upload terhubung ke saveAvatar() dengan validasi file. | Binding, validasi dan re-encoding tersedia pada source. | PASS — implementasi |
| STD-PROF-05 | Change Password | Form terhubung ke changePassword(). | Binding lolos audit; cast hashed terverifikasi. | PASS — implementasi |
| STD-PROF-06 | Validasi password baru | Konfirmasi, kompleksitas dan penolakan reuse tersedia. | Rule Password dan Hash::check ditemukan pada handler. | PASS — implementasi |

PASS — implementasi: pemeriksaan route, binding, handler atau source. PASS — runtime: hasil eksekusi yang tercatat. [Rekap pengujian tim dan bukti teknis](../evidence/2026-12-07-portal-source-audit.md).
