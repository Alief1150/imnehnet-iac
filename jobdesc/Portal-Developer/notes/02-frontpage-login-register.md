# 02 — Frontpage, Login dan Registration

**Proyek:** IMNEHNET — Lab as a Service · **PIC:** Septihadi Malik (Portal Developer)  
**Audit source:** 7 Desember 2026 · [snapshot e6f327d](https://github.com/Alief1150/imnehnet-iac/commit/e6f327d9926a576282cdadd3ac0b51d0cdd7b011)  
**Rute:** `/; /student/login; /admin/login; /login/regist`

## 1. Fungsi dan alur

Dua panel Filament memakai model User yang sama. Presentasi login dikustomisasi, autentikasi tetap native Filament, sedangkan pendaftaran Student menggunakan Livewire. Alur: browser → route/panel → validasi/autentikasi → User/MySQL → session → panel yang diizinkan.

## 2. Implementasi per komponen UI

Cuplikan kode merujuk pada source aplikasi; screenshot mengikuti urutan komponen yang dibahas.

### 2.1 Akses awal

![Halaman awal atau redirect menuju login Student.](../images/02-frontpage-auth/01-frontpage.png)

*Bukti: `01-frontpage.png` — Halaman awal atau redirect menuju login Student.*

Route root mengarahkan ke /student/login. Named route login menunjuk ke panel Student; route register merender wrapper Blade sehingga tidak memerlukan halaman Admin. Rute ini tidak melakukan autentikasi sendiri.

**Cuplikan source** — [web.php · 6–8](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/routes/web.php#L6-L8)

```php
Route::get('/', function () {
    return redirect('/student/login');
});
```

**Source pendukung:** [web.php · 13-19](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/routes/web.php#L13-L19).

### 2.2 Login Student dan Admin

![Tab Login as Student aktif.](../images/02-frontpage-auth/02-login-student.png)

*Bukti: `02-login-student.png` — Tab Login as Student aktif.*

![Tab Login as Admin aktif.](../images/02-frontpage-auth/03-login-admin.png)

*Bukti: `03-login-admin.png` — Tab Login as Admin aktif.*

Tab memilih URL dan current panel, bukan mengubah role di database. Form memakai wire:submit authenticate; loading state menonaktifkan tombol dan mengubah label. Login.php memperluas native Filament Login dan memakai custom view; implementasi aktual memeriksa canAccessPanel (komentar lama tentang login panel-blind tidak lagi sesuai). Link Register hanya dirender pada tab Student.

**Cuplikan source** — [login.blade.php · 35–51](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/imnehnet/auth/login.blade.php#L35-L51)

```blade
<form wire:submit="authenticate"
      class="im-v5-form">

    {{ $this->form }}

    <button type="submit"
            class="im-v5-submit"
            wire:loading.attr="disabled"
            wire:target="authenticate">
        <span wire:loading.remove wire:target="authenticate">
            Sign in
        </span>
        <span wire:loading wire:target="authenticate">
            Signing in...
        </span>
    </button>
</form>
```

**Cuplikan source** — [Login.php · 51–54](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Auth/Pages/Login.php#L51-L54)

```php
protected function isUserAllowedToAccessPanel(Authenticatable $user): bool
{
    return ($panel = \Filament\Facades\Filament::getCurrentPanel()) !== null && $user instanceof \App\Models\User && $user->canAccessPanel($panel);
}
```

**Source pendukung:** [login.blade.php · 20-33](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/imnehnet/auth/login.blade.php#L20-L33) · [login.blade.php · 58-65](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/imnehnet/auth/login.blade.php#L58-L65) · [AdminPanelProvider.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Providers/Filament/AdminPanelProvider.php) · [StudentPanelProvider.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Providers/Filament/StudentPanelProvider.php).

### 2.3 Form registrasi dan validasi

![Form nama, email, password dan konfirmasi.](../images/02-frontpage-auth/04-register-student.png)

*Bukti: `04-register-student.png` — Form nama, email, password dan konfirmasi.*

![Checklist dan pesan validasi password tanpa secret.](../images/02-frontpage-auth/05-validasi-register.png)

*Bukti: `05-validasi-register.png` — Checklist dan pesan validasi password tanpa secret.*

wire:model mengikat input ke properti komponen; Alpine mengatur checklist dan reveal password untuk UX, tetapi server memutuskan valid/tidak. Password minimum 8, mixedCase (besar dan kecil), angka, simbol, serta konfirmasi. Email unik. Email dinormalisasi untuk penyimpanan dan key limiter. Percobaan gagal dihitung: 5 per kombinasi email+IP dalam 3600 detik. Ini bukan limiter global per IP dan tidak membuktikan bebas enumerasi email.

**Cuplikan source** — [register-student.blade.php · 26](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/livewire/register-student.blade.php#L26)

```blade
<form wire:submit="register">
```

**Cuplikan source** — [RegisterStudent.php · 83–97](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Livewire/RegisterStudent.php#L83-L97)

```php
$this->validate([
    'name' => ['required', 'string', 'max:255'],
    'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
    'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
], [
    // The length is the floor; the other three rules carry the strength.
    // Stated one at a time, because a field with four rules that reports
    // only that validation failed teaches nothing.
    'password.min' => 'Use at least 8 characters.',
    // Stated one rule at a time, because "failed validation" on a field
    // with four rules tells the student none of them.
    'password.mixed' => 'Add at least one uppercase letter.',
    'password.numbers' => 'Add at least one number.',
    'password.symbols' => 'Add at least one symbol, such as # or $.',
]);
```

**Cuplikan source** — [RegisterStudent.php · 138–141](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Livewire/RegisterStudent.php#L138-L141)

```php
private function throttleKey(string $email): string
{
    return 'register:'.Str::transliterate($email).'|'.$this->ip();
}
```

**Source pendukung:** [RegisterStudent.php · 43-47](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Livewire/RegisterStudent.php#L43-L47) · [RegisterStudent.php · 60-81](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Livewire/RegisterStudent.php#L60-L81) · [register-student.blade.php · 63-134](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/livewire/register-student.blade.php#L63-L134).

### 2.4 Hashing, penyimpanan dan audit

Hash::make menghasilkan hash satu arah; model User juga memakai cast hashed untuk assignment password lewat Eloquent. Password bukan plaintext yang disimpan oleh jalur ini. Hidden menyembunyikan password dan remember_token pada serialisasi model, bukan dari akses langsung database. Role Student dan status Active ditetapkan server (tidak menerima role dari form); tidak ada syarat approval atau verifikasi email pada handler ini. Sesudah save, REGISTERED dicatat tanpa password, Auth::login membuat sesi, Admin aktif diberi notifikasi dan Student diarahkan ke dashboard.

**Cuplikan source** — [RegisterStudent.php · 101–108](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Livewire/RegisterStudent.php#L101-L108)

```php
$user = new User;
$user->name = trim($this->name);
$user->email = $email;
$user->password = Hash::make($this->password);
$user->role = UserRole::Student;
$user->status = UserStatus::Active;
$user->must_change_password = false;
$user->save();
```

**Cuplikan source** — [User.php · 22](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Models/User.php#L22)

```php
#[Hidden(['password', 'remember_token'])]
```

**Cuplikan source** — [User.php · 49–60](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Models/User.php#L49-L60)

```php
protected function casts(): array
{
    return [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'role' => UserRole::class,
        'status' => UserStatus::class,
        'must_change_password' => 'boolean',
        'last_login_at' => 'datetime',
        'last_seen_at' => 'datetime',
    ];
}
```

**Source pendukung:** [RegisterStudent.php · 116-135](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Livewire/RegisterStudent.php#L116-L135) · [ActivityLogService.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Services/ActivityLogService.php) · [StudentRegistrationTest.php · 59-84](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/tests/Feature/Filament/StudentRegistrationTest.php#L59-L84).

### 2.5 Role dan redirect

![Dashboard tujuan setelah autentikasi sesuai role.](../images/02-frontpage-auth/06-redirect-role.png)

*Bukti: `06-redirect-role.png` — Dashboard tujuan setelah autentikasi sesuai role.*

User::canAccessPanel menolak akun non-Active; Admin/Lecturer menuju admin, role selain keduanya menuju student. Akses panel tidak memberi seluruh izin resource: tiap policy/action tetap memeriksa role. RedirectToOwnPanel bekerja setelah session tersedia dan mengarahkan akun yang sudah login ke panel yang diizinkan, bukan menjamin login sukses pada tab yang salah. Kedua panel menggunakan EncryptCookies, StartSession, AuthenticateSession dan PreventRequestForgery.

**Cuplikan source** — [User.php · 93–109](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Models/User.php#L93-L109)

```php
public function canAccessPanel(Panel $panel): bool
{
    if ($this->status !== UserStatus::Active) {
        return false;
    }

    return match ($panel->getId()) {
        // Lecturer reaches the admin panel so it can reach the console. Panel access
        // is not authorisation in itself: every administrative resource checks a
        // role of its own, and the console checks canOperateInfrastructure()
        // again at the point a shell is created. Being let through the door is not
        // being handed every key behind it.
        'admin' => $this->isAdmin() || $this->isLecturer(),
        'student' => ! $this->isAdmin() && ! $this->isLecturer(),
        default => false,
    };
}
```

**Source pendukung:** [RedirectToOwnPanel.php · 44-63](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Http/Middleware/RedirectToOwnPanel.php#L44-L63) · [PortalAuthorizationTest.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/tests/Feature/Authorization/PortalAuthorizationTest.php).

## Keamanan password lintas modul

Registrasi, create user manual dan Student Profile memakai mixedCase, angka, simbol, min 8. Admin System Settings memakai min 8, max 255, uppercase, angka, simbol dan confirmed; tidak mewajibkan lowercase secara eksplisit. Edit User punya ganti/reset password Student dengan Gate, verifikasi password lama Student atau password Admin, rate limiter, validasi ulang dan cast hashed. Password sementara hasil create tidak boleh ditampilkan pada dokumentasi; flag must_change_password tidak membuktikan penegakan first-login di semua route. Algoritma/cost efektif, TLS, secure cookies dan audit seluruh hash database production belum diverifikasi. Password akun berbeda dari kredensial terminal. Referensi: [Admin Users](03-admin/07-users.md), [System Settings](03-admin/10-system-settings.md), [Student Profile](04-student/06-profile.md).

## Hasil Pengujian

**Pengujian fungsional bersama tim: PASS.** Alur autentikasi Admin dan Student serta registrasi Student berhasil dijalankan.

### Rincian pemeriksaan per fitur

| ID | Skenario | Hasil yang diharapkan | Hasil aktual | Status |
|---|---|---|---|---|
| AUTH-01 | Akses awal dan route login | Route awal, login Student dan Admin tersedia. | Route registrasi dan kedua panel terverifikasi. | PASS — implementasi |
| AUTH-02 | Form registrasi | Form terhubung ke register() dengan validasi server. | Binding, validasi email unik dan password terverifikasi. | PASS — implementasi |
| AUTH-03 | Proteksi password | Password disimpan melalui hashing. | Hash::make dan cast hashed ditemukan pada source. | PASS — implementasi |
| AUTH-04 | Pembatasan registrasi | Rate limiter dan role Student ditetapkan backend. | Kedua mekanisme terverifikasi pada audit 23 November. | PASS — implementasi |
| AUTH-05 | Akses panel | Role dan status menentukan akses panel. | Guard panel dan redirect middleware terverifikasi. | PASS — implementasi |
| AUTH-06 | Integrasi database | Tabel users tersedia. | Query audit menemukan 10 akun (3 Admin, 7 Student) pada 23 November. | PASS — runtime |

PASS — implementasi: pemeriksaan route, binding, handler atau source. PASS — runtime: hasil eksekusi yang tercatat. [Rekap pengujian tim dan bukti teknis](evidence/2026-12-07-portal-source-audit.md).
