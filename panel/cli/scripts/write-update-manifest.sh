#!/usr/bin/env bash
# Writes aegisonecli-version.json, the file `aegisonecli update` reads from a release.
# Usage: write-update-manifest.sh <stable|dev> <version> <commit> [dist-dir]
set -euo pipefail

channel="${1:?channel}"
version="${2:?version}"
commit="${3:?commit}"
dir="${4:-dist}"

assets=(
  aegisonecli-linux-x64 aegisonecli-linux-arm64 aegisonecli-linux-arm
  aegisonecli-osx-x64 aegisonecli-osx-arm64
  aegisonecli-win-x64.exe aegisonecli-win-arm64.exe aegisonecli-win-x86.exe
)

{
  printf '{\n  "channel": "%s",\n  "version": "%s",\n  "commit": "%s",\n  "assets": {\n' "$channel" "$version" "$commit"
  sep=""
  for asset in "${assets[@]}"; do
    hash="$(sha256sum "$dir/$asset" | cut -d' ' -f1)"
    printf '%s    "%s": "%s"' "$sep" "$asset" "$hash"
    sep=$',\n'
  done
  printf '\n  }\n}\n'
} > "$dir/aegisonecli-version.json"

cat "$dir/aegisonecli-version.json"
