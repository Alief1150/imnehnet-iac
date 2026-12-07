# 02 — Frontpage, Login dan Registration

**Proyek:** IMNEHNET — Lab as a Service · **PIC:** Septihadi Malik (Portal Developer)  
**Audit source:** 7 Desember 2026 · [snapshot source 891d542](https://github.com/Alief1150/imnehnet-iac/commit/891d54256e4e6a687b16a769d81687e14a42a281) · uraian per gambar terbaru  
**Rute:** `/; /student/login; /admin/login; /login/regist`

## 1. Fungsi dan alur

Dua panel Filament memakai model User yang sama. Presentasi login dikustomisasi, autentikasi tetap native Filament, sedangkan pendaftaran Student menggunakan Livewire. Alur: browser → route/panel → validasi/autentikasi → User/MySQL → session → panel yang diizinkan.

## 2. Implementasi per gambar dan action

Cuplikan diambil dari source GitHub yang ditautkan. Login Blade dan route production masih tercatat berbeda dalam inventory 7 Desember; uraian tersebut menjelaskan snapshot repository, bukan klaim kesamaan byte dengan server.

### 2.1 Frontpage dan route awal

![Halaman awal atau redirect menuju login Student.](../images/02-frontpage-auth/01-frontpage.png)

*Bukti: `01-frontpage.png` — Halaman awal atau redirect menuju login Student.*

**Fungsi dan mekanisme implementasi**

Route GET / mengembalikan redirect ke /student/login. Named route login menunjuk route autentikasi Student; self-registration memakai Route::view agar wrapper Blade memuat komponen Livewire. Route ini hanya mengarahkan browser, bukan memvalidasi credential. routes/web.php masih memiliki perbedaan production yang belum diekspor, sehingga cuplikan ini adalah source repository.

**Cuplikan source — [web.php · 6–22](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/routes/web.php#L6-L22)**

```php
Route::get('/', function () {
    return redirect('/student/login');
});

// Named login so the landing page and the registration form have one address to
// point at, rather than each hard-coding the panel path. The panel is the only
// thing that authenticates; this is a redirect to it.
Route::get('/login', function () {
    return redirect()->route('filament.student.auth.login'); // IMNEHNET_AUTH_V6
})->name('login');

// Self-registration. Public on purpose: that is the point of it. What bounds it
// is the per-student environment quota, the role being assigned server-side, and
// the rate limit inside the component.
// A view, not the component class: pointing the route straight at the Livewire
// class makes Livewire look for a layout named "layouts", which does not exist.
Route::view('/login/regist', 'imnehnet.auth.register')->name('register');
```

### 2.2 Login as Student

![Tab Login as Student aktif.](../images/02-frontpage-auth/02-login-student.png)

*Bukti: `02-login-student.png` — Tab Login as Student aktif.*

**Fungsi dan mekanisme implementasi**

Tab Student mengarah named route panel Student, dengan active dan aria-current berdasarkan currentPanel. Form wire:submit authenticate menjalankan autentikasi native Filament melalui custom Blade; tombol disabled selama request dan menampilkan Signing in. Link Register hanya tampil pada panel Student. Login class memeriksa canAccessPanel; memilih tab tidak mengubah role database.

**Cuplikan source — [login.blade.php · 19–26](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/imnehnet/auth/login.blade.php#L19-L26)**

```blade
                @php($imLoginPanel = filament()->getCurrentPanel()?->getId())
                <nav class="im-v5-tabs" aria-label="Login role">
                    <a href="{{ route('filament.student.auth.login') }}"
                       class="{{ $imLoginPanel === 'student' ? 'active' : '' }}"
                       @if($imLoginPanel === 'student') aria-current="page" @endif>
                        <i data-lucide="user-round" aria-hidden="true"></i>
                        Login as Student
                    </a>
```

**Cuplikan source — [login.blade.php · 35–51](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/imnehnet/auth/login.blade.php#L35-L51)**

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

**Cuplikan source — [login.blade.php · 58–63](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/imnehnet/auth/login.blade.php#L58-L63)**

```blade
                @if(filament()->getCurrentPanel()?->getId() === 'student' && \Illuminate\Support\Facades\Route::has('register'))
                    <p class="im-v5-register">
                        Don't have an account?
                        <a href="{{ route('register') }}">Register as a student</a>
                    </p>
                @endif
```

**Cuplikan source — [Login.php · 51–54](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Auth/Pages/Login.php#L51-L54)**

```php
    protected function isUserAllowedToAccessPanel(Authenticatable $user): bool
    {
        return ($panel = \Filament\Facades\Filament::getCurrentPanel()) !== null && $user instanceof \App\Models\User && $user->canAccessPanel($panel);
    }
```

### 2.3 Login as Admin

![Tab Login as Admin aktif.](../images/02-frontpage-auth/03-login-admin.png)

*Bukti: `03-login-admin.png` — Tab Login as Admin aktif.*

**Fungsi dan mekanisme implementasi**

Tab Admin menuju route autentikasi Admin. Kedua panel menggunakan custom login yang sama, tetapi akses panel ditentukan User::canAccessPanel: Admin/Lecturer yang aktif diizinkan ke admin, Student tidak. Tombol Sign in menjalankan native authentication, bukan memberi hak admin melalui parameter tab. Resource policy tetap memeriksa role khusus; Lecturer bukan otomatis Admin. Login pada tab yang salah tidak dijamin sukses.

**Cuplikan source — [login.blade.php · 27–33](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/imnehnet/auth/login.blade.php#L27-L33)**

```blade
                    <a href="{{ route('filament.admin.auth.login') }}"
                       class="{{ $imLoginPanel === 'admin' ? 'active' : '' }}"
                       @if($imLoginPanel === 'admin') aria-current="page" @endif>
                        <i data-lucide="shield-check" aria-hidden="true"></i>
                        Login as Admin
                    </a>
                </nav>
```

**Cuplikan source — [Login.php · 29–34](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Auth/Pages/Login.php#L29-L34)**

```php
class Login extends BaseLogin
{
    // IMNEHNET_LOGIN_CUSTOM_V5
    // Custom Blade presentation; native Filament authentication.
    protected string $view = 'imnehnet.auth.login';

```

**Cuplikan source — [Login.php · 51–54](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Auth/Pages/Login.php#L51-L54)**

```php
    protected function isUserAllowedToAccessPanel(Authenticatable $user): bool
    {
        return ($panel = \Filament\Facades\Filament::getCurrentPanel()) !== null && $user instanceof \App\Models\User && $user->canAccessPanel($panel);
    }
```

**Cuplikan source — [User.php · 93–109](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Models/User.php#L93-L109)**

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

### 2.4 Register Student

![Form nama, email, password dan konfirmasi.](../images/02-frontpage-auth/04-register-student.png)

*Bukti: `04-register-student.png` — Form nama, email, password dan konfirmasi.*

**Fungsi dan mekanisme implementasi**

Form Livewire mengikat nama, email, password dan konfirmasi. Handler menormalisasi email, menjalankan rate limit dan validasi sebelum membuat model. Role Student serta status Active ditetapkan server, bukan nilai pilihan browser; password disimpan dengan Hash::make dan cast hashed. Setelah save, REGISTERED dicatat, Auth::login membuat sesi, Admin aktif dinotifikasi dan Student diarahkan ke dashboard. Handler tidak mensyaratkan approval atau verifikasi email. Jangan tampilkan password pada screenshot.

**Cuplikan source — [register-student.blade.php · 26–45](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/livewire/register-student.blade.php#L26-L45)**

```blade
    <form wire:submit="register">
        <div class="imnehnet-auth-field">
            <label for="name" class="imnehnet-auth-label">Name</label>
            <input
                id="name"
                type="text"
                wire:model="name"
                autocomplete="name"
                required
                autofocus
                class="imnehnet-auth-input"
                placeholder="Your name"
            >
            @error('name')
                <p class="imnehnet-auth-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="imnehnet-auth-field">
            <label for="email" class="imnehnet-auth-label">Email address</label>
```

**Cuplikan source — [RegisterStudent.php · 83–108](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Livewire/RegisterStudent.php#L83-L108)**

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

        // Assigned property by property. Nothing from the request reaches fill(),
        // so the role and the status cannot be chosen by whoever submits it.
        $user = new User;
        $user->name = trim($this->name);
        $user->email = $email;
        $user->password = Hash::make($this->password);
        $user->role = UserRole::Student;
        $user->status = UserStatus::Active;
        $user->must_change_password = false;
        $user->save();
```

**Cuplikan source — [RegisterStudent.php · 116–135](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Livewire/RegisterStudent.php#L116-L135)**

```php
        $activity->record(
            actor: $user,
            action: ActivityAction::Registered,
            resource: $user,
            status: 'completed',
            description: sprintf('Self-registered as a student from %s.', $this->ip()),
            metadata: ['role' => UserRole::Student->value],
        );

        Auth::login($user);

        // Notify all administrators about the new student registration.
        foreach (User::query()->where('role', UserRole::Admin->value)->where('status', UserStatus::Active->value)->get() as $admin) {
            $admin->notify(new NewStudentRegistered($user));
        }

        // /student, not /admin. The account created here is a student, and
        // sending it to the administrative panel said otherwise the moment it
        // was created.
        $this->redirect(route('filament.student.pages.dashboard'), navigate: false);
```

**Cuplikan source — [User.php · 49–59](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Models/User.php#L49-L59)**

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
```

### 2.5 Validasi registrasi dan password

![Checklist dan pesan validasi password tanpa secret.](../images/02-frontpage-auth/05-validasi-register.png)

*Bukti: `05-validasi-register.png` — Checklist dan pesan validasi password tanpa secret.*

**Fungsi dan mekanisme implementasi**

Checklist Alpine/reveal password meningkatkan UX, tetapi server tetap memvalidasi required, email unik, min 8, mixedCase, numbers, symbols, confirmed. Email dinormalisasi untuk throttle key email+IP; percobaan dihitung sebelum validasi, maksimum 5 dalam 3600 detik, lalu pesan cooldown. Limiter ini bukan limiter global per IP dan tidak membuktikan tidak adanya enumerasi akun. Hash hanya dibuat setelah validasi lulus.

**Cuplikan source — [register-student.blade.php · 63–134](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/livewire/register-student.blade.php#L63-L134)**

```blade
        <div x-data="{ value: '', show: false }" class="imnehnet-auth-field">
            <label for="password" class="imnehnet-auth-label">Password</label>
            <div class="imnehnet-auth-reveal-wrap">
                <input
                    id="password"
                    :type="show ? 'text' : 'password'"
                    wire:model="password"
                    @input="value = $event.target.value"
                    autocomplete="new-password"
                    required
                    class="imnehnet-auth-input imnehnet-auth-input-has-reveal"
                    placeholder="Choose a password"
                >
                <button
                    type="button"
                    @click="show = !show"
                    class="imnehnet-auth-reveal"
                    :aria-label="show ? 'Hide password' : 'Show password'"
                    :title="show ? 'Hide password' : 'Show password'"
                >
                    {{-- Eye, shown while the password is hidden --}}
                    <svg x-show="! show" x-cloak xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z" />
                        <circle cx="12" cy="12" r="3" />
                    </svg>
                    {{-- Eye with a stroke through it, shown while it is visible --}}
                    <svg x-show="show" x-cloak xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M10.733 5.076a10.744 10.744 0 0 1 3.517 2.453c3.63 3.19 5.833 7.353 5.833 7.353a18.03 18.03 0 0 1-2.782 4.143M6.515 6.515A18.03 18.03 0 0 0 1.667 12s2.203 4.163 5.833 7.353c1.073.96 2.197 1.766 3.36 2.411" />
                        <path d="M2.667 2.667l18.666 18.666" />
                        <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24" />
                    </svg>
                </button>
            </div>

            {{-- The four rules the server enforces, so a student can see what is
                 missing instead of submitting and being told only that validation
                 failed. data-met drives the colour in the stylesheet. --}}
            <ul class="imnehnet-auth-checks" x-show="value.length > 0" x-cloak aria-live="polite">
                @foreach ([
                    ['value.length >= 8', 'At least 8 characters'],
                    ['/[A-Z]/.test(value)', 'One uppercase letter'],
                    ['/[a-z]/.test(value)', 'One lowercase letter'],
                    ['/[0-9]/.test(value)', 'One number'],
                    ['/[^A-Za-z0-9]/.test(value)', 'One symbol, e.g. # or $'],
                ] as [$test, $label])
                    <li class="imnehnet-auth-check" :data-met="{{ $test }}">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M20 6 9 17l-5-5" />
                        </svg>
                        <span>{{ $label }}</span>
                    </li>
                @endforeach
            </ul>

            @error('password')
                <p class="imnehnet-auth-error">{{ $message }}</p>
            @enderror
        </div>

        <div x-data="{ show: false }" class="imnehnet-auth-field">

    <label for="password_confirmation" class="imnehnet-auth-label">Confirm password</label>

    <div class="imnehnet-auth-reveal-wrap">

        <input

            id="password_confirmation"

            :type="show ? 'text' : 'password'"

            wire:model="password_confirmation"
```

**Cuplikan source — [RegisterStudent.php · 43–47](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Livewire/RegisterStudent.php#L43-L47)**

```php
    /** Attempts allowed from one address for one address before a cooldown. */
    private const ATTEMPTS = 5;

    /** Seconds before another attempt is allowed. */
    private const DECAY_SECONDS = 3600;
```

**Cuplikan source — [RegisterStudent.php · 60–97](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Livewire/RegisterStudent.php#L60-L97)**

```php
    public function register(ActivityLogService $activity): void
    {
        $email = Str::lower(trim($this->email));
        $key = $this->throttleKey($email);

        // Checked before validating, and counted on every attempt including the
        // ones that fail. Validating first would mean a submission that never
        // reached the limiter, so the endpoint could be driven as fast as the
        // network allows to find out which addresses already have accounts and
        // to create nothing at all.
        if (RateLimiter::tooManyAttempts($key, self::ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'email' => sprintf(
                    'Too many registration attempts from this browser. Try again in %d minutes.',
                    (int) ceil($seconds / 60),
                ),
            ]);
        }

        RateLimiter::hit($key, self::DECAY_SECONDS);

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

**Cuplikan source — [RegisterStudent.php · 138–146](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Livewire/RegisterStudent.php#L138-L146)**

```php
    private function throttleKey(string $email): string
    {
        return 'register:'.Str::transliterate($email).'|'.$this->ip();
    }

    private function ip(): string
    {
        return request()->ip() ?? 'unknown';
    }
```

### 2.6 Redirect sesuai role

![Dashboard tujuan setelah autentikasi sesuai role.](../images/02-frontpage-auth/06-redirect-role.png)

*Bukti: `06-redirect-role.png` — Dashboard tujuan setelah autentikasi sesuai role.*

**Fungsi dan mekanisme implementasi**

User::canAccessPanel menolak akun non-Active dan panel tidak dikenal. Admin/Lecturer menuju admin, lainnya student berdasarkan match. Middleware RedirectToOwnPanel memeriksa akun yang sudah terautentikasi; bila panel saat ini tidak sesuai, ia menentukan panel yang diizinkan dan mengarahkan browser. Session/role tetap diperiksa pada request berikutnya. Access panel bukan izin universal semua resource.

**Cuplikan source — [User.php · 93–109](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Models/User.php#L93-L109)**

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

**Cuplikan source — [RedirectToOwnPanel.php · 44–63](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Http/Middleware/RedirectToOwnPanel.php#L44-L63)**

```php
    public function handle($request, Closure $next, ...$guards): Response
    {
        $user = $request->user();

        if ($user !== null && ! $user->canAccessPanel(Filament::getCurrentOrDefaultPanel())) {
            // IMNEHNET_AUTH_V6: follow panel policy, including Lecturer.
            $own = $user->canAccessPanel(Filament::getPanel('admin'))
                ? 'admin'
                : ($user->canAccessPanel(Filament::getPanel('student')) ? 'student' : null);
            if ($own === null) {
                return parent::handle($request, $next);
            }

            if ($user->canAccessPanel(Filament::getPanel($own))) {
                return redirect($own === 'admin' ? '/admin' : '/student');
            }
        }

        return parent::handle($request, $next);
    }
```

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
