<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Resources\Leads\LeadResource;
use App\Filament\Widgets\Concerns\UsesDashboardPeriod;
use App\Models\Lead;
use App\Services\Dashboard\LeadKpis;
use App\Support\Permissions as P;
use App\Support\PiiMasker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/** BACKEND-PLAN 11: the last 10 leads the user may see (spam and merged excluded, phone masked per 5.2). */
class RecentLeadsTable extends TableWidget
{
    use UsesDashboardPeriod;

    protected static ?int $sort = 31;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return self::userCan(P::key('viewAny', 'Lead'));
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Recent leads')
            ->query(fn (): Builder => (new LeadKpis(self::currentUser()))->base()->with('assignee')->latest('created_at')->latest('id')->limit(10))
            ->paginated(false)
            ->emptyStateHeading('No leads yet')
            ->recordUrl(fn (Lead $record): string => LeadResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('reference'),
                TextColumn::make('created_at')->label('Created')->since(),
                TextColumn::make('name')->limit(30),
                TextColumn::make('phone')->formatStateUsing(fn (?string $state): ?string => PiiMasker::phoneFor($state)),
                TextColumn::make('project_type')->label('Project')->limit(25),
                TextColumn::make('source')->badge(),
                TextColumn::make('status')->badge(),
                TextColumn::make('assignee.name')->label('Assigned to')->placeholder('Unassigned'),
            ]);
    }
}
