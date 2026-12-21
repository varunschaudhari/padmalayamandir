#!/usr/bin/env bash
# Rebuild translation files after changing translatable strings in the theme or plugin:
#   1. regenerate the .pot templates from the code
#   2. merge new/changed strings into the Marathi .po files (existing translations are kept)
#   3. compile .mo and .l10n.php, which WordPress loads
# Then translate any new empty msgstr entries in the .po files (e.g. with Poedit) and run this again.
set -euo pipefail
cd "$(dirname "$0")/.."
export MSYS_NO_PATHCONV=1   # Git Bash on Windows: don't rewrite /paths in docker args

docker compose run --rm cli sh -c '
set -e
cd /var/www/html/wp-content
wp i18n make-pot themes/padmalaya themes/padmalaya/languages/padmalaya.pot --domain=padmalaya --skip-js --skip-block-json --skip-theme-json
wp i18n make-pot plugins/padmalaya-core plugins/padmalaya-core/languages/padmalaya-core.pot --domain=padmalaya-core --skip-block-json
wp i18n update-po themes/padmalaya/languages/padmalaya.pot themes/padmalaya/languages/mr.po
wp i18n update-po plugins/padmalaya-core/languages/padmalaya-core.pot plugins/padmalaya-core/languages/padmalaya-core-mr.po
for dir in themes/padmalaya/languages plugins/padmalaya-core/languages; do
  wp i18n make-mo "$dir"
  wp i18n make-php "$dir"
done
'
for po in wp-content/themes/padmalaya/languages/mr.po wp-content/plugins/padmalaya-core/languages/padmalaya-core-mr.po; do
  empty=$(grep -c '^msgstr ""$' "$po" || true)
  echo "$po: $((empty - 1)) strings without a Marathi translation (admin-only strings are expected)"
done
