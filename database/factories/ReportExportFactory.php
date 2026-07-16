<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ExportStatus;
use App\Enums\ReportFormat;
use App\Enums\ReportType;
use App\Models\ReportExport;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReportExport>
 */
class ReportExportFactory extends Factory
{
    protected $model = ReportExport::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => ReportType::ClientStatement->value,
            'format' => ReportFormat::Csv->value,
            'filters' => [],
            'status' => ExportStatus::Pending->value,
        ];
    }
}
