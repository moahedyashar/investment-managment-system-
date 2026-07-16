<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Filament\Pages\NotificationPreferences;
use App\Filament\Pages\Security;
use App\Http\Middleware\EnsureTwoFactorChallengeCompleted;
use App\Support\Auth\Impersonation;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\MaxWidth;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->passwordReset()
            ->emailVerification()
            ->brandName('Investment Management')
            ->colors([
                // Ink / navy primary — the system's signature colour.
                'primary' => self::navy(),
                // Single warm accent for highlights, CTAs and chips.
                'accent' => Color::Amber,
                'gray' => Color::Slate,
                'success' => Color::Emerald,
                'warning' => Color::Amber,
                'danger' => Color::Rose,
                'info' => Color::Sky,
            ])
            ->font('Inter')
            ->maxContentWidth(MaxWidth::ScreenTwoExtraLarge)
            ->sidebarCollapsibleOnDesktop()
            // Stable ordering for navigation groups introduced by later phases.
            ->navigationGroups([
                'Clients',
                'Finance',
                'Investments',
                'Compliance',
                'Reports',
                'System',
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([])
            ->userMenuItems([
                MenuItem::make()
                    ->label('Security')
                    ->icon('heroicon-o-lock-closed')
                    ->url(fn (): string => Security::getUrl()),
                MenuItem::make()
                    ->label('Notification preferences')
                    ->icon('heroicon-o-bell')
                    ->url(fn (): string => NotificationPreferences::getUrl()),
            ])
            ->renderHook(
                PanelsRenderHook::BODY_START,
                fn (): string => app(Impersonation::class)->isImpersonating()
                    ? view('filament.impersonation-banner')->render()
                    : '',
            )
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                EnsureTwoFactorChallengeCompleted::class,
            ]);
    }

    /**
     * Curated navy palette used as the panel primary colour.
     *
     * @return array<int, string>
     */
    private static function navy(): array
    {
        return [
            50 => '#f1f5f9',
            100 => '#e2e8f0',
            200 => '#c7d3e2',
            300 => '#9fb1cb',
            400 => '#6d85a8',
            500 => '#4a6388',
            600 => '#374e6e',
            700 => '#2b3d57',
            800 => '#1f2d42',
            900 => '#162133',
            950 => '#0d1421',
        ];
    }
}
