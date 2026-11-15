<?php

declare(strict_types=1);

namespace App\Filament\Resources\Pages;

use App\Cms\DraftableRegistry;
use App\Enums\ContentStatus;
use App\Filament\Support\SeoTab;
use App\Filament\Support\TranslatableFormData;
use App\Models\Concerns\HasDraftsAndRevisions;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Component;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Support\Facades\URL;

/**
 * Base edit page of every draftable content resource (6.2).
 * The default save button is replaced by Save draft / Publish / Schedule / Discard draft / Preview.
 * A content_editor without publish_content only sees Save draft and Preview.
 * Models without HasDraftsAndRevisions (until the trait is applied) fall back to a plain save.
 */
abstract class EditDraftableRecord extends EditRecord
{
    public static function isDraftable(Model $record): bool
    {
        return in_array(HasDraftsAndRevisions::class, class_uses_recursive($record), true);
    }

    protected function draftable(): bool
    {
        return static::isDraftable($this->getRecord());
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->getRecord();

        $source = $record;

        if ($this->draftable() && $record->hasPendingChanges()) {
            $source = $record->withPendingChanges();
            $data = array_merge($data, $source->attributesToArray());
        }

        $data = TranslatableFormData::forLocale($source, $data);

        if ($this->draftable()) {
            $overlay = $record->withPendingChanges();
            foreach ($record->draftableRelations() as $key => $relation) {
                $data[$key] = $overlay->pendingRelationIds($relation) ?? $record->liveRelationIds($relation);
            }
        }

        return $this->mutateContentBeforeFill($data);
    }

    /** Hook for subclasses (e.g. sections) after the overlay. @param array<string, mixed> $data */
    protected function mutateContentBeforeFill(array $data): array
    {
        return $data;
    }

    public function getSubheading(): string|Htmlable|null
    {
        if (! $this->draftable()) {
            return null;
        }

        $record = $this->getRecord();
        $status = $record->status instanceof ContentStatus ? $record->status->getLabel() : (string) $record->status;
        $parts = ['Status: '.$status];

        if ($record->hasPendingChanges()) {
            $parts[] = 'Unpublished changes';
        }

        if ($record->publish_at !== null) {
            $parts[] = 'Scheduled for '.$record->publish_at->format('j M Y H:i');
        }

        return implode(' · ', $parts);
    }

    protected function getFormActions(): array
    {
        return $this->draftable() ? [] : parent::getFormActions();
    }

    protected function getHeaderActions(): array
    {
        if (! $this->draftable()) {
            return [DeleteAction::make()];
        }

        return [
            Action::make('saveDraft')
                ->label('Save draft')
                ->icon(Heroicon::OutlinedDocumentCheck)
                ->action(fn () => $this->storeDraft(notify: true)),
            Action::make('publish')
                ->label('Publish')
                ->icon(Heroicon::OutlinedRocketLaunch)
                ->color('success')
                ->visible(fn (): bool => self::canPublish())
                ->requiresConfirmation(fn (): bool => $this->hasConflict())
                ->modalDescription(fn (): ?string => $this->hasConflict()
                    ? 'The live record was published again after this draft was saved. Publishing overwrites: '.implode(', ', array_keys($this->getRecord()->pending_changes['attributes'] ?? [])).'.'
                    : null)
                ->action(function (): void {
                    abort_unless(self::canPublish(), 403);
                    $this->storeDraft(notify: false);
                    $this->getRecord()->refresh()->publish(auth()->user());
                    Notification::make()->success()->title('Published')->send();
                    $this->refreshForm();
                }),
            Action::make('schedule')
                ->label('Schedule')
                ->icon(Heroicon::OutlinedClock)
                ->color('info')
                ->visible(fn (): bool => self::canPublish())
                ->schema([DateTimePicker::make('publish_at')->label('Publish at')->required()->minDate(now())->seconds(false)])
                ->action(function (array $data): void {
                    abort_unless(self::canPublish(), 403);
                    $this->storeDraft(notify: false);
                    $this->getRecord()->refresh()->schedule(Carbon::parse($data['publish_at']), auth()->user());
                    Notification::make()->success()->title('Scheduled')->send();
                    $this->refreshForm();
                }),
            Action::make('discardDraft')
                ->label('Discard draft')
                ->icon(Heroicon::OutlinedTrash)
                ->color('gray')
                ->visible(fn (): bool => $this->getRecord()->hasPendingChanges())
                ->requiresConfirmation()
                ->action(function (): void {
                    $this->getRecord()->discardDraft();
                    Notification::make()->success()->title('Draft discarded')->send();
                    $this->refreshForm();
                }),
            Action::make('preview')
                ->label('Preview')
                ->icon(Heroicon::OutlinedEye)
                ->color('gray')
                ->url(fn (): string => static::previewUrl($this->getRecord()), shouldOpenInNewTab: true),
            DeleteAction::make(),
        ];
    }

    public static function canPublish(): bool
    {
        return auth()->user()?->checkPermissionTo('publish_content') ?? false;
    }

    public static function previewUrl(Model $record, bool $all = false): string
    {
        return URL::temporarySignedRoute('preview.show', now()->addMinutes(30), [
            'model' => DraftableRegistry::aliasFor($record) ?? 'page',
            'id' => $record->getKey(),
            'user' => auth()->id(),
            'all' => $all ? 1 : 0,
        ]);
    }

    protected function hasConflict(): bool
    {
        $record = $this->getRecord();

        return $record->hasPendingChanges() && $record->pending_changes_at !== null && $record->updated_at !== null
            && $record->published_at !== null && $record->published_at->gt($record->pending_changes_at);
    }

    protected function storeDraft(bool $notify): void
    {
        $this->authorizeAccess();
        $data = $this->mutateFormDataBeforeSave($this->form->getState());

        $record = $this->getRecord();
        $relations = [];
        foreach ($record->draftableRelations() as $key => $relation) {
            if (array_key_exists($key, $data)) {
                $relations[$relation] = array_map('intval', (array) $data[$key]);
                unset($data[$key]);
            }
        }

        /** @var User $user */
        $user = auth()->user();
        $record->saveDraft($data, $user, $relations);

        // M11: the SEO section (seo_meta, SeoTab) is saved live with every save; it is not drafted.
        $seo = $this->form->getComponent(SeoTab::KEY, withHidden: true);
        if ($seo instanceof Component) {
            $seo->saveRelationships();
        }

        if (! self::canPublish()) {
            $admins = User::permission('publish_content')->where('is_active', true)->get();
            NotificationFacade::send($admins, Notification::make()
                ->title('Draft awaiting publish')
                ->body(class_basename($record).' #'.$record->getKey().' was saved as a draft by '.$user->name.'.')
                ->toDatabase());
        }

        if ($notify) {
            Notification::make()->success()->title('Draft saved')->body($record->isLive() ? 'The live site is unchanged until you publish.' : null)->send();
        }
    }

    protected function refreshForm(): void
    {
        $this->getRecord()->refresh();
        $this->fillForm();
    }
}
