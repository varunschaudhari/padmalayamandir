#!/usr/bin/env bash
# Build a deployment bundle of the local site for a given address.
#
#   bash scripts/package.sh https://staging.example.org
#
# Produces dist/padmalaya-<date>-<time>.tar.gz containing:
#   wp-content/     our theme and plugin (exactly as committed), WooCommerce,
#                   Razorpay, TranslatePress, the Marathi language pack and uploads
#   database.sql    a cleaned copy of the database with every URL changed
#   remote-install.sh, DEPLOY.md, VERSION
#
# The local site is not changed: the database is cleaned in a temporary copy.
set -euo pipefail
cd "$(dirname "$0")/.."
export MSYS_NO_PATHCONV=1   # Git Bash on Windows: don't rewrite /paths in docker args

URL="${1:-}"
URL="${URL%/}"
case "$URL" in
	http://*|https://*) ;;
	*) echo "Usage: bash scripts/package.sh https://your-site.example" >&2; exit 1 ;;
esac
case "$URL" in
	http://localhost*|http://127.*|http://host.docker.internal*) ;;
	http://*) echo "Warning: $URL is not https. Payments and logins need https on a real host." >&2 ;;
esac

if [ -n "$(git status --porcelain -- wp-content/themes/padmalaya wp-content/plugins/padmalaya-core)" ]; then
	echo "Warning: the theme or plugin has uncommitted changes; the bundle uses the last commit ($(git rev-parse --short HEAD))." >&2
fi

STAMP=$(date +%Y%m%d-%H%M)
NAME="padmalaya-$STAMP"
OUT="dist/$NAME"
rm -rf "$OUT"
mkdir -p "$OUT/wp-content"

echo "Packaging for $URL"

# 1. Database: copy, clean the copy, export.
echo "- Copying the database"
docker compose exec -T db sh -c '
	mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" -e "DROP DATABASE IF EXISTS padmalaya_pkg; CREATE DATABASE padmalaya_pkg CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci; GRANT ALL ON padmalaya_pkg.* TO \"padmalaya\"@\"%\";"
	mariadb-dump -uroot -p"$MARIADB_ROOT_PASSWORD" --single-transaction padmalaya | mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" padmalaya_pkg
'
docker compose run --rm -e WORDPRESS_DB_NAME=padmalaya_pkg -e PKG_URL="$URL" -e PKG_OUT="/dist/$NAME" cli sh /scripts/package-db.sh 2>&1 | grep -v '^ Container'
docker compose exec -T db sh -c 'mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" -e "DROP DATABASE padmalaya_pkg;"'
[ -s "$OUT/database.sql" ] || { echo "Database export failed." >&2; exit 1; }

# 2. Files.
echo "- Collecting files"
git archive --format=tar HEAD wp-content/themes/padmalaya wp-content/plugins/padmalaya-core | tar -x -C "$OUT"
docker compose exec -T wordpress tar -C /var/www/html/wp-content -cf - \
	--exclude='uploads/wc-logs' --exclude='*.log' \
	plugins/woocommerce plugins/woo-razorpay plugins/translatepress-multilingual uploads languages \
	| tar -x -C "$OUT/wp-content"

# 3. Installer, guide, version.
cp scripts/remote-install.sh "$OUT/"
cp docs/DEPLOY.md "$OUT/"
{
	echo "url=$URL"
	echo "commit=$(git rev-parse HEAD)"
	echo "built=$(date -u +%Y-%m-%dT%H:%M:%SZ)"
	docker compose run --rm cli wp core version 2>/dev/null | tail -1 | sed 's/^/wordpress=/'
	docker compose run --rm cli wp plugin list --fields=name,version --format=csv 2>/dev/null | grep -v '^name,' | sed 's/^/plugin=/'
} > "$OUT/VERSION"

# 4. Archive.
tar -czf "dist/$NAME.tar.gz" -C dist "$NAME"
rm -rf "$OUT"
SIZE=$(du -h "dist/$NAME.tar.gz" | cut -f1)
echo
echo "Bundle: dist/$NAME.tar.gz ($SIZE)"
