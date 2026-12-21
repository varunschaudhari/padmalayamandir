#!/usr/bin/env bash
# Package the local site and install it on the host over SSH.
#
#   bash scripts/deploy.sh      # first run creates .env.deploy for you to fill in
#
# Needs: SSH access to the host (most hosts offer it in the panel), WordPress
# already installed there, and PHP 8.1+. Hosts without SSH: see docs/DEPLOY.md.
set -euo pipefail
cd "$(dirname "$0")/.."
export MSYS_NO_PATHCONV=1

if [ ! -f .env.deploy ]; then
	cp .env.deploy.example .env.deploy
	echo "Created .env.deploy. Fill in your host's details, then run this again."
	exit 1
fi
set -a
# shellcheck disable=SC1091
. ./.env.deploy
set +a

for var in SITE_URL SSH_HOST SSH_USER REMOTE_WP_PATH ADMIN_EMAIL; do
	[ -n "${!var:-}" ] || { echo "Set $var in .env.deploy" >&2; exit 1; }
done
SITE_URL="${SITE_URL%/}"
SSH_PORT="${SSH_PORT:-22}"
TARGET="$SSH_USER@$SSH_HOST"
SSH=(ssh -p "$SSH_PORT" -o ServerAliveInterval=30 "$TARGET")

echo "Checking SSH access to $TARGET ..."
"${SSH[@]}" 'command -v php >/dev/null && echo "  php $(php -r "echo PHP_VERSION;")" || echo "  php: not found"'

if [ "${CODE_ONLY:-0}" = 1 ]; then
	# Theme and plugin only, exactly as committed; the host's database and uploads stay as they are.
	case "$REMOTE_WP_PATH" in
		"~/"*) REMOTE_CD="~/$(printf %q "${REMOTE_WP_PATH#"~/"}")" ;;   # leave ~ unquoted so the host expands it
		*) REMOTE_CD=$(printf %q "$REMOTE_WP_PATH") ;;
	esac
	echo "Updating code only (commit $(git rev-parse --short HEAD)) ..."
	git archive --format=tar HEAD wp-content/themes/padmalaya wp-content/plugins/padmalaya-core \
		| "${SSH[@]}" "set -e; cd $REMOTE_CD; rm -rf wp-content/themes/padmalaya wp-content/plugins/padmalaya-core; tar -xf -; if command -v wp >/dev/null; then wp rewrite flush >/dev/null 2>&1 || true; wp cache flush >/dev/null 2>&1 || true; fi"
	echo "Code updated on $SITE_URL. Purge the host's page cache if it has one."
	exit 0
fi

bash scripts/package.sh "$SITE_URL"
BUNDLE=$(ls -t dist/padmalaya-*.tar.gz | head -1)
NAME=$(basename "$BUNDLE" .tar.gz)

echo "Uploading $BUNDLE ..."
"${SSH[@]}" 'mkdir -p ~/padmalaya-deploy && chmod 700 ~/padmalaya-deploy'
scp -P "$SSH_PORT" "$BUNDLE" "$TARGET:padmalaya-deploy/"

# Passwords go through the SSH session's stdin, never on a command line.
ARGS=(--wp-path "$REMOTE_WP_PATH" --admin-email "$ADMIN_EMAIL" --environment "${ENVIRONMENT:-staging}")
[ "${PUBLIC:-0}" = 1 ] && ARGS+=(--public)
[ "${FORCE:-0}" = 1 ] && ARGS+=(--force)
{
	echo 'set -e'
	echo 'cd ~/padmalaya-deploy'
	printf 'tar -xzf %q\n' "$NAME.tar.gz"
	printf 'export PDM_ADMIN_PASSWORD=%q PDM_PREVIEW_PASSWORD=%q\n' "${ADMIN_PASSWORD:-}" "${PREVIEW_PASSWORD:-}"
	printf 'bash %q' "$NAME/remote-install.sh"; printf ' %q' "${ARGS[@]}"; echo
	printf 'rm -rf %q %q\n' "$NAME" "$NAME.tar.gz"
} | "${SSH[@]}" bash -s

echo
CODE=$(curl -s -o dist/.deploy-check-body -w '%{http_code}' "$SITE_URL/" || true)
case "$CODE" in
	401) echo "Check: $SITE_URL answers with the preview password page (HTTP 401), as expected." ;;
	200) echo "Check: $SITE_URL is up (HTTP 200)." ;;
	*)   echo "Check: $SITE_URL answered HTTP $CODE. Open it in a browser to see what is wrong." ;;
esac
