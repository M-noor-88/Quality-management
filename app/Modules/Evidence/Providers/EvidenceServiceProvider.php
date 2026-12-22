<?php

declare(strict_types=1);

namespace App\Modules\Evidence\Providers;

use App\Modules\Evidence\Storage\EvidenceStorage;
use App\Modules\Evidence\Storage\LocalEvidenceStorage;
use App\Modules\Evidence\Storage\RemoteEvidenceStorage;
use App\Shared\Providers\ModuleServiceProvider;

/**
 * Evidence module (tenant context): file upload/retrieval, temporary signed routes,
 * archival-not-delete (R13). Binds the storage backend by config('evidence.driver') — `local`
 * (private disk) or `remote` (File Service proxy). Wired in Sprint 6+.
 */
class EvidenceServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        // Config is read inside the closure so the binding is config:cache-safe and switchable.
        $this->app->singleton(EvidenceStorage::class, fn ($app) => match ((string) config('evidence.driver', 'local')) {
            'remote' => $app->make(RemoteEvidenceStorage::class),
            default => $app->make(LocalEvidenceStorage::class),
        });
    }
}
