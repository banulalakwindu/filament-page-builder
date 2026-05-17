<?php

declare(strict_types=1);

namespace Banulakwin\FilamentPageBuilder\Resources\PageBuilderContents\Tables;

use Banulakwin\FilamentPageBuilder\Resources\PageBuilderContents\PageBuilderContentResource;
use Banulakwin\PageBuilder\Models\PageContent;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;

final class PageBuilderContentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('key')
                    ->searchable(),
                TextColumn::make('value')
                    ->formatStateUsing(function (?string $state, PageContent $record): string {
                        $type = PageBuilderContentResource::fieldTypeForRecord($record);

                        if ($type === 'repeater') {
                            $decoded = json_decode((string) $state, true);
                            $count = is_array($decoded) ? count($decoded) : 0;

                            return "Repeater ({$count} items)";
                        }

                        if ($type === 'group') {
                            $decoded = json_decode((string) $state, true);
                            $count = is_array($decoded) ? count($decoded) : 0;

                            return "Group ({$count} fields)";
                        }

                        return (string) $state;
                    })
                    ->limit(80)
                    ->tooltip(function (PageContent $record): string {
                        $type = PageBuilderContentResource::fieldTypeForRecord($record);

                        if (in_array($type, ['repeater', 'group'], true)) {
                            return 'Open edit to manage nested fields in structured form.';
                        }

                        return (string) $record->value;
                    }),
                TextColumn::make('updated_at')
                    ->dateTime('M d, Y H:i'),
            ])
            ->groups([
                Group::make('section')
                    ->label('Section')
                    ->getTitleFromRecordUsing(fn (PageContent $record): string => PageBuilderContentResource::formatPageLabel($record->section))
                    ->collapsible(),
            ])
            ->defaultGroup('section')
            ->collapsedGroupsByDefault()
            ->groupingSettingsHidden()
            ->groupingDirectionSettingHidden()
            ->filters([
                SelectFilter::make('page')
                    ->label('Page')
                    ->default(PageBuilderContentResource::defaultPageKey())
                    ->options(PageBuilderContentResource::pageOptions())
                    ->searchable(),
            ])
            ->filtersLayout(FiltersLayout::Dropdown)
            ->deferFilters(false)
            ->filtersTriggerAction(fn (Action $action): Action => $action
                ->label('Page')
                ->icon(null)
                ->button())
            ->hiddenFilterIndicators()
            ->recordActions([
                ActionGroup::make([
                    ActionGroup::make([
                        ViewAction::make(),
                        EditAction::make(),
                    ])->dropdown(false),
                ]),
            ])
            ->defaultSort('section')
            ->paginated([100])
            ->searchOnBlur()
            ->striped();
    }
}
