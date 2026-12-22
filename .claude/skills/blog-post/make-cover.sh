#!/usr/bin/env bash
# Usage: make-cover.sh "October 2026" "Tier lists, reviews and Pro" path/to/cover.webp
set -euo pipefail

here="$(cd "$(dirname "$0")" && pwd)"
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT

encode() { python3 -c 'import sys, urllib.parse; print(urllib.parse.quote(sys.argv[1]))' "$1"; }

chromium --headless --disable-gpu --hide-scrollbars --user-data-dir="$work/profile" \
    --window-size=1200,630 --screenshot="$work/cover.png" \
    "file://$here/cover.html?label=$(encode "$1")&title=$(encode "$2")" 2>/dev/null

mkdir -p "$(dirname "$3")"
magick "$work/cover.png" -crop 1200x630+0+0 +repage -quality 88 "$3"
echo "$3"
