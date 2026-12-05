#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
version=$(sed -n 's/^ \* Version: //p' altspresso.php | head -n 1)
[[ "$version" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]] || { echo 'Invalid plugin version'; exit 1; }
root=$(pwd)
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
mkdir -p "$tmp/altspresso" "$root/dist"
cp altspresso.php admin.css readme.txt LICENSE "$tmp/altspresso/"
cp -R includes assets "$tmp/altspresso/"
if command -v php >/dev/null; then find "$tmp/altspresso" -name '*.php' -exec php -l {} \; ; fi
if command -v node >/dev/null; then find "$tmp/altspresso" -name '*.js' -exec node --check {} \; ; fi
out="$root/dist/Altspresso-v${version}.zip"
rm -f "$out"
(cd "$tmp" && zip -qr "$out" altspresso)
unzip -tq "$out"
printf 'Created %s\n' "$out"
