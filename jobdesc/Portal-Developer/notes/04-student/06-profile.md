# 04.06 — Student Profile

**Proyek:** IMNEHNET — Lab as a Service · **PIC:** Septihadi Malik (Portal Developer)  
**Audit source:** 7 Desember 2026 · [snapshot e6f327d](https://github.com/Alief1150/imnehnet-iac/commit/e6f327d9926a576282cdadd3ac0b51d0cdd7b011)  
**Rute:** `/student/profile`

## 1. Fungsi dan alur

Profile mengelola nama, email, avatar dan password milik akun login. Blade mengikat field ke StudentProfile dan menampilkan validation errors/toast; backend memeriksa data sebelum menyimpan ke User. Password menggunakan cast hashed yang sama dengan registrasi.

## 2. Implementasi per komponen UI

Cuplikan kode merujuk pada source aplikasi; screenshot mengikuti urutan komponen yang dibahas.

### 2.1 Overview, form dan Save Profile

![Halaman Profile Student.](../../images/04-student/06-profile/01-profile-overview.png)

*Bukti: `01-profile-overview.png` — Halaman Profile Student.*

![Form identitas akun uji.](../../images/04-student/06-profile/02-profile-main.png)

*Bukti: `02-profile-main.png` — Form identitas akun uji.*

![Field dan tombol Save Profile.](../../images/04-student/06-profile/03-profile-interaction.png)

*Bukti: `03-profile-interaction.png` — Field dan tombol Save Profile.*

![Pesan sukses aktual setelah update yang sah.](../../images/04-student/06-profile/04-profile-result.png)

*Bukti: `04-profile-result.png` — Pesan sukses aktual setelah update yang sah.*

wire:submit saveProfile memanggil handler pada auth()->user. Nama/email di-trim; nama 2–255, email valid/unik dengan ignore record sendiri. Saat email berubah, emailPassword required dan Hash::check harus lulus; email_verified_at direset. Jika gagal, handler menambahkan error tanpa save. Setelah save, field verifikasi dibersihkan dan notifikasi tampil.

**Cuplikan source** — [StudentProfile.php · 46–70](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Student/Pages/StudentProfile.php#L46-L70)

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

**Source pendukung:** [student-profile.blade.php · 101-107](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/student-profile.blade.php#L101-L107).

### 2.2 Avatar upload

![Upload/Change Avatar dan preview akun uji.](../../images/04-student/06-profile/05-profile-avatar.png)

*Bukti: `05-profile-avatar.png` — Upload/Change Avatar dan preview akun uji.*

Server memvalidasi file maksimal 2048 KB, MIME dan ekstensi JPG/PNG/WebP, dimensi 1–4096 px. getimagesize dan GD decode memeriksa file aktual. Gambar di-encode WebP quality 85, path per user dan UUID. Jika save DB gagal, file baru dihapus; file lama dihapus hanya jika berada pada direktori akun. Re-encoding mengurangi risiko payload/metadata, bukan jaminan mutlak semua upload aman.

**Cuplikan source** — [StudentProfile.php · 91–98](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Student/Pages/StudentProfile.php#L91-L98)

```php
$this->validate([
    'avatarUpload' => [
        'required', 'file', 'max:2048',
        'mimetypes:image/jpeg,image/png,image/webp',
        'mimes:jpg,jpeg,png,webp',
        'dimensions:min_width=1,min_height=1,max_width=4096,max_height=4096',
    ],
]);
```

**Source pendukung:** [StudentProfile.php · 86-153](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Student/Pages/StudentProfile.php#L86-L153) · [student-profile.blade.php · 66-99](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/student-profile.blade.php#L66-L99).

### 2.3 Change Password dan validasi

![Form password lama, baru, konfirmasi kosong.](../../images/04-student/06-profile/06-profile-change-password.png)

*Bukti: `06-profile-change-password.png` — Form password lama, baru, konfirmasi kosong.*

![Pesan validasi pada input akun uji.](../../images/04-student/06-profile/07-profile-validation.png)

*Bukti: `07-profile-validation.png` — Pesan validasi pada input akun uji.*

current_password membuktikan password lama terhadap user login. Password baru minimum 8, besar/kecil, angka, simbol, sama dengan konfirmasi. Hash::check menolak reuse password lama. Assignment newPassword ke User bukan penyimpanan plaintext: cast hashed mengolahnya ketika model disimpan. Field dibersihkan dan toast sukses tampil setelah save. Handler ini tidak secara eksplisit meregenerasi session seperti SystemSettings Admin; jangan mengklaim semua jalur identik atau seluruh sesi lama otomatis dicabut.

**Cuplikan source** — [StudentProfile.php · 169–186](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Student/Pages/StudentProfile.php#L169-L186)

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

**Cuplikan source** — [User.php · 53](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Models/User.php#L53)

```php
'password' => 'hashed',
```

**Source pendukung:** [student-profile.blade.php · 110-119](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/student-profile.blade.php#L110-L119) · [User.php · 53-65](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Models/User.php#L53-L65) · [Keamanan autentikasi](../02-frontpage-login-register.md).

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
