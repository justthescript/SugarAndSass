#!/usr/bin/env bash
# 1. Copies shared/class-sas-github-updater.php into every package (inc/).
# 2. Builds WordPress-installable zips into dist/ (one per theme/plugin).
# 3. Writes dist/manifest.json, which the in-WordPress updater reads from the latest GitHub release.
set -euo pipefail
cd "$(dirname "$0")"
rm -rf dist && mkdir -p dist

ver() { grep -m1 -E '^\s*\*?\s*Version:' "$1" | sed -E 's/.*Version:\s*//' | tr -d '[:space:]'; }
name() { grep -m1 -E '^\s*\*?\s*(Plugin|Theme) Name:' "$1" | sed -E 's/.*Name:\s*//' | sed 's/[[:space:]]*$//'; }

packages=("theme/sugar-and-sass:style.css")
for p in plugins/*/; do slug=$(basename "$p"); packages+=("plugins/$slug:$slug.php"); done

manifest='{"packages":{'
first=1
for entry in "${packages[@]}"; do
  dir=${entry%%:*}; main=${entry#*:}; slug=$(basename "$dir")
  mkdir -p "$dir/inc" && cp shared/class-sas-github-updater.php "$dir/inc/"
  v=$(ver "$dir/$main"); n=$(name "$dir/$main"); file="$slug-v$v.zip"
  (cd "$(dirname "$dir")" && zip -qr "$OLDPWD/dist/$file" "$slug" -x '*.DS_Store')
  [ $first -eq 1 ] || manifest+=','
  manifest+="\"$slug\":{\"version\":\"$v\",\"file\":\"$file\",\"name\":\"$n\"}"
  first=0
done
manifest+='}}'
echo "$manifest" | python3 -m json.tool > dist/manifest.json
(cd dist && zip -qr sugar-and-sass-complete.zip ./*.zip)
ls -1 dist
