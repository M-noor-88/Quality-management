<?php

declare(strict_types=1);

use App\Shared\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

// Universal liveness/readiness probe — reachable on any host (central or tenant)
// for load-balancer checks. Central UI routes live in routes/central.php; tenant
// routes in routes/tenant.php (both wired by RouteServiceProvider).
Route::get('/health', HealthController::class)->name('health');
