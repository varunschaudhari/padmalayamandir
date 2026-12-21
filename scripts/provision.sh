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

# Seva: WooCommerce + the official Razorpay gateway
for plugin in woocommerce woo-razorpay translatepress-multilingual; do
  wp plugin is-installed "$plugin" || wp plugin install "$plugin"
done
wp plugin activate woocommerce woo-razorpay translatepress-multilingual

# Marathi: WordPress's own strings (day and month names etc.). WooCommerce has no Marathi pack;
# padmalaya-core covers the checkout strings devotees see.
wp language core install mr >/dev/null 2>&1 || wp language core update >/dev/null 2>&1 || true

# A temple, not a shop: INR, no tax, no shipping, no coupons, guest checkout.
wp option update woocommerce_default_country "IN:MH"
wp option update woocommerce_store_address "Padmalaya (Mukhpat)"
wp option update woocommerce_store_city "Erandol"
wp option update woocommerce_store_postcode "425109"
wp option update woocommerce_currency "INR"
wp option update woocommerce_currency_pos "left"
wp option update woocommerce_price_num_decimals 0
wp option update woocommerce_calc_taxes "no"
wp option update woocommerce_enable_coupons "no"
wp option update woocommerce_ship_to_countries "disabled"
wp option update woocommerce_enable_guest_checkout "yes"
wp option update woocommerce_enable_checkout_login_reminder "no"
wp option update woocommerce_enable_signup_and_login_from_checkout "no"
wp option update woocommerce_enable_myaccount_registration "no"
wp option update woocommerce_cart_redirect_after_add "no"
wp option update woocommerce_coming_soon "no"
wp option update woocommerce_store_pages_only "no"
wp option update woocommerce_show_marketplace_suggestions "no"
wp option update woocommerce_allow_tracking "no"
wp option update woocommerce_email_from_name "Shri Kshetra Padmalaya"
wp option update woocommerce_onboarding_profile '{"skipped":true}' --format=json
wp option update woocommerce_checkout_privacy_policy_text "Your details are used only to process your offering and send your receipt."

wp eval-file /scripts/seed.php
wp rewrite flush --hard
echo "Provisioning complete."
