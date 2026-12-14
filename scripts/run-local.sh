#!/usr/bin/env bash
# Run NEX SPORTS API locally: PHP backend on :8080, frontend on :5173.
# Requires: PHP 8.3+ (pdo_pgsql, curl, mbstring), Composer, Node 20+.
# Optional: a PostgreSQL/Supabase database via server/.env DB_* vars.
# Without a database the public API still works in provider-only mode.
set -e
cd "$(dirname "$0")/.."

if [ ! -f server/vendor/autoload.php ]; then
  (cd server && composer install)
fi
if [ ! -d frontend/node_modules ]; then
  (cd frontend && npm install)
fi

echo "Starting PHP backend on http://localhost:8080 ..."
(cd server && php -S localhost:8080 -t public public/index.php) &
BACKEND_PID=$!
trap 'kill $BACKEND_PID 2>/dev/null || true' EXIT

sleep 2
curl -s http://localhost:8080/api/status >/dev/null && echo "Backend OK: http://localhost:8080/api/status"

echo "Starting frontend on http://localhost:5173 ..."
cd frontend && npm run dev -- --port 5173
