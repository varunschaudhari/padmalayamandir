#!/usr/bin/env bash
# Install a Padmalaya bundle into an existing WordPress site on the host.
# Run it from the unpacked bundle folder, e.g. over SSH:
#
#   PDM_ADMIN_PASSWORD='...' PDM_PREVIEW_PASSWORD='...' \
#     bash remote-install.sh --wp-path ~/public_html --admin-email you@example.com
#
# Options:
#   --wp-path DIR         folder containing wp-config.php (required)
#   --admin-email EMAIL   email for the "admin" account and site notices (required)
#   --admin-password P    or env PDM_ADMIN_PASSWORD; generated if neither is set
#   --preview-password P  or env PDM_PREVIEW_PASSWORD; generated if neither is set
#   --public              no preview password (only once the trust has approved)
#   --environment NAME    WP_ENVIRONMENT_TYPE: staging (default) or production
#   --backup-dir DIR      where to save the old database (default ~/padmalaya-backups)
#   --force               install even if the site address differs from the bundle's
#
# WordPress must already be installed there (use the host's one-click installer).
# The existing database is backed up first, then replaced. See DEPLOY.md.
set -euo pipefail

HERE=$(cd "$(dirname "$0")" && pwd)
WP_PATH=""
ADMIN_EMAIL=""
ADMIN_PASSWORD="${PDM_ADMIN_PASSWORD:-}"
PREVIEW_PASSWORD="${PDM_PREVIEW_PASSWORD:-}"
PUBLIC=0
ENV_TYPE=staging
BACKUP_DIR="${HOME:-/tmp}/padmalaya-backups"
FORCE=0

die() { echo "Error: $*" >&2; exit 1; }
random() { LC_ALL=C tr -dc 'A-Za-z0-9' </dev/urandom | head -c "$1" || true; }

while [ $# -gt 0 ]; do
	case "$1" in
		--wp-path) WP_PATH=$2; shift 2 ;;
		--admin-email) ADMIN_EMAIL=$2; shift 2 ;;
		--admin-password) ADMIN_PASSWORD=$2; shift 2 ;;
		--preview-password) PREVIEW_PASSWORD=$2; shift 2 ;;
		--public) PUBLIC=1; shift ;;
		--environment) ENV_TYPE=$2; shift 2 ;;
		--backup-dir) BACKUP_DIR=$2; shift 2 ;;
		--force) FORCE=1; shift ;;
		-h|--help) sed -n '2,22p' "$0"; exit 0 ;;
		*) die "unknown option $1 (see --help)" ;;
	esac
done

case "$WP_PATH" in "~/"*) WP_PATH="$HOME/${WP_PATH#"~/"}" ;; esac
[ -n "$WP_PATH" ] || die "--wp-path is required (the folder that contains wp-config.php)"
[ -f "$WP_PATH/wp-config.php" ] || die "no wp-config.php in $WP_PATH. Install WordPress there first with your host's installer."
[ -n "$ADMIN_EMAIL" ] || die "--admin-email is required"
case "$ENV_TYPE" in staging|production) ;; *) die "--environment must be staging or production" ;; esac
[ -f "$HERE/database.sql" ] || die "database.sql is missing from the bundle folder"
BUNDLE_URL=$(sed -n 's/^url=//p' "$HERE/VERSION")

GENERATED_ADMIN=0
if [ -z "$ADMIN_PASSWORD" ]; then ADMIN_PASSWORD=$(random 24); GENERATED_ADMIN=1; fi
GENERATED_PREVIEW=0
if [ "$PUBLIC" = 0 ] && [ -z "$PREVIEW_PASSWORD" ]; then PREVIEW_PASSWORD=$(random 10); GENERATED_PREVIEW=1; fi

# PHP and WP-CLI.
command -v php >/dev/null 2>&1 || die "php is not available on this server's command line"
php -r 'exit(version_compare(PHP_VERSION, "8.1", ">=") ? 0 : 1);' \
	|| die "PHP 8.1 or newer is needed (found $(php -r 'echo PHP_VERSION;')). Change the PHP version in your hosting panel."
export WP_CLI_PHP_ARGS="-d memory_limit=512M"
if command -v wp >/dev/null 2>&1; then
	WP=(wp)
else
	echo "- WP-CLI not found on this server; downloading it into the bundle folder"
	curl -fsSL -o "$HERE/wp-cli.phar" https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar \
		|| die "could not download WP-CLI"
	WP=(php -d memory_limit=512M "$HERE/wp-cli.phar")
