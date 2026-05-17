<?php

declare(strict_types=1);

namespace Banulakwin\FilamentPageBuilder\Resources\PageBuilderContents\Pages;

use Banulakwin\FilamentPageBuilder\Resources\PageBuilderContents\PageBuilderContentResource;
use Filament\Resources\Pages\ListRecords;

final class ListPageBuilderContents extends ListRecords
{
    protected static string $resource = PageBuilderContentResource::class;
}
