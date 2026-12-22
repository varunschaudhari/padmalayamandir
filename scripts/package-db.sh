#!/bin/sh
# Runs inside the WP-CLI container against a COPY of the local database
# (scripts/package.sh makes the copy). Removes local test data, prepares the
# settings for a staging site and points every URL at PKG_URL, then exports.
set -eu
cd /var/www/html
: "${PKG_URL:?}" "${PKG_OUT:?}"

OLD_URL=$(wp option get siteurl)
OLD_HOST=${OLD_URL#*://}; OLD_HOST=${OLD_HOST%%/*}
NEW_HOST=${PKG_URL#*://}; NEW_HOST=${NEW_HOST%%/*}
ADMIN_ID=$(wp user get admin --field=ID)

echo "- Removing local test data"
# Order details first: the purge looks up which strings came from orders.
wp eval '
	echo "  ", pdm_purge_personal_strings(), " recorded strings with devotee details removed\n";
	$n = 0;
	foreach ( wc_get_orders( array( "limit" => -1, "status" => "any", "type" => array( "shop_order", "shop_order_refund" ) ) ) as $o ) { $o->delete( true ); $n++; }
	echo "  ", $n, " test orders removed\n";
	$v = 0;
	foreach ( get_posts( array( "post_type" => "pdm_volunteer", "post_status" => "any", "numberposts" => -1, "fields" => "ids" ) ) as $id ) { wp_delete_post( $id, true ); $v++; }
	echo "  ", $v, " volunteer signups removed (they hold phone numbers)\n";
'
for id in $(wp user list --field=ID --exclude="$ADMIN_ID"); do
	wp user delete "$id" --reassign="$ADMIN_ID" --yes >/dev/null
	echo "  user $id removed"
done
wp transient delete --all >/dev/null
for t in $(wp db tables --all-tables-with-prefix --format=csv | tr ',' '\n' \
	| grep -E '_(woocommerce_sessions|wc_order_stats|wc_order_product_lookup|wc_order_tax_lookup|wc_order_coupon_lookup|wc_customer_lookup|wc_download_log|wc_admin_notes|wc_admin_note_actions)$'); do
	wp db query "TRUNCATE TABLE \`$t\`"
done
wp action-scheduler clean --status=complete,failed,canceled --batch-size=500 >/dev/null 2>&1 || true

echo "- Staging settings: search engines off, demo banner on, preview password cleared"
wp option update blog_public 0 >/dev/null
wp option update pdm_demo_mode 1 >/dev/null
wp option delete pdm_preview_hash >/dev/null 2>&1 || true
# The real admin email and password are set on the host by remote-install.sh.
wp user update admin --user_pass="$(head -c 32 /dev/urandom | base64)" --user_email=admin@example.invalid --skip-email >/dev/null
wp option update admin_email admin@example.invalid >/dev/null

echo "- Pointing URLs at $PKG_URL"
wp search-replace "$OLD_URL" "$PKG_URL" --all-tables-with-prefix --precise --report-changed-only --skip-columns=user_pass
wp search-replace "$OLD_HOST" "$NEW_HOST" --all-tables-with-prefix --precise --report-changed-only --skip-columns=user_pass

echo "- Exporting"
wp db export "$PKG_OUT/database.sql" --tables="$(wp db tables --all-tables-with-prefix --format=csv)" --default-character-set=utf8mb4 >/dev/null
# MariaDB 11's dump starts with a "sandbox mode" line that MySQL's client rejects.
sed -i '1{/enable the sandbox mode/d}' "$PKG_OUT/database.sql"
