#!/usr/bin/env bash
# Start the local site and install/seed WordPress. Safe to run again:
# it only installs once, and re-running re-applies settings and seed data.
set -euo pipefail
cd "$(dirname "$0")/.."
export MSYS_NO_PATHCONV=1   # Git Bash on Windows: don't rewrite /paths in docker args

if [ ! -f .env ]; then
  # `|| true`: head closing the pipe makes tr exit with SIGPIPE, which pipefail would treat as failure.
  password=$(LC_ALL=C tr -dc 'A-Za-z0-9' </dev/urandom | head -c 20 || true)
  sed "s/^WP_ADMIN_PASSWORD=.*/WP_ADMIN_PASSWORD=${password}/" .env.example > .env
  echo "Created .env with a random admin password."
fi

docker compose up -d
docker compose run --rm cli sh /scripts/provision.sh

port=$(grep -E '^WP_PORT=' .env | cut -d= -f2)
user=$(grep -E '^WP_ADMIN_USER=' .env | cut -d= -f2)
echo
echo "Site:  http://localhost:${port:-8080}"
echo "Admin: http://localhost:${port:-8080}/wp-admin  (user: ${user:-admin}, password: see WP_ADMIN_PASSWORD in .env)"
