<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Estimator\Resources\RateVersions\Pages;

use App\Enums\RateVersionStatus;
use App\Estimator\RateResolver;
use App\Filament\Clusters\Estimator\Resources\RateVersions\RateVersionResource;
use App\Filament\Clusters\Estimator\Support\RateMatrix;
use App\Filament\Clusters\Estimator\Support\RateVersionExporter;
use App\Models\RateVersion;
use App\Models\User;
use App\Services\Estimator\RateVersionException;
use App\Services\Estimator\RateVersionService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * @property RateVersion $record
 */
class EditRateVersion extends EditRecord
{
    protected static string $resource = RateVersionResource::class;

    public function form(Schema $schema): Schema
    {
        return parent::form($schema)->disabled(! $this->getVersion()->isEditable());
    }

    public function getVersion(): RateVersion
    {
        /** @var RateVersion $record */
        $record = $this->getRecord();

        return $record;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return array_merge($data, RateMatrix::fill($this->getVersion()));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var RateVersion $record */
        if (! $record->isEditable()) {
            Notification::make()->danger()->title('Only drafts can be edited')->body('Clone this version to change its rates.')->send();
            $this->halt();
        }

        $matrix = (array) ($data['matrix'] ?? []);
        $weights = (array) ($data['weights'] ?? []);
        unset($data['matrix'], $data['weights'], $data['status'], $data['effective_to']);

        return DB::transaction(function () use ($record, $data, $matrix, $weights): RateVersion {
            $record->update($data);
            RateMatrix::save($record, $matrix, $weights);

            return $record;
        });
    }

    protected function getFormActions(): array
    {
        return $this->getVersion()->isEditable() ? parent::getFormActions() : [];
    }

    protected function getHeaderActions(): array
    {
        $service = app(RateVersionService::class);

        return [
            Action::make('activate')
                ->label('Activate')
                ->icon(Heroicon::OutlinedBolt)
                ->color('success')
                ->visible(fn (): bool => $this->getVersion()->status === RateVersionStatus::Draft)
                ->authorize(fn (): bool => auth()->user()?->can('activate', $this->getVersion()) ?? false)
                ->requiresConfirmation()
                ->modalDescription(fn (): string => 'From '.$this->getVersion()->effective_from?->toDateString()
                    .' this version prices every new estimate. The previous active version is end-dated the day before.')
                ->schema(fn (): array => $this->getVersion()->effective_from?->lt(RateResolver::today()->toDateString())
                    ? [Checkbox::make('confirm_backdate')->label('I confirm the back-dated effective date')->accepted()]
                    : [])
                ->action(function (array $data) use ($service): void {
                    try {
                        $service->activate($this->getVersion(), $this->user(), (bool) ($data['confirm_backdate'] ?? false));
                    } catch (RateVersionException $e) {
                        Notification::make()->danger()->title('This version cannot be activated')
                            ->body(implode("\n", $e->errors()))->persistent()->send();

                        return;
                    }
                    Notification::make()->success()->title('Version activated')->send();
                    $this->redirect(static::getResource()::getUrl('edit', ['record' => $this->getVersion()]));
                }),
            Action::make('verify')
                ->label('Mark client-verified')
                ->icon(Heroicon::OutlinedCheckBadge)
                ->color('warning')
                ->visible(fn (): bool => ! $this->getVersion()->is_verified && $this->getVersion()->status !== RateVersionStatus::Archived)
                ->authorize(fn (): bool => auth()->user()?->can('verify', $this->getVersion()) ?? false)
                ->modalDescription('Record that the client confirmed these rates. Prices become public only when the version is verified AND "Show prices" is on.')
                ->schema([
                    Textarea::make('note')->label('Verification note')->required()->maxLength(500)
                        ->placeholder('Confirmed by Mr. X on call 2026-11-20'),
                ])
                ->action(function (array $data) use ($service): void {
                    try {
                        $service->verify($this->getVersion(), (string) $data['note'], $this->user());
                    } catch (RateVersionException $e) {
                        Notification::make()->danger()->title('Not verified')->body(implode("\n", $e->errors()))->send();

                        return;
                    }
                    Notification::make()->success()->title('Version marked as client-verified')->send();
                    $this->refreshFormData(['is_placeholder']);
                }),
            ActionGroup::make([
                Action::make('clone')
                    ->label('Clone to new draft')
                    ->authorize(fn (): bool => auth()->user()?->can('create', RateVersion::class) ?? false)
                    ->icon(Heroicon::OutlinedDocumentDuplicate)
                    ->requiresConfirmation()
                    ->action(function () use ($service): void {
                        $copy = $service->clone($this->getVersion(), $this->user());
                        Notification::make()->success()->title('Draft '.$copy->code.' created')->send();
                        $this->redirect(static::getResource()::getUrl('edit', ['record' => $copy]));
                    }),
                Action::make('export')
                    ->label('Export to XLSX')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->action(fn () => RateVersionExporter::download($this->getVersion())),
                Action::make('archive')
                    ->label('Archive')
                    ->authorize(fn (): bool => auth()->user()?->can('activate', $this->getVersion()) ?? false)
                    ->icon(Heroicon::OutlinedArchiveBox)
                    ->color('danger')
                    ->visible(fn (): bool => $this->getVersion()->status !== RateVersionStatus::Archived)
                    ->requiresConfirmation()
                    ->modalDescription('Archived versions are never used for new estimates. Old estimates keep their version.')
                    ->action(function () use ($service): void {
                        $service->archive($this->getVersion(), $this->user());
                        Notification::make()->success()->title('Version archived')->send();
                        $this->redirect(static::getResource()::getUrl('edit', ['record' => $this->getVersion()]));
                    }),
                DeleteAction::make()
                    ->visible(fn (): bool => $this->getVersion()->status === RateVersionStatus::Draft && ! $this->getVersion()->estimates()->exists()),
            ]),
        ];
    }

    private function user(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }
}
