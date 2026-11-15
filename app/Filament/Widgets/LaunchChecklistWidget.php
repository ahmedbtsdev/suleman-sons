<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\UsesDashboardPeriod;
use App\Services\Dashboard\LaunchChecklist;
use App\Settings\SystemSettings;
use Filament\Notifications\Notification;
use Filament\Widgets\Widget;
use Throwable;

/**
 * BACKEND-PLAN 11 / 13.4: red/green launch items at the top of the dashboard until an admin dismisses
 * it (SystemSettings.launch_checklist_dismissed). Red = blocking, amber = client-dependent or optional.
 */
class LaunchChecklistWidget extends Widget
{
    use UsesDashboardPeriod;

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.launch-checklist';

    public static function canView(): bool
    {
        $user = self::currentUser();

        return $user !== null && $user->hasAnyRole(['super_admin', 'admin']) && ! self::dismissed();
    }

    public static function dismissed(): bool
    {
        try {
            return app(SystemSettings::class)->launch_checklist_dismissed;
        } catch (Throwable) {
            return false;
        }
    }

    public function dismiss(): void
    {
        abort_unless(self::canView(), 403);

        $settings = app(SystemSettings::class);
        $settings->launch_checklist_dismissed = true;
        $settings->save();

        activity('settings')->causedBy(self::currentUser())->withProperties(['changed' => ['launch_checklist_dismissed']])->log('Launch checklist dismissed');
        Notification::make()->success()->title('Launch checklist dismissed')->send();
        $this->redirect(request()->header('Referer') ?: filament()->getUrl());
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $items = $this->cached('items', fn (): array => (new LaunchChecklist)->items());
        $blockers = array_filter($items, fn (array $i): bool => $i['blocking'] && ! $i['ok']);

        return ['items' => $items, 'blockers' => count($blockers)];
    }
}
