<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Support\Settings\Settings;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

/**
 * Company profile, branding, currency and threshold configuration. Saved values
 * drive real behaviour (e.g. the large-transaction alert threshold).
 */
class ManageSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationGroup = 'System';

    protected static ?string $title = 'Settings';

    protected static ?int $navigationSort = 99;

    protected static string $view = 'filament.pages.manage-settings';

    /**
     * @var array<string, mixed>
     */
    public array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->can('setting.view') ?? false;
    }

    public function mount(): void
    {
        $settings = app(Settings::class);

        $this->form->fill([
            'company_name' => $settings->companyName(),
            'company_logo_path' => $settings->companyLogoPath(),
            'base_currency' => $settings->baseCurrency(),
            'large_transaction_threshold_minor' => $settings->largeTransactionThresholdMinor(),
            'low_balance_threshold_minor' => $settings->lowBalanceThresholdMinor(),
            'default_fee_bps' => $settings->defaultFeeBps(),
            'default_tax_bps' => $settings->defaultTaxBps(),
            'require_transaction_approval' => $settings->requireTransactionApproval(),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->disabled(fn (): bool => ! (auth()->user()?->can('setting.edit') ?? false))
            ->schema([
                Section::make('Company')->columns(2)->schema([
                    TextInput::make('company_name')->required()->maxLength(255),
                    FileUpload::make('company_logo_path')
                        ->label('Logo')
                        ->image()
                        ->disk('public')
                        ->directory('branding'),
                ]),
                Section::make('Currency & approvals')->columns(2)->schema([
                    TextInput::make('base_currency')->required()->maxLength(3),
                    Toggle::make('require_transaction_approval')->label('Require maker-checker approval'),
                ]),
                Section::make('Thresholds & defaults')->columns(2)->schema([
                    TextInput::make('large_transaction_threshold_minor')->numeric()->required()
                        ->label('Large-transaction threshold (minor units)'),
                    TextInput::make('low_balance_threshold_minor')->numeric()->required()
                        ->label('Low-balance threshold (minor units)'),
                    TextInput::make('default_fee_bps')->numeric()->required()->label('Default fee (bps)'),
                    TextInput::make('default_tax_bps')->numeric()->required()->label('Default tax/withholding (bps)'),
                ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->can('setting.edit') ?? false, 403);

        $settings = app(Settings::class);

        foreach ($this->form->getState() as $key => $value) {
            $settings->set($key, $value);
        }

        Notification::make()->title('Settings saved')->success()->send();
    }
}
