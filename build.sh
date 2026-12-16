#!/usr/bin/env bash
# Builds installable zips into dist/:
#   dist/pkg_tz_mailer_<version>.zip  (install this one in Joomla)
#   dist/packages/*.zip               (the individual extensions)
set -euo pipefail

ROOT="$(cd "$(dirname "$0")" && pwd)"
VERSION="$(sed -n 's:.*<version>\(.*\)</version>.*:\1:p' "$ROOT/pkg_tz_mailer.xml" | head -1)"
DIST="$ROOT/dist"
STAGE="$(mktemp -d)"
trap 'rm -rf "$STAGE"' EXIT

rm -rf "$DIST"
mkdir -p "$DIST/packages" "$STAGE/packages"

for ext in com_tz_mailer mod_tz_mailer_subscribe plg_console_tzmailer; do
    (cd "$ROOT/src/$ext" && zip -qr -X "$STAGE/packages/$ext.zip" . -x '*.DS_Store')
    cp "$STAGE/packages/$ext.zip" "$DIST/packages/"
done

cp "$ROOT/pkg_tz_mailer.xml" "$ROOT/pkg_script.php" "$STAGE/"
(cd "$STAGE" && zip -qr -X "$DIST/pkg_tz_mailer_${VERSION}.zip" pkg_tz_mailer.xml pkg_script.php packages)

echo "Built $DIST/pkg_tz_mailer_${VERSION}.zip"
