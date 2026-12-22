#!/usr/bin/env bash
# QMS quality gate (POSIX) — every check must be green before a sprint is "done".
# Requires: PostgreSQL reachable, Redis (Docker) running. Arch §20.1, Plan §3.1.
set -euo pipefail

echo '== Pint (PSR-12) =='
php vendor/bin/pint --test

echo '== ESLint =='
npm run lint

echo '== TypeScript (strict) =='
npm run types

echo '== Vitest =='
npm run test

echo '== Pest =='
php artisan test

echo '== Vite build =='
npm run build

echo 'All gates green.'
