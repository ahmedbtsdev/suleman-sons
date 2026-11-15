<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Settings\Resources\EmailTemplates;

use App\Filament\Clusters\Settings\Resources\EmailTemplates\Pages\EditEmailTemplate;
use App\Filament\Clusters\Settings\Resources\EmailTemplates\Pages\ListEmailTemplates;
use App\Filament\Clusters\Settings\SettingsCluster;
use App\Models\EmailTemplate;
use App\Models\User;
use App\Services\Mail\EmailTemplateDefaults;
use App\Services\Mail\TemplateTester;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

/**
 * 9.3 email-template editor (M10): Markdown editor, the variable list with "Insert" buttons, a live preview
 * rendered by TemplateRenderer with sample data (unknown placeholders listed as warnings) and "Send test to
 * me" (header action on the edit page). Keys are fixed by the code, so there is no create or delete.
 */
class EmailTemplateResource extends Resource
{
    protected static ?string $model = EmailTemplate::class;

    protected static ?string $cluster = SettingsCluster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?string $navigationLabel = 'Email templates';

    protected static ?int $navigationSort = 20;

    protected static ?string $recordTitleAttribute = 'name';

    public static function locale(): string
    {
        return (string) config('app.fallback_locale', 'en');
    }

    public static function form(Schema $schema): Schema
    {
        $l = self::locale();

        return $schema->components([
            Section::make()->columns(3)->schema([
                TextInput::make('name')->disabled()->dehydrated(false),
                TextInput::make('key')->disabled()->dehydrated(false)->extraInputAttributes(['class' => 'font-mono']),
                Toggle::make('is_active')->label('Active')->inline(false)
                    ->disabled(fn (): bool => ! (self::user()?->can('toggle', EmailTemplate::class) ?? false))
                    ->helperText('Customer emails are sent only while active. Staff and system emails always go out.'),
                TextInput::make('description')->disabled()->dehydrated(false)->columnSpanFull(),
            ]),
            Grid::make(['default' => 1, 'lg' => 2])->schema([
                Section::make('Copy')->schema([
                    TextInput::make("subject.{$l}")->label('Subject')->required()->maxLength(255)->live(debounce: 600),
                    MarkdownEditor::make("body.{$l}")->label('Body (Markdown)')->required()->live(debounce: 800)
                        ->toolbarButtons([['bold', 'italic', 'link'], ['bulletList', 'orderedList'], ['undo', 'redo']])
                        ->helperText('Placeholders: {{ variable }}. Values are inserted as plain text; Blade and HTML are not executed.'),
                    Section::make('Variables')->compact()->collapsible()->schema(fn (?EmailTemplate $record): array => [
                        Actions::make(self::insertActions($record))->key('variables')->alignStart(),
                    ]),
                ]),
                Section::make('Preview')->description('Rendered with sample data, exactly as the mail is built.')->schema([
                    Html::make(fn (Get $get): HtmlString => self::preview((string) $get("subject.{$l}"), (string) $get("body.{$l}"))),
                ]),
            ])->columnSpanFull(),
        ]);
    }

    /** @return list<Action> */
    private static function insertActions(?EmailTemplate $record): array
    {
        $l = self::locale();
        $variables = $record?->variables ?: EmailTemplateDefaults::variablesList((string) $record?->key);
        $actions = [];

        foreach (array_values($variables) as $i => $variable) {
            $name = (string) ($variable['name'] ?? '');
            if ($name === '') {
                continue;
            }
            $actions[] = Action::make('insert_'.$i)
                ->label('{{ '.$name.' }}')
                ->tooltip((string) ($variable['description'] ?? ''))
                ->link()
                ->size('sm')
                ->action(function (Get $get, Set $set) use ($name, $l): void {
                    $body = rtrim((string) $get("body.{$l}"));
                    $set("body.{$l}", ($body === '' ? '' : $body.' ').'{{ '.$name.' }}');
                });
        }

        return $actions;
    }

    public static function preview(string $subject, string $body): HtmlString
    {
        $rendered = app(TemplateTester::class)->preview($subject, $body);

        return new HtmlString(view('filament.mail.template-preview', [
            'subject' => $rendered->subject,
            'html' => $rendered->html,
            'warnings' => $rendered->warnings,
        ])->render());
    }

    public static function table(Table $table): Table
    {
        $l = self::locale();

        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->searchable()->description(fn (EmailTemplate $r): string => $r->key),
                TextColumn::make('subject')->label('Subject')->limit(70)
                    ->state(fn (EmailTemplate $r): string => (string) $r->getTranslation('subject', $l, true)),
                IconColumn::make('is_active')->label('Active')->boolean(),
                TextColumn::make('updated_at')->since()->sortable(),
                TextColumn::make('editor.name')->label('Edited by')->placeholder('—'),
            ])
            ->recordActions([EditAction::make()]);
    }

    private static function user(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmailTemplates::route('/'),
            'edit' => EditEmailTemplate::route('/{record}/edit'),
        ];
    }
}
