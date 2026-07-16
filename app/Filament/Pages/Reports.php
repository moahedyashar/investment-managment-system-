<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Domain\Reports\ReportDataset;
use App\Domain\Reports\RequestReportExport;
use App\Domain\Reports\RunReport;
use App\Enums\ReportFormat;
use App\Enums\ReportType;
use App\Models\Account;
use App\Models\Client;
use App\Models\ReportExport;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;

/**
 * Reports center: pick a report + filters, preview it, then queue a
 * PDF/CSV/XLSX export that downloads when ready.
 */
class Reports extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-document-chart-bar';

    protected static ?string $navigationGroup = 'Reports';

    protected static ?int $navigationSort = 10;

    protected static string $view = 'filament.pages.reports';

    public ?array $data = [];

    public ?ReportDataset $preview = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('report.view') ?? false;
    }

    public function mount(): void
    {
        $this->form->fill(['format' => ReportFormat::Pdf->value]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('type')
                    ->label('Report')
                    ->options($this->availableTypeOptions())
                    ->required()
                    ->live(),
                Select::make('format')->options(ReportFormat::class)->required(),
                DatePicker::make('from'),
                DatePicker::make('until'),
                Select::make('client_id')->label('Client')
                    ->options(fn (): array => Client::query()->pluck('full_name', 'id')->all())
                    ->searchable(),
                Select::make('account_id')->label('Account')
                    ->options(fn (): array => Account::query()->pluck('reference', 'id')->all())
                    ->searchable(),
            ])
            ->columns(3)
            ->statePath('data');
    }

    public function preview(): void
    {
        $type = $this->guardedType();
        $this->preview = RunReport::run($type, $this->filters(), auth()->id());
    }

    public function export(): void
    {
        $type = $this->guardedType();
        $format = ReportFormat::from($this->data['format']);

        RequestReportExport::run($type, $format, $this->filters(), (int) auth()->id());

        Notification::make()
            ->title('Export queued')
            ->body('It will appear under "Recent exports" when ready.')
            ->success()
            ->send();
    }

    /**
     * @return Collection<int, ReportExport>
     */
    public function recentExports(): Collection
    {
        return ReportExport::query()
            ->where('user_id', auth()->id())
            ->latest('id')
            ->limit(10)
            ->get();
    }

    private function guardedType(): ReportType
    {
        $state = $this->form->getState();
        $type = ReportType::from($state['type']);

        abort_unless(auth()->user()?->can($type->permission()) ?? false, 403);

        return $type;
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(): array
    {
        return array_filter(
            $this->data,
            fn ($value, $key): bool => $value !== null && $value !== '' && ! in_array($key, ['type', 'format'], true),
            ARRAY_FILTER_USE_BOTH,
        );
    }

    /**
     * @return array<string, string>
     */
    private function availableTypeOptions(): array
    {
        $options = [];
        foreach (ReportType::cases() as $type) {
            if (auth()->user()?->can($type->permission())) {
                $options[$type->value] = $type->getLabel();
            }
        }

        return $options;
    }
}
