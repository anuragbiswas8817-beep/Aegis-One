#!/usr/bin/env bash
set -euo pipefail
: "${DB_PORT:?}"
: "${AEGISONECLI_API_URL:?}"
: "${AEGISONECLI_BIN:=cli/dist/linux-x64/AegisOneCli}"

if [ ! -x "$AEGISONECLI_BIN" ]; then
  echo "AegisOneCli binary missing or not executable: $AEGISONECLI_BIN" >&2
  ls -la "$(dirname "$AEGISONECLI_BIN")" >&2 || true
  exit 1
fi

export AEGISONECLI_API_KEY
AEGISONECLI_API_KEY="$(cat /tmp/aegisonecli-api-key)"

echo "Running migrate with $AEGISONECLI_BIN on $(uname -m)"
"$AEGISONECLI_BIN" migrate \
  --sql-dump /tmp/panel.sql \
  --env-file /tmp/panel.env \
  --staging-db-host 127.0.0.1 \
  --staging-db-port "$DB_PORT" \
  --staging-db-user root \
  --staging-db-password '' \
  --confirm-blueprint \
  --confirm-migrate \
  --reset
