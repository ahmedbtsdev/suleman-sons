<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Estimator\Support;

use App\Events\Estimator\EstimatorConfigChanged;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Model;

/**
 * Small shared helpers for the estimator cluster resources.
 *
 * Translatable columns are edited through the "{column}.en" state path: the form fills from the
 * {locale: value} map and saving writes the map back (spatie/laravel-translatable setTranslations).
 */
final class EstimatorForm
{
    /** Table column showing the English value of a translatable attribute. */
    public static function translated(string $attribute, ?string $label = null): TextColumn
    {
        return TextColumn::make($attribute)
            ->label($label ?? ucfirst(str_replace('_', ' ', $attribute)))
            ->state(fn (Model $record): ?string => method_exists($record, 'getTranslation')
                ? (string) $record->getTranslation($attribute, 'en', true)
                : (string) $record->getAttribute($attribute));
    }

    /** Delete guard: cancels the action with a message when $reason returns a string. */
    public static function guardDelete(Action $action, callable $reason): Action
    {
        return $action->before(function (Action $action, Model $record) use ($reason): void {
            $message = $reason($record);
            if (is_string($message) && $message !== '') {
                Notification::make()->danger()->title('Cannot delete')->body($message)->persistent()->send();
                $action->cancel();
            }
        })->after(fn () => EstimatorConfigChanged::dispatch('config.deleted'));
    }

    public static function changed(string $reason = 'config.saved'): void
    {
        EstimatorConfigChanged::dispatch($reason);
    }
}
