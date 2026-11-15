<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ServiceArea;
use Database\Seeders\Concerns\SeedsPublishedContent;
use Illuminate\Database\Seeder;

/** 16.3 step 8: Gujranwala (base) only. No other cities are added (Q8). */
class ServiceAreaSeeder extends Seeder
{
    use SeedsPublishedContent;

    public function run(): void
    {
        $this->seedPublished(ServiceArea::class, ['city' => 'Gujranwala'], [
            'region' => 'Punjab',
            'area_status' => 'base',
            'note' => ['en' => 'Base'],
            'sort' => 1,
        ]);
    }
}
