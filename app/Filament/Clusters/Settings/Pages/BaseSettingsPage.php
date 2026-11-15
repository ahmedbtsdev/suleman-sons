<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Settings\Pages;

use App\Filament\Clusters\Settings\SettingsCluster;
use App\Services\Content\ContentVersion;
use App\Support\Permissions;
use Filament\Pages\SettingsPage;

/**
 * Shared behaviour of every settings page (9): Shield page permission, activity log of
 * every save (secrets redacted), and a ContentVersion bump when the settings are public.
 */
abstract class BaseSettingsPage extends SettingsPage
{
    protected static ?string $cluster = SettingsCluster::class;

    /** Whether saving changes public output (bumps ContentVersion). */
    protected static bool $isPublic = false;

    /** @var array<string, mixed> */
    protected array $before = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->checkPermissionTo(Permissions::page(class_basename(static::class))) ?? false;
    }

    protected function beforeSave(): void
    {
        $this->before = app(static::getSettings())->toArray();
    }

    protected function afterSave(): void
    {
        $settingsClass = static::getSettings();
        $after = app($settingsClass)->toArray();
        $secrets = method_exists($settingsClass, 'encrypted') ? $settingsClass::encrypted() : [];

        $changes = [];
        foreach ($after as $key => $value) {
            if (($this->before[$key] ?? null) !== $value) {
                $changes[$key] = in_array($key, $secrets, true)
                    ? ['old' => '[redacted]', 'new' => '[redacted]']
                    : ['old' => $this->before[$key] ?? null, 'new' => $value];
            }
        }

        if ($changes !== []) {
            activity('settings')
                ->causedBy(auth()->user())
                ->event('updated')
                ->withProperties(['group' => $settingsClass::group(), 'changes' => $changes])
                ->log('Settings updated: '.$settingsClass::group());
        }

        if (static::$isPublic) {
            ContentVersion::bump();
        }
    }
}
