<?php

declare(strict_types=1);

namespace App\Shared\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use ReflectionClass;

/**
 * Base provider for a domain module in the modular monolith (Arch §5.2).
 *
 * Each module is a bounded context that owns its own routes.php. This base
 * wires those routes when the file exists, so a module becomes routable
 * without editing central config — keeping module boundaries explicit.
 */
abstract class ModuleServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $routes = $this->modulePath('routes.php');

        // Modules register their HTTP surface lazily; absent until a sprint needs it.
        if (is_file($routes)) {
            Route::middleware('web')->group($routes);
        }
    }

    protected function modulePath(string $relative = ''): string
    {
        $providerFile = (new ReflectionClass($this))->getFileName();

        // .../Modules/<Name>/Providers/<Name>ServiceProvider.php → module root is two levels up.
        $moduleRoot = dirname((string) $providerFile, 2);

        return $relative === '' ? $moduleRoot : $moduleRoot.DIRECTORY_SEPARATOR.$relative;
    }
}
