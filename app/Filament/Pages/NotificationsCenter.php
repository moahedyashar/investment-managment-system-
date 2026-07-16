<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\User;
use Filament\Pages\Page;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;

/**
 * In-app notifications centre for back-office users: lists this user's
 * database notifications with read/unread state.
 */
class NotificationsCenter extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-bell';

    protected static string $view = 'filament.pages.notifications-center';

    protected static ?string $title = 'Notifications';

    protected static ?int $navigationSort = 95;

    public static function getNavigationBadge(): ?string
    {
        $count = auth()->user()?->unreadNotifications()->count() ?? 0;

        return $count > 0 ? (string) $count : null;
    }

    /**
     * @return Collection<int, DatabaseNotification>
     */
    public function notifications(): Collection
    {
        return $this->user()->notifications()->latest()->limit(50)->get();
    }

    public function markRead(string $id): void
    {
        $this->user()->notifications()->where('id', $id)->whereNull('read_at')->update(['read_at' => now()]);
    }

    public function markAllRead(): void
    {
        $this->user()->unreadNotifications->markAsRead();
    }

    private function user(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }
}
