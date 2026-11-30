<?php

declare(strict_types=1);

namespace Hello\Addon;

use Filament\Contracts\Plugin;
use Filament\Panel;

/** The Pelican plugin itself. It needs nothing from Simplify. */
final class HelloPlugin implements Plugin
{
    public const ID = 'hello-addon';

    public function getId(): string
    {
        return self::ID;
    }

    public function register(Panel $panel): void {}

    public function boot(Panel $panel): void {}
}
