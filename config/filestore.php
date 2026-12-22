<?php

declare(strict_types=1);

/**
 * File Service client settings (evidence "remote" driver). QMS proxies evidence bytes to a
 * separate, IP-allowlisted Laravel storage service; every request is Bearer-authenticated and
 * HMAC-signed (see App\Modules\Evidence\Storage\FileServiceSigner). These values are only used
 * when config('evidence.driver') === 'remote' — the default 'local' driver ignores them.
 *
 * All secrets come from the environment; never read env() outside this file (prod runs
 * config:cache). Keep FILESTORE_TLS_VERIFY=true in every real environment.
 */
return [
    // Base URL of the file service, e.g. https://files.example.com (a dedicated subdomain + SSL).
    'base_url' => env('FILESTORE_BASE_URL'),

    // Shared Bearer API key (identity) and HMAC signing secret (integrity + anti-replay).
    'api_key' => env('FILESTORE_API_KEY'),
    'hmac_secret' => env('FILESTORE_HMAC_SECRET'),

    // Connection + request timeouts (seconds). Uploads get a longer budget than reads.
    'connect_timeout' => (int) env('FILESTORE_CONNECT_TIMEOUT', 5),
    'timeout' => (int) env('FILESTORE_TIMEOUT', 15),
    'upload_timeout' => (int) env('FILESTORE_UPLOAD_TIMEOUT', 60),

    // Verify the service's TLS certificate. NEVER false in production — only for a dev self-signed host.
    'tls_verify' => (bool) env('FILESTORE_TLS_VERIFY', true),

    // Bounded retries for idempotent reads (GET/DELETE) only; uploads (POST) are never retried.
    'retry' => (int) env('FILESTORE_RETRY', 2),
];
