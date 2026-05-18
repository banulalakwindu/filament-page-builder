<?php

declare(strict_types=1);

namespace Banulakwin\FilamentPageBuilder\Tests\Unit;

use Banulakwin\FilamentPageBuilder\FilamentPageBuilderPlugin;
use Banulakwin\FilamentPageBuilder\FilamentPageBuilderServiceProvider;
use Banulakwin\FilamentPageBuilder\Resources\PageBuilderContents\PageBuilderContentResource;
use Banulakwin\FilamentPageBuilder\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class ServiceProviderTest extends TestCase
{
    #[Test]
    public function it_registers_service_provider(): void
    {
        $this->assertTrue(class_exists(FilamentPageBuilderServiceProvider::class));
    }

    #[Test]
    public function it_has_plugin_class(): void
    {
        $this->assertTrue(class_exists(FilamentPageBuilderPlugin::class));
    }

    #[Test]
    public function it_has_resource_class(): void
    {
        $this->assertTrue(class_exists(PageBuilderContentResource::class));
    }

    #[Test]
    public function plugin_can_be_created(): void
    {
        $plugin = FilamentPageBuilderPlugin::make();

        $this->assertInstanceOf(FilamentPageBuilderPlugin::class, $plugin);
        $this->assertEquals('banulakwin-filament-page-builder', $plugin->getId());
    }
}
