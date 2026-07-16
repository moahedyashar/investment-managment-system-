<?php

declare(strict_types=1);

namespace App\Livewire\Portal;

use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.portal')]
class Notifications extends Component
{
    public function markRead(string $id): void
    {
        auth()->user()->notifications()->where('id', $id)->whereNull('read_at')->update(['read_at' => now()]);
    }

    public function markAllRead(): void
    {
        auth()->user()->unreadNotifications->markAsRead();
    }

    public function render(): View
    {
        return view('livewire.portal.notifications', [
            'items' => auth()->user()->notifications()->latest()->limit(50)->get(),
        ]);
    }
}
