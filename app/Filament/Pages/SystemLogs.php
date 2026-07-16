<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Read-only view of failed queued jobs — the operational error log. The
 * tamper-evident business audit trail lives separately at /admin/audit-log.
 */
class SystemLogs extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-exclamation-triangle';

    protected static ?string $navigationGroup = 'System';

    protected static ?string $title = 'System logs';

    protected static ?int $navigationSort = 92;

    protected static string $view = 'filament.pages.system-logs';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('setting.view') ?? false;
    }

    /**
     * @return Collection<int, object>
     */
    public function failedJobs(): Collection
    {
        return DB::table('failed_jobs')->orderByDesc('failed_at')->limit(100)->get();
    }
}
