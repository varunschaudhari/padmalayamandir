#!/usr/bin/env bash
# Rehearse a deployment on this computer, against a throwaway "host":
# a fresh WordPress on MariaDB 10.11, with its own table prefix (host_) and no
# WP-CLI, like many shared hosts. Builds a bundle, runs remote-install.sh
# inside the host, then checks the result.
#
#   bash scripts/test-deploy.sh          # leaves the test host at http://localhost:8090
#   bash scripts/test-deploy.sh --down   # removes it
set -euo pipefail
cd "$(dirname "$0")/.."
export MSYS_NO_PATHCONV=1

NET=pdm-testhost
DB=pdm-testhost-db
WPC=pdm-testhost-wp
URL=http://localhost:8090
PREVIEW=rehearsal-lotus
JAR=dist/.test-deploy-cookies.txt

down() {
	docker rm -f "$WPC" "$DB" >/dev/null 2>&1 || true
	docker volume rm pdm-testhost-db pdm-testhost-html >/dev/null 2>&1 || true
	docker network rm "$NET" >/dev/null 2>&1 || true
}
if [ "${1:-}" = "--down" ]; then down; echo "Test host removed."; exit 0; fi

FAILED=0
ok()   { echo "  ok    $*"; }
fail() { echo "  FAIL  $*"; FAILED=1; }
host_wp() { docker exec -u www-data "$WPC" php -d memory_limit=512M /tmp/wp-cli.phar --path=/var/www/html "$@"; }

down
echo "== 1. A fresh 'host': WordPress + MariaDB 10.11, table prefix host_"
docker network create "$NET" >/dev/null
docker run -d --name "$DB" --network "$NET" -v pdm-testhost-db:/var/lib/mysql \
	-e MARIADB_DATABASE=hostdb -e MARIADB_USER=hostuser -e MARIADB_PASSWORD=hostpass -e MARIADB_RANDOM_ROOT_PASSWORD=1 \
	mariadb:10.11 >/dev/null
docker run -d --name "$WPC" --network "$NET" -p 8090:80 -v pdm-testhost-html:/var/www/html \
	-e WORDPRESS_DB_HOST="$DB" -e WORDPRESS_DB_NAME=hostdb -e WORDPRESS_DB_USER=hostuser -e WORDPRESS_DB_PASSWORD=hostpass \
	-e WORDPRESS_TABLE_PREFIX=host_ \
	wordpress:php8.3-apache >/dev/null
# Real hosts have a MySQL client on the command line; this image doesn't.
docker exec "$WPC" sh -c 'apt-get update -qq >/dev/null && apt-get install -y -qq --no-install-recommends mariadb-client >/dev/null'
for _ in $(seq 60); do docker exec "$WPC" test -f /var/www/html/wp-includes/version.php && break; sleep 2; done
docker exec -u www-data "$WPC" curl -fsSL -o /tmp/wp-cli.phar https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar
for _ in $(seq 60); do host_wp db check >/dev/null 2>&1 && break; sleep 2; done
host_wp core install --url="$URL" --title="Host's default site" --admin_user=hostadmin \
	--admin_password=hostadmin-pass --admin_email=host@example.org --skip-email >/dev/null
echo "  WordPress $(host_wp core version) installed by the 'host', prefix $(host_wp config get table_prefix)"

echo "== 2. Bundle for $URL"
bash scripts/package.sh "$URL"
BUNDLE=$(ls -t dist/padmalaya-*.tar.gz | head -1)
NAME=$(basename "$BUNDLE" .tar.gz)

echo "== 3. remote-install.sh on the 'host' (no WP-CLI on its PATH, so it downloads its own)"
docker cp "$BUNDLE" "$WPC:/tmp/"
docker exec "$WPC" chown www-data "/tmp/$NAME.tar.gz"
docker exec -u www-data -e PDM_PREVIEW_PASSWORD="$PREVIEW" "$WPC" bash -c \
	"cd /tmp && tar -xzf $NAME.tar.gz && bash $NAME/remote-install.sh --wp-path /var/www/html --admin-email owner@example.org --backup-dir /tmp/padmalaya-backups"

