<?php

declare(strict_types=1);

/**
 * Evidence module settings (Sprint 6). Evidence is uploaded to a private local disk and served
 * only through temporary signed routes — never a public URL. Keep the allowed types tight: only
 * document/image formats an auditor would attach as proof.
 */
return [
    // Storage backend: 'local' = private disk (config/filesystems.php); 'remote' = File Service
    // proxy (config/filestore.php). Default 'local' keeps dev/test/rollback on the disk.
    'driver' => env('EVIDENCE_DRIVER', 'local'),

    // The private (non-public) disk evidence is stored on — see config/filesystems.php.
    'disk' => 'evidence',

    // Maximum upload size, in kilobytes (10 MB).
    'max_size_kb' => 10 * 1024,

    // Allowed file extensions (Laravel `mimes` rule). Mirrored client-side as the upload accept.
    'allowed_extensions' => [
        'pdf',
        'png', 'jpg', 'jpeg', 'gif', 'webp',
        'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt',
    ],

    // How long a generated signed download URL stays valid, in minutes.
    'signed_url_ttl' => 15,
];
