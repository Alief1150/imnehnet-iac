<?php



namespace App\Filament\Pages;



use Filament\Pages\Page;

use Filament\Panel;



// IMNEHNET_STUDENT_HD_V3

class StudentHistory extends Page

{

    // Hubungkan halaman Filament dengan template Blade yang menyajikan tabel riwayat.
    protected string $view = 'filament.pages.student-history';

    // Atur urutan menu History pada navigasi.
    protected static ?int $navigationSort = 4;



    // Tentukan segmen URL history sehingga halaman dapat diakses melalui panel Student.
    public static function getSlug(?Panel $panel = null): string

    {

        return 'history';

    }



    // Tentukan label menu pada navigasi Filament.
    public static function getNavigationLabel(): string

    {

        return 'History';

    }



    // Tentukan judul halaman History.
    public function getTitle(): string

    {

        return 'History';

    }



    // Batasi akses halaman pada panel Student dengan akun aktif.
    public static function canAccess(): bool

    {

        return \Filament\Facades\Filament::getCurrentPanel()?->getId() === 'student'

            && auth()->user()?->isActive() === true;

    }



    // IMNEHNET_HISTORY_V40
    // Handler Archive: mengajukan perubahan visibilitas riwayat milik Student.
    public function archiveHistory(int $id): void
    {
        $this->changeOwnHistory($id, true);
    }

    // Handler Restore: mengembalikan riwayat yang diarsipkan.
    public function restoreHistory(int $id): void
    {
        $this->changeOwnHistory($id, false);
    }

    // Menangani perubahan arsip berdasarkan ID riwayat dan arah perubahan.
    private function changeOwnHistory(int $id, bool $archive): void
    {
        // Ambil identitas pengguna dari sesi autentikasi.
        $user = auth()->user();
        // Tolak aksi apabila akun tidak aktif atau bukan Student.
        abort_unless($user?->isActive() === true && $user->role === \App\Enums\UserRole::Student, 403);
        try {
            // Delegasikan pemeriksaan kepemilikan dan perubahan visibilitas ke service HistoryVisibility.
            app(\App\Services\GuidedCtf\HistoryVisibility::class)->change($user, $id, $archive);
            // Tampilkan notifikasi keberhasilan sesuai jenis tindakan.
            \Filament\Notifications\Notification::make()->title($archive ? 'History archived' : 'History restored')->success()->send();
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException | \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $error) {
            // Tampilkan peringatan generik apabila sesi tidak tersedia atau belum layak diarsipkan.
            \Filament\Notifications\Notification::make()->title('History is unavailable or still linked to a lab')->warning()->send();
        }
        // Kembalikan pengguna ke daftar asal setelah aksi Archive atau Restore.
        $this->redirect(static::getUrl(panel: 'student').'?visibility='.($archive ? 'visible' : 'archived'));
    }

}
