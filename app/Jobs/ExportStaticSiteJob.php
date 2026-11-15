<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\User;
use App\Services\StaticExport\StaticSiteExporter;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/** Admin "Export static site" (13.6): runs the export + ZIP on the queue and tells the requester. */
class ExportStaticSiteJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 900;

    public int $uniqueFor = 900;

    public function __construct(public ?int $requestedBy = null) {}

    public function handle(StaticSiteExporter $exporter): void
    {
        $user = $this->requestedBy !== null ? User::query()->find($this->requestedBy) : null;

        try {
            $report = $exporter->export(zip: true);
        } catch (Throwable $e) {
            activity('system')->causedBy($user)->withProperties(['error' => $e->getMessage()])->log('Static site export failed');
            if ($user !== null) {
                Notification::make()->danger()->title('Static export failed')->body($e->getMessage())->sendToDatabase($user);
            }

            throw $e;
        }

        activity('system')->causedBy($user)->withProperties(array_diff_key($report, ['missing_media' => 1]))->log('Static site exported');

        if ($user !== null) {
            Notification::make()->success()->title('Static site exported')
                ->body(count($report['pages']).' page(s), '.$report['files'].' files. The ZIP is ready on the Static export page.')
                ->sendToDatabase($user);
        }
    }
}
