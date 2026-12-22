<?php

declare(strict_types=1);

use App\Modules\Tenancy\Actions\RecordPlatformAudit;
use App\Modules\Tenancy\Enums\PlatformAuditAction;
use App\Modules\Tenancy\Models\PlatformAuditLog;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/*
| platform_audit_logs is append-only (R-3) — enforced at the database (trigger) so the
| guarantee holds even for a superuser connection, and at the model layer.
*/

it('blocks UPDATE and DELETE at the database level', function () {
    $admin = $this->superAdmin();

    $log = app(RecordPlatformAudit::class)->execute(
        PlatformAuditAction::VisitedDashboard,
        $admin->id,
        null,
        ['note' => 'x'],
        '127.0.0.1',
    );

    expect(fn () => DB::update('UPDATE platform_audit_logs SET action = ? WHERE id = ?', ['tampered', $log->id]))
        ->toThrow(QueryException::class);

    expect(fn () => DB::delete('DELETE FROM platform_audit_logs WHERE id = ?', [$log->id]))
        ->toThrow(QueryException::class);

    // The row is untouched.
    $row = DB::table('platform_audit_logs')->where('id', $log->id)->first();
    expect($row->action)->toBe('visited_dashboard');
});

it('refuses mutation at the model layer', function () {
    $admin = $this->superAdmin();

    $log = app(RecordPlatformAudit::class)->execute(
        PlatformAuditAction::SuspendedTenant,
        $admin->id,
        null,
    );

    expect(fn () => $log->update(['action' => PlatformAuditAction::ActivatedTenant]))
        ->toThrow(RuntimeException::class);

    expect(fn () => PlatformAuditLog::query()->findOrFail($log->id)->delete())
        ->toThrow(RuntimeException::class);
});
