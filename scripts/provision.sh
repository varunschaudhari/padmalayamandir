#!/bin/sh
# Runs inside the WP-CLI container (see docker-compose.yml, service "cli").
set -eu
cd /var/www/html

echo "Waiting for WordPress files..."
i=0
until [ -f wp-includes/version.php ]; do
  i=$((i + 1)); [ "$i" -gt 90 ] && { echo "WordPress files never appeared." >&2; exit 1; }
  sleep 2
done

echo "Waiting for the database..."
i=0
until wp db query "SELECT 1" >/dev/null 2>&1; do
  i=$((i + 1)); [ "$i" -gt 90 ] && { echo "Database never became reachable." >&2; exit 1; }
  sleep 2
done

if ! wp core is-installed 2>/dev/null; then
  if [ -z "${WP_ADMIN_PASSWORD:-}" ] || [ "$WP_ADMIN_PASSWORD" = "change-me" ]; then
    echo "Set WP_ADMIN_PASSWORD in .env first (scripts/setup.sh does this for you)." >&2
    exit 1
  fi
  wp core install \
    --url="$SITE_URL" \
    --title="Shri Kshetra Padmalaya" \
    --admin_user="$WP_ADMIN_USER" \
    --admin_password="$WP_ADMIN_PASSWORD" \
    --admin_email="$WP_ADMIN_EMAIL" \
    --skip-email
fi

# Site-wide settings
wp option update blogdescription "Swayambhu Ganesh temple near Erandol, Jalgaon"
wp option update timezone_string "Asia/Kolkata"
wp option update date_format "j F Y"
wp option update time_format "g:i A"
wp option update start_of_week 1
wp option update blog_public 0          # demo: keep search engines out until the trust approves
wp rewrite structure '/%postname%/' --hard

wp theme activate padmalaya
wp plugin activate padmalaya-core
wp plugin delete akismet hello >/dev/null 2>&1 || true

wp eval-file /scripts/seed.php
wp rewrite flush --hard
echo "Provisioning complete."
