<?php

declare(strict_types=1);

namespace Banulakwin\FilamentPageBuilder\Resources\PageBuilderContents\Pages;

use Banulakwin\FilamentPageBuilder\Resources\PageBuilderContents\PageBuilderContentResource;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

final class ViewPageBuilderContent extends ViewRecord
{
    protected static string $resource = PageBuilderContentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                ActionGroup::make([
                    EditAction::make(),
                ])->dropdown(false),
            ])->label('Actions')
                ->button(),
        ];
    }
}
