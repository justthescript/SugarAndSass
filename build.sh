#!/usr/bin/env bash
# Builds WordPress-installable zips into dist/ (one per theme/plugin) plus a combined package.
set -euo pipefail
cd "$(dirname "$0")"
rm -rf dist && mkdir -p dist
ver() { grep -m1 -E '^\s*\*?\s*Version:' "$1" | sed -E 's/.*Version:\s*//' | tr -d '[:space:]'; }
zipdir() { (cd "$1" && zip -qr "$OLDPWD/dist/$3-v$2.zip" "$(basename "$4")" -x '*.DS_Store'); }
T=theme/sugar-and-sass;               zipdir theme   "$(ver $T/style.css)" sugar-and-sass-theme $T
for p in plugins/*/; do
  slug=$(basename "$p"); zipdir plugins "$(ver "$p$slug.php")" "$slug" "$p"
done
(cd dist && zip -qr sugar-and-sass-complete.zip ./*.zip)
ls -1 dist
