<?php

declare(strict_types=1);

namespace App\Modules\Evidence\Storage;

use App\Modules\Evidence\Exceptions\EvidenceNotFound;
use Illuminate\Http\UploadedFile;

/**
 * The "remote" backend: evidence bytes live on the File Service, reached only server-to-server
 * (the browser never sees it — QMS proxies uploads and re-streams downloads). The tenant scope
 * for reads/deletes comes from the active tenant context; uploads receive it explicitly.
 */
final class RemoteEvidenceStorage implements EvidenceStorage
{
    public function __construct(private readonly FileServiceClient $client) {}

    public function put(UploadedFile $file, string $tenantKey): StoredObject
    {
        return $this->client->upload($file, $tenantKey);
    }

    /**
     * @return resource
     */
    public function stream(string $key)
    {
        return $this->client->download($key, $this->tenantKey());
    }

    public function exists(string $key): bool
    {
        try {
            $stream = $this->client->download($key, $this->tenantKey());
        } catch (EvidenceNotFound) {
            return false;
        }

        if (is_resource($stream)) {
            fclose($stream);
        }

        return true;
    }

    public function delete(string $key): void
    {
        $this->client->delete($key, $this->tenantKey());
    }

    private function tenantKey(): string
    {
        return (string) (tenant()?->getTenantKey() ?? 'shared');
    }
}
