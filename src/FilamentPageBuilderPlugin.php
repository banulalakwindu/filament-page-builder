<?php

declare(strict_types=1);

namespace Banulakwin\FilamentPageBuilder;

use Banulakwin\FilamentPageBuilder\Resources\PageBuilderContents\PageBuilderContentResource;
use Filament\Contracts\Plugin;
use Filament\Panel;

final class FilamentPageBuilderPlugin implements Plugin
{
    public static function make(): self
    {
        return new self;
    }

    public function getId(): string
    {
        return 'banulakwin-filament-page-builder';
    }

    public function register(Panel $panel): void
    {
        $panel->resources([
            PageBuilderContentResource::class,
        ]);
    }

    public function boot(Panel $panel): void {}
}
