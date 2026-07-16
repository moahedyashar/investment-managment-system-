<?php

declare(strict_types=1);

namespace App\Support\Filament;

use Filament\Tables\Actions\BulkAction;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Builds a Filament bulk action that streams the selected records as a CSV.
 * Lightweight, synchronous export for back-office convenience; the formal,
 * queued report exports arrive in Phase 9.
 */
final class CsvExport
{
    /**
     * @param  array<string, callable>  $columns  Header => fn($record): scalar
     */
    public static function bulkAction(string $filename, array $columns): BulkAction
    {
        return BulkAction::make('export')
            ->label('Export to CSV')
            ->icon('heroicon-o-arrow-down-tray')
            ->color('gray')
            ->deselectRecordsAfterCompletion()
            ->action(function (Collection $records) use ($filename, $columns): StreamedResponse {
                $name = Str::slug($filename).'-'.now()->format('Ymd-His').'.csv';

                return response()->streamDownload(function () use ($records, $columns): void {
                    $handle = fopen('php://output', 'wb');
                    fputcsv($handle, array_keys($columns));

                    foreach ($records as $record) {
                        fputcsv($handle, array_map(
                            static fn (callable $resolver) => $resolver($record),
                            array_values($columns),
                        ));
                    }

                    fclose($handle);
                }, $name, ['Content-Type' => 'text/csv']);
            });
    }
}