echo "== 4. Checks"
rm -f "$JAR"
code() { curl -s -o dist/.test-deploy-body -w '%{http_code}' -b "$JAR" -c "$JAR" "$@"; }

[ "$(code "$URL/")" = 401 ] && ok "preview password page shown to visitors (401)" || fail "expected the preview password page"
[ "$(code --data "pdm_preview_password=wrong" "$URL/")" = 401 ] && ok "wrong password refused" || fail "wrong password accepted"
[ "$(code --data "pdm_preview_password=$PREVIEW" "$URL/")" = 302 ] && ok "preview password accepted" || fail "preview password not accepted"
for p in / /mr/ /darshan/ /mr/darshan/ /history/ /visit/ /live-darshan/ /festivals/ /mr/festivals/ /gallery/ /donate/ /mr/donate/ /book-pooja/ /seva/; do
	c=$(code "$URL$p")
	[ "$c" = 200 ] && ok "$p 200" || fail "$p answered $c"
done
# Fetch first, then search: `curl | grep -q` fails under pipefail when grep stops early.
HOST=${URL#*://}
HOME_HTML=$(curl -s -b "$JAR" "$URL/mr/")
HISTORY_HTML=$(curl -s -b "$JAR" "$URL/history/")
FEED=$(curl -s "$URL/?padmalaya_ics=1")
grep -q 'आजचे दर्शन' <<<"$HOME_HTML" && ok "Marathi home page renders" || fail "Marathi home page"
grep -q "$HOST/wp-content/themes/padmalaya" <<<"$HOME_HTML" && ok "theme assets load from the new address" || fail "theme asset URLs"
grep -q "$HOST/wp-content/uploads/" <<<"$HISTORY_HTML" && ok "photos load from the new address" || fail "photo URLs"
LEFT=$(for p in / /mr/ /history/ /visit/ /donate/; do curl -s -b "$JAR" "$URL$p"; done | grep -c 'localhost:8080' || true)
[ "$LEFT" = 0 ] && ok "no links to the old local address" || fail "$LEFT references to localhost:8080"
grep -q 'BEGIN:VEVENT' <<<"$FEED" && ok "calendar feed works (no password needed)" || fail "calendar feed"
[ "$(code "$URL/wp-login.php")" = 200 ] && ok "login page reachable" || fail "login page"

[ "$(host_wp eval 'echo count( wc_get_orders( array( "limit" => -1, "status" => "any", "return" => "ids" ) ) );')" = 0 ] && ok "no test orders" || fail "test orders were deployed"
[ "$(host_wp user list --field=user_login | tr '\n' ' ')" = "admin " ] && ok "only the admin account" || fail "unexpected accounts: $(host_wp user list --field=user_login | tr '\n' ' ')"
[ "$(host_wp user get admin --field=user_email)" = owner@example.org ] && ok "admin email set" || fail "admin email"
[ "$(host_wp option get blog_public)" = 0 ] && ok "search engines discouraged" || fail "blog_public"
[ "$(host_wp eval 'echo wp_get_environment_type();')" = staging ] && ok "environment: staging (no test payment option)" || fail "environment type"
[ "$(host_wp eval 'echo (int) class_exists("PDM_Test_Gateway");')" = 0 ] && ok "test payment gateway not loaded" || fail "test gateway loaded on staging"
LEAKS=$(host_wp db query "SELECT COUNT(*) FROM wp_trp_original_strings WHERE original LIKE '%@example.%' OR (original LIKE '%privacy%' AND original NOT LIKE '%privacy policy%')" --skip-column-names)
[ "$LEAKS" = 0 ] && ok "no devotee details in translation tables" || fail "$LEAKS personal strings in TranslatePress tables"

echo
if [ "$FAILED" = 0 ]; then
	echo "Rehearsal passed. Test host: $URL (preview password: $PREVIEW, admin password printed above)."
else
	echo "Rehearsal FAILED: see the lines marked FAIL above."
	exit 1
fi
echo "Remove it with: bash scripts/test-deploy.sh --down"
