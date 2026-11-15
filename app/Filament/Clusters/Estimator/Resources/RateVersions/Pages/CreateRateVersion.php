<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Estimator\Resources\RateVersions\Pages;

use App\Enums\RateVersionStatus;
use App\Filament\Clusters\Estimator\Resources\RateVersions\RateVersionResource;
use App\Filament\Clusters\Estimator\Support\RateMatrix;
use App\Models\RateVersion;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateRateVersion extends CreateRecord
{
    protected static string $resource = RateVersionResource::class;

    protected function afterFill(): void
    {
        $this->data = array_replace_recursive($this->data ?? [], RateMatrix::fill(null));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $matrix = (array) ($data['matrix'] ?? []);
        $weights = (array) ($data['weights'] ?? []);
        unset($data['matrix'], $data['weights']);

        return DB::transaction(function () use ($data, $matrix, $weights): RateVersion {
            $version = new RateVersion($data);
            $version->status = RateVersionStatus::Draft;
            $version->created_by = auth()->id();
            $version->save();
            RateMatrix::save($version, $matrix, $weights);

            return $version;
        });
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
