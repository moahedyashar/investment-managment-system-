<?php

declare(strict_types=1);

namespace App\Support\Settings;

use App\Models\Setting;
use Illuminate\Support\Collection;

/**
 * Typed, request-cached settings store. Reads fall back to config defaults when
 * a value hasn't been persisted, so the system works before anything is saved.
 * Registered as a singleton.
 */
final class Settings
{
    /** @var Collection<string, mixed>|null */
    private ?Collection $cache = null;

    /**
     * @return Collection<string, mixed>
     */
    public function all(): Collection
    {
        return $this->cache ??= Setting::query()->pluck('value', 'key');
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->all()->get($key);

        return $value ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        $this->cache = null;
    }

    public function flush(): void
    {
        $this->cache = null;
    }

    // --- Typed accessors -----------------------------------------------------

    public function companyName(): string
    {
        return (string) $this->get('company_name', config('app.name'));
    }

    public function companyLogoPath(): ?string
    {
        $path = $this->get('company_logo_path');

        return $path !== null ? (string) $path : null;
    }

    public function baseCurrency(): string
    {
        return (string) $this->get('base_currency', config('ims.base_currency'));
    }

    public function largeTransactionThresholdMinor(): int
    {
        return (int) $this->get('large_transaction_threshold_minor', config('ims.large_transaction_threshold_minor'));
    }

    public function lowBalanceThresholdMinor(): int
    {
        return (int) $this->get('low_balance_threshold_minor', config('ims.low_balance_threshold_minor'));
    }

    public function defaultFeeBps(): int
    {
        return (int) $this->get('default_fee_bps', 0);
    }

    public function defaultTaxBps(): int
    {
        return (int) $this->get('default_tax_bps', 0);
    }

    public function requireTransactionApproval(): bool
    {
        return (bool) $this->get('require_transaction_approval', true);
    }
}
