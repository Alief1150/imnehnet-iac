<?php



namespace App\Filament\Pages;



use Filament\Pages\Page;

use Filament\Panel;



// IMNEHNET_STUDENT_HD_V3

class StudentHistory extends Page

{

    protected string $view = 'filament.pages.student-history';

    protected static ?int $navigationSort = 4;



    public static function getSlug(?Panel $panel = null): string

    {

        return 'history';

    }



    public static function getNavigationLabel(): string

    {

        return 'History';

    }



    public function getTitle(): string

    {

        return 'History';

    }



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
        $user = auth()->user();
        abort_unless($user?->isActive() === true && $user->role === \App\Enums\UserRole::Student, 403);
        try {
            app(\App\Services\GuidedCtf\HistoryVisibility::class)->change($user, $id, $archive);
            \Filament\Notifications\Notification::make()->title($archive ? 'History archived' : 'History restored')->success()->send();
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException | \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $error) {
            \Filament\Notifications\Notification::make()->title('History is unavailable or still linked to a lab')->warning()->send();
        }
        $this->redirect(static::getUrl(panel: 'student').'?visibility='.($archive ? 'visible' : 'archived'));
    }

}
