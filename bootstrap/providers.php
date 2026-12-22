<?php

use App\Modules\Access\Providers\AccessServiceProvider;
use App\Modules\Analytics\Providers\AnalyticsServiceProvider;
use App\Modules\Audit\Providers\AuditServiceProvider;
use App\Modules\Evidence\Providers\EvidenceServiceProvider;
use App\Modules\Findings\Providers\FindingsServiceProvider;
use App\Modules\Forms\Providers\FormsServiceProvider;
use App\Modules\Formula\Providers\FormulaServiceProvider;
use App\Modules\Notifications\Providers\NotificationsServiceProvider;
use App\Modules\SetupWizard\Providers\SetupWizardServiceProvider;
use App\Modules\Structure\Providers\StructureServiceProvider;
use App\Modules\Tenancy\Providers\TenancyServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\RouteServiceProvider;
use App\Providers\TenancyEventsServiceProvider;

return [
    AppServiceProvider::class,

    // Tenancy lifecycle events + central/tenant routing split (Sprint 1).
    TenancyEventsServiceProvider::class,
    RouteServiceProvider::class,

    // Domain modules (modular monolith — Arch §5.2).
    TenancyServiceProvider::class,
    AccessServiceProvider::class,
    StructureServiceProvider::class,
    FormsServiceProvider::class,
    FormulaServiceProvider::class,
    AnalyticsServiceProvider::class,
    FindingsServiceProvider::class,
    EvidenceServiceProvider::class,
    AuditServiceProvider::class,
    NotificationsServiceProvider::class,
    SetupWizardServiceProvider::class,
];
