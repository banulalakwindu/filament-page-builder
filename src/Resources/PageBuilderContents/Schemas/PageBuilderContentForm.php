<?php

declare(strict_types=1);

namespace Banulakwin\FilamentPageBuilder\Resources\PageBuilderContents\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

final class PageBuilderContentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('CMS Field')
                ->icon(Heroicon::DocumentText)
                ->schema([
                    TextInput::make('page')
                        ->required()
                        ->disabled(),
                    TextInput::make('section')
                        ->required()
                        ->disabled(),
                    TextInput::make('key')
                        ->required()
                        ->disabled(),
                    Textarea::make('value')
                        ->rows(8)
                        ->columnSpanFull(),
                ])
                ->columns(2)
                ->columnSpanFull(),
        ]);
    }
}
