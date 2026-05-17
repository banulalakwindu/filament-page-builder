<?php

declare(strict_types=1);

namespace Banulakwin\FilamentPageBuilder\Resources\PageBuilderContents\Schemas;

use Banulakwin\FilamentPageBuilder\Resources\PageBuilderContents\PageBuilderContentResource;
use Banulakwin\PageBuilder\Models\PageContent;
use Filament\Infolists\Components\ColorEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class PageBuilderContentInfolist
{
    private static function prettify(string $value): string
    {
        return ucwords(str_replace(['-', '_'], ' ', $value));
    }

    private static function imageDiskForRecord(?PageContent $record): string
    {
        $config = PageBuilderContentResource::fieldConfigForRecord($record);

        if (is_array($config) && isset($config['disk']) && is_string($config['disk']) && $config['disk'] !== '') {
            return $config['disk'];
        }

        return 'public';
    }

    /**
     * @return array<int, TextEntry|ImageEntry|ColorEntry>
     */
    private static function valueEntries(): array
    {
        return [
            TextEntry::make('value')
                ->label('Value')
                ->placeholder('-')
                ->visible(fn (?PageContent $record): bool => ! in_array(
                    PageBuilderContentResource::fieldTypeForRecord($record),
                    ['image', 'color', 'richtext', 'group', 'repeater'],
                    true
                ))
                ->formatStateUsing(fn (?string $state): string => Str::limit(strip_tags((string) ($state ?? '')), 400))
                ->columnSpanFull(),
            ImageEntry::make('value')
                ->label('Image')
                ->disk(fn (?PageContent $record): string => self::imageDiskForRecord($record))
                ->placeholder('-')
                ->visible(fn (?PageContent $record): bool => PageBuilderContentResource::fieldTypeForRecord($record) === 'image')
                ->columnSpanFull(),
            ColorEntry::make('value')
                ->label('Color')
                ->placeholder('-')
                ->visible(fn (?PageContent $record): bool => PageBuilderContentResource::fieldTypeForRecord($record) === 'color')
                ->columnSpanFull(),
            TextEntry::make('value')
                ->label('Content')
                ->html()
                ->prose()
                ->placeholder('-')
                ->visible(fn (?PageContent $record): bool => PageBuilderContentResource::fieldTypeForRecord($record) === 'richtext')
                ->columnSpanFull(),
            TextEntry::make('value')
                ->label('Structured Content')
                ->html()
                ->placeholder('-')
                ->visible(fn (?PageContent $record): bool => in_array(
                    PageBuilderContentResource::fieldTypeForRecord($record),
                    ['group', 'repeater'],
                    true
                ))
                ->formatStateUsing(function (?string $state, ?PageContent $record): string {
                    if ($record === null) {
                        return '-';
                    }

                    $type = PageBuilderContentResource::fieldTypeForRecord($record);
                    $fieldConfig = PageBuilderContentResource::fieldConfigForRecord($record);
                    $configs = is_array($fieldConfig) ? (array) ($fieldConfig['fields'] ?? []) : [];
                    $decoded = json_decode((string) ($state ?? ''), true);

                    if ($type === 'group') {
                        return self::renderGroupHtml($configs, is_array($decoded) ? $decoded : []);
                    }

                    if ($type === 'repeater') {
                        $rows = is_array($decoded) ? $decoded : [];

                        return self::renderRepeaterHtml($configs, $rows);
                    }

                    return '-';
                })
                ->columnSpanFull(),
        ];
    }

    /**
     * @param  array<string, mixed>  $configs
     * @param  array<string, mixed>  $data
     */
    private static function renderGroupHtml(array $configs, array $data): string
    {
        if ($configs === []) {
            return '<span>-</span>';
        }

        $html = '<div style="display:flex;flex-direction:column;gap:10px;">';

        foreach ($configs as $fieldName => $config) {
            if (! is_array($config)) {
                continue;
            }

            $name = (string) $fieldName;
            $label = (string) ($config['label'] ?? self::prettify($name));
            $type = (string) ($config['type'] ?? 'text');
            $value = $data[$name] ?? null;

            $html .= '<div>';
            $html .= '<div style="font-weight:600;margin-bottom:4px;">' . e($label) . '</div>';
            $html .= self::renderValueByTypeHtml($type, $config, $value);
            $html .= '</div>';
        }

        $html .= '</div>';

        return $html;
    }

    /**
     * @param  array<string, mixed>  $itemConfigs
     * @param  array<int, mixed>  $rows
     */
    private static function renderRepeaterHtml(array $itemConfigs, array $rows): string
    {
        if ($rows === []) {
            return '<span>-</span>';
        }

        $html = '<ol style="margin:0;padding-left:20px;display:flex;flex-direction:column;gap:12px;">';

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $html .= '<li style="padding:8px;border:1px solid #e5e7eb;border-radius:8px;">';
            $html .= self::renderGroupHtml($itemConfigs, $row);
            $html .= '</li>';
        }

        $html .= '</ol>';

        return $html;
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private static function renderValueByTypeHtml(string $type, array $config, mixed $value): string
    {
        return match ($type) {
            'richtext' => self::renderRichText($value),
            'url' => self::renderUrl($value),
            'color' => self::renderColor($value),
            'image' => self::renderImage($value, $config),
            'group' => self::renderGroupHtml(
                is_array($config['fields'] ?? null) ? (array) $config['fields'] : [],
                is_array($value) ? $value : []
            ),
            'repeater' => self::renderRepeaterHtml(
                is_array($config['fields'] ?? null) ? (array) $config['fields'] : [],
                is_array($value) ? $value : []
            ),
            default => self::renderText($value),
        };
    }

    private static function renderText(mixed $value): string
    {
        $text = mb_trim((string) ($value ?? ''));

        return $text === '' ? '<span>-</span>' : '<span>' . e($text) . '</span>';
    }

    private static function renderRichText(mixed $value): string
    {
        $html = (string) ($value ?? '');

        return mb_trim($html) === '' ? '<span>-</span>' : $html;
    }

    private static function renderUrl(mixed $value): string
    {
        $url = mb_trim((string) ($value ?? ''));

        return $url === ''
            ? '<span>-</span>'
            : '<a href="' . e($url) . '" target="_blank" rel="noopener noreferrer">' . e($url) . '</a>';
    }

    private static function renderColor(mixed $value): string
    {
        $color = mb_trim((string) ($value ?? ''));

        if ($color === '') {
            return '<span>-</span>';
        }

        return '<div style="display:flex;align-items:center;gap:8px;">'
            . '<span style="width:14px;height:14px;border-radius:9999px;border:1px solid #d1d5db;background:' . e($color) . ';display:inline-block;"></span>'
            . '<code>' . e($color) . '</code>'
            . '</div>';
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private static function renderImage(mixed $value, array $config = []): string
    {
        $path = mb_trim((string) ($value ?? ''));

        if ($path === '') {
            return '<span>-</span>';
        }

        $disk = isset($config['disk']) && is_string($config['disk']) && $config['disk'] !== ''
            ? $config['disk']
            : 'public';
        $url = Storage::disk($disk)->url($path);

        return '<a href="' . e($url) . '" target="_blank" rel="noopener noreferrer">'
            . '<img src="' . e($url) . '" alt="" style="max-width:220px;max-height:140px;border-radius:8px;border:1px solid #e5e7eb;" />'
            . '</a>';
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('CMS Field')
                ->icon(Heroicon::DocumentText)
                ->schema([
                    TextEntry::make('page')
                        ->label('Page')
                        ->formatStateUsing(fn (?string $state): string => self::prettify((string) ($state ?? ''))),
                    TextEntry::make('section')
                        ->label('Section')
                        ->formatStateUsing(fn (?string $state): string => self::prettify((string) ($state ?? ''))),
                    TextEntry::make('key')
                        ->label('Key')
                        ->formatStateUsing(fn (?string $state): string => self::prettify((string) ($state ?? ''))),
                    ...self::valueEntries(),
                ])
                ->columns(2)
                ->columnSpanFull(),
        ]);
    }
}
