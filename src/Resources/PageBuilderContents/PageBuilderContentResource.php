<?php

declare(strict_types=1);

namespace Banulakwin\FilamentPageBuilder\Resources\PageBuilderContents;

use BackedEnum;
use Banulakwin\FilamentPageBuilder\Resources\PageBuilderContents\Pages\EditPageBuilderContent;
use Banulakwin\FilamentPageBuilder\Resources\PageBuilderContents\Pages\ListPageBuilderContents;
use Banulakwin\FilamentPageBuilder\Resources\PageBuilderContents\Pages\ViewPageBuilderContent;
use Banulakwin\FilamentPageBuilder\Resources\PageBuilderContents\Schemas\PageBuilderContentForm;
use Banulakwin\FilamentPageBuilder\Resources\PageBuilderContents\Schemas\PageBuilderContentInfolist;
use Banulakwin\FilamentPageBuilder\Resources\PageBuilderContents\Tables\PageBuilderContentsTable;
use Banulakwin\PageBuilder\Models\PageContent;
use Banulakwin\PageBuilder\Support\PageRegistry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;
use UnitEnum;

final class PageBuilderContentResource extends Resource
{
    protected static ?string $model = PageContent::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::DocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Content Management';

    protected static ?string $navigationLabel = 'CMS Content';

    protected static ?string $recordTitleAttribute = 'key';

    /**
     * @return array<string, array<string, list<string>>>
     */
    private static function allowedDefinitionMap(): array
    {
        $map = [];

        foreach (PageRegistry::all() as $page => $pageConfig) {
            $sections = (array) ($pageConfig['sections'] ?? []);

            foreach ($sections as $section => $sectionConfig) {
                $fields = (array) ($sectionConfig['fields'] ?? []);
                $keys = array_values(array_map('strval', array_keys($fields)));

                if ($keys === []) {
                    continue;
                }

                $map[(string) $page][(string) $section] = $keys;
            }
        }

        return $map;
    }

    public static function formatPageLabel(string $page): string
    {
        return ucwords(str_replace(['-', '_'], ' ', $page));
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function fieldConfigForRecord(?PageContent $record): ?array
    {
        if ($record === null) {
            return null;
        }

        $pageConfig = PageRegistry::all()[$record->page] ?? null;
        if (! is_array($pageConfig)) {
            return null;
        }

        $sectionConfig = (array) (($pageConfig['sections'] ?? [])[$record->section] ?? []);

        $fieldConfig = $sectionConfig['fields'][$record->key] ?? null;

        return is_array($fieldConfig) ? $fieldConfig : null;
    }

    public static function fieldTypeForRecord(?PageContent $record): string
    {
        $fieldConfig = self::fieldConfigForRecord($record);

        return is_array($fieldConfig) ? (string) ($fieldConfig['type'] ?? 'text') : 'text';
    }

    /**
     * Keep table data in sync with current CMS definitions.
     * Expired/stale DB rows that are not defined anymore are hidden.
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $definitions = self::allowedDefinitionMap();

        if ($definitions === []) {
            return $query->whereRaw('1 = 0');
        }

        $query->where(function (Builder $rootQuery) use ($definitions): void {
            foreach ($definitions as $page => $sections) {
                $rootQuery->orWhere(function (Builder $pageQuery) use ($page, $sections): void {
                    $pageQuery->where('page', $page)
                        ->where(function (Builder $sectionQuery) use ($sections): void {
                            foreach ($sections as $section => $keys) {
                                $sectionQuery->orWhere(function (Builder $keyQuery) use ($section, $keys): void {
                                    $keyQuery->where('section', $section)
                                        ->whereIn('key', $keys);
                                });
                            }
                        });
                });
            }
        });

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return PageBuilderContentForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PageBuilderContentInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PageBuilderContentsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPageBuilderContents::route('/'),
            'view' => ViewPageBuilderContent::route('/{record}'),
            'edit' => EditPageBuilderContent::route('/{record}/edit'),
        ];
    }

    public static function getGlobalSearchResultTitle(Model $model): string|Htmlable
    {
        /** @var PageContent $model */
        return self::formatPageLabel($model->key);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['page', 'section', 'key', 'value'];
    }

    public static function getGlobalSearchResultDetails(Model $model): array
    {
        /** @var PageContent $model */
        $details = [
            'Page' => self::formatPageLabel($model->page),
            'Section' => self::formatPageLabel($model->section),
            'Field Type' => self::fieldTypeForRecord($model),
        ];

        if (filled($model->value)) {
            $details['Value'] = Str::limit(strip_tags((string) $model->value), 80);
        }

        return $details;
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function defaultPageKey(): ?string
    {
        return array_key_first(self::pageOptions());
    }

    /**
     * @return array<string, string>
     */
    public static function pageOptions(): array
    {
        return collect(array_keys(PageRegistry::all()))
            ->mapWithKeys(fn (string $page): array => [$page => self::formatPageLabel($page)])
            ->all();
    }
}
