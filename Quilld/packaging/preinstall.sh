#!/bin/bash
set -e

case "${1:-}" in
  upgrade|install)
    if systemctl is-active --quiet aegisonequilld.service 2>/dev/null; then
      systemctl stop aegisonequilld.service || true
    fi
    ;;
esac

exit 0
