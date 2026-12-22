<?php

declare(strict_types=1);

use App\Modules\Tenancy\Http\Controllers\LeadController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
| Central UI routes — served only on the central domains. Registered once per central
| domain by RouteServiceProvider, so names are omitted to avoid duplicate-name
| collisions; these pages are reached by path. The Platform Console (root, login,
| dashboard, organizations) lives in routes/platform.php.
*/

// Visual proof of the design system (Sprint 0).
Route::get('/_styleguide', fn () => Inertia::render('Styleguide'));

// Public "Contact us" submission from the marketing landing page (guests). Rate-limited to deter
// spam; a honeypot in the request rejects bots. The super admin reads these in the Console inbox.
Route::post('/leads', [LeadController::class, 'store'])->middleware('throttle:6,1');
