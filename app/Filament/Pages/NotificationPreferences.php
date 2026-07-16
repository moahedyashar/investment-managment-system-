<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\NotificationCategory;
use App\Models\NotificationPreference;
use App\Models\User;
use Filament\Forms\Components\Fieldset;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

/**
 * Per-user control over which alert categories deliver, and on which channels.
 */
class NotificationPreferences extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-bell';

    protected static bool $shouldRegisterNavigation = false;

    protected static string $view = 'filament.pages.notification-preferences';

    protected static ?string $title = 'Notification preferences';

    /**
     * @var array<string, mixed>
     */
    public array $data = [];

    public function mount(): void
    {
        $user = $this->user();
        $existing = $user->notificationPreferences->keyBy(fn (NotificationPreference $p): string => $p->category->value);

        $state = [];
        foreach (NotificationCategory::cases() as $category) {
            $pref = $existing->get($category->value);
            $defaults = $category->defaultChannels();
            $state[$category->value] = [
                'mail' => $pref ? $pref->mail : in_array('mail', $defaults, true),
                'database' => $pref ? $pref->database : in_array('database', $defaults, true),
            ];
        }

        $this->form->fill(['preferences' => $state]);
    }

    public function form(Form $form): Form
    {
        $fieldsets = [];
        foreach (NotificationCategory::cases() as $category) {
            $fieldsets[] = Fieldset::make($category->getLabel())
                ->columns(2)
                ->schema([
                    Toggle::make("preferences.{$category->value}.database")->label('In-app'),
                    Toggle::make("preferences.{$category->value}.mail")->label('Email'),
                ]);
        }

        return $form->schema($fieldsets)->statePath('data');
    }

    public function save(): void
    {
        $user = $this->user();
        $preferences = $this->form->getState()['preferences'] ?? [];

        foreach (NotificationCategory::cases() as $category) {
            $channels = $preferences[$category->value] ?? [];
            NotificationPreference::updateOrCreate(
                ['user_id' => $user->id, 'category' => $category->value],
                ['mail' => (bool) ($channels['mail'] ?? false), 'database' => (bool) ($channels['database'] ?? false)],
            );
        }

        Notification::make()->title('Preferences saved')->success()->send();
    }

    private function user(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }
}
