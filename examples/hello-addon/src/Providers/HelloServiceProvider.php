<?php

declare(strict_types=1);

namespace Hello\Addon\Providers;

use Hello\Addon\HelloAddon;
use Hello\Addon\Livewire\HelloSettings;
use Hello\Addon\Problems\HelloProblems;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

final class HelloServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Tagging stores only the class name: without Simplify, HelloAddon is never loaded.
        $this->app->tag([HelloAddon::class], 'simplify.addons');
        // Explain's button after our errors: Explain asks this class for the log. Without Explain nothing asks.
        $this->app->tag([HelloProblems::class], 'simplify.problems');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'hello-addon');
        Livewire::component('hello-addon-settings', HelloSettings::class);
    }
}
