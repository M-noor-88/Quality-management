<?php

declare(strict_types=1);

it('responds 200 and reports every dependency reachable', function () {
    $this->getJson('/health')
        ->assertOk()
        ->assertJsonPath('status', 'ok')
        ->assertJsonStructure([
            'status',
            'checks' => ['database', 'redis', 'storage'],
            'timestamp',
        ])
        ->assertJsonPath('checks.database', true)
        ->assertJsonPath('checks.redis', true)
        ->assertJsonPath('checks.storage', true);
});
