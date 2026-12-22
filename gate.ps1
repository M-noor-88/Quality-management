# QMS quality gate (Windows) — every check must be green before a sprint is "done".
# Requires: PostgreSQL reachable, Redis (Docker) running. Arch §20.1, Plan §3.1.
$ErrorActionPreference = 'Stop'

Write-Host '== Pint (PSR-12) ==' -ForegroundColor Cyan
php vendor/bin/pint --test
if ($LASTEXITCODE -ne 0) { exit 1 }

Write-Host '== ESLint ==' -ForegroundColor Cyan
npm run lint
if ($LASTEXITCODE -ne 0) { exit 1 }

Write-Host '== TypeScript (strict) ==' -ForegroundColor Cyan
npm run types
if ($LASTEXITCODE -ne 0) { exit 1 }

Write-Host '== Vitest ==' -ForegroundColor Cyan
npm run test
if ($LASTEXITCODE -ne 0) { exit 1 }

Write-Host '== Pest ==' -ForegroundColor Cyan
php artisan test
if ($LASTEXITCODE -ne 0) { exit 1 }

Write-Host '== Vite build ==' -ForegroundColor Cyan
npm run build
if ($LASTEXITCODE -ne 0) { exit 1 }

Write-Host 'All gates green.' -ForegroundColor Green
