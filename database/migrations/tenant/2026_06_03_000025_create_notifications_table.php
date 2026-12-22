<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * `notifications` (ERD §5.H) — Laravel's database-notifications table, created inside each tenant
 * schema so in-app alerts are physically isolated. `uuid` PK + polymorphic notifiable (the tenant
 * `users`), `jsonb` payload, and a partial index on the unread set (read_at IS NULL) for the bell's
 * unread badge. In-app only in Phase 1 — no mail/broadcast channel (R-9).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE notifications (
                id              uuid         PRIMARY KEY,
                type            varchar(255) NOT NULL,
                notifiable_type varchar(255) NOT NULL,
                notifiable_id   bigint       NOT NULL,
                data            jsonb        NOT NULL,
                read_at         timestamptz  NULL,
                created_at      timestamptz  NULL,
                updated_at      timestamptz  NULL
            )
        SQL);

        DB::statement('CREATE INDEX notifications_notifiable_index ON notifications (notifiable_type, notifiable_id)');
        DB::statement('CREATE INDEX idx_notifications_unread ON notifications (notifiable_id) WHERE read_at IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS notifications');
    }
};