fi
wpc() { "${WP[@]}" --path="$WP_PATH" "$@"; }
core() { wpc --skip-plugins --skip-themes "$@"; }

core core is-installed 2>/dev/null || die "WordPress in $WP_PATH is not installed yet. Finish the host's WordPress install, then run this again."
WP_VERSION=$(core core version)
php -r "exit(version_compare('$WP_VERSION', '6.6', '>=') ? 0 : 1);" || die "WordPress 6.6 or newer is needed (found $WP_VERSION). Update WordPress first."
CURRENT_URL=$(core option get home)
if [ "${CURRENT_URL%/}" != "$BUNDLE_URL" ] && [ "$FORCE" = 0 ]; then
	die "this bundle was built for $BUNDLE_URL, but this WordPress is at $CURRENT_URL. Build a bundle for this address (bash scripts/package.sh $CURRENT_URL) or add --force."
fi

echo "Installing the Padmalaya site into $WP_PATH ($BUNDLE_URL)"

# 1. Back up the current database.
mkdir -p "$BACKUP_DIR"
chmod 700 "$BACKUP_DIR" 2>/dev/null || true
BACKUP="$BACKUP_DIR/before-padmalaya-$(date +%Y%m%d-%H%M%S).sql"
core db export "$BACKUP" >/dev/null
chmod 600 "$BACKUP" 2>/dev/null || true
echo "- Database backed up to $BACKUP"

# 2. Files: replace our theme and plugins, add uploads and language packs.
WPC_DIR="$WP_PATH/wp-content"
for d in themes/padmalaya plugins/padmalaya-core plugins/woocommerce plugins/woo-razorpay plugins/translatepress-multilingual; do
	rm -rf "${WPC_DIR:?}/$d"
done
cp -R "$HERE/wp-content/." "$WPC_DIR/"
echo "- Files copied"

# 3. Database. The bundle's tables use the wp_ prefix.
PREFIX=$(core config get table_prefix)
if [ "$PREFIX" != "wp_" ]; then
	core config set table_prefix wp_ --type=variable >/dev/null
	echo "- Table prefix changed from $PREFIX to wp_ (the host's original $PREFIX tables are left as they were)"
fi
core db import "$HERE/database.sql" >/dev/null
core config set WP_ENVIRONMENT_TYPE "$ENV_TYPE" --type=constant >/dev/null
echo "- Database imported (environment: $ENV_TYPE)"

# 4. Accounts and settings (plugins loaded from here on).
wpc user update admin --user_pass="$ADMIN_PASSWORD" --user_email="$ADMIN_EMAIL" --skip-email >/dev/null
wpc option update admin_email "$ADMIN_EMAIL" >/dev/null
FROM_HOST=${BUNDLE_URL#*://}; FROM_HOST=${FROM_HOST%%/*}; FROM_HOST=${FROM_HOST%%:*}; FROM_HOST=${FROM_HOST#www.}
wpc option update woocommerce_email_from_address "noreply@$FROM_HOST" >/dev/null
if [ "$PUBLIC" = 1 ]; then
	wpc option delete pdm_preview_hash >/dev/null 2>&1 || true
	echo "- No preview password: the site is visible to everyone"
else
	PDM_PREVIEW_PASSWORD="$PREVIEW_PASSWORD" wpc eval 'update_option( "pdm_preview_hash", wp_hash_password( (string) getenv( "PDM_PREVIEW_PASSWORD" ) ), false );'
	echo "- Preview password set"
fi
wpc rewrite flush >/dev/null
wpc cache flush >/dev/null 2>&1 || true
echo "- Active plugins: $(wpc plugin list --status=active --field=name | tr '\n' ' ')"

rm -f "$HERE/database.sql" "$HERE/wp-cli.phar"

echo
echo "Done: $BUNDLE_URL"
echo "  Admin:   $BUNDLE_URL/wp-admin   user: admin"
if [ "$GENERATED_ADMIN" = 1 ]; then echo "           password: $ADMIN_PASSWORD   (generated; save it now, it is not stored anywhere else)"; fi
if [ "$PUBLIC" = 0 ]; then
	if [ "$GENERATED_PREVIEW" = 1 ]; then echo "  Preview password for the trust: $PREVIEW_PASSWORD   (generated)"; else echo "  Preview password: as given"; fi
fi
echo "  Backup:  $BACKUP"
echo "If the host has a page cache (e.g. LiteSpeed), purge it from the hosting panel."
