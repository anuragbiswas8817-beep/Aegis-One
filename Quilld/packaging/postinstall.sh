#!/bin/bash
set -e

CONFIG="/etc/aegisonequilld/config.yml"
BINARY="/usr/local/bin/aegisonequilld"
ALIAS="/usr/local/bin/quilld"
SERVICE_UNIT="/lib/systemd/system/aegisonequilld.service"

case "${1:-}" in
  configure)
    ;;
  *)
    exit 0
    ;;
esac

mkdir -p /etc/aegisonequilld /var/lib/aegisonequilld
chmod 755 /etc/aegisonequilld /var/lib/aegisonequilld

if [ -x "${BINARY}" ]; then
  ln -sfn "${BINARY}" "${ALIAS}"
fi

systemctl daemon-reload || true

if [ -f "${CONFIG}" ]; then
  systemctl enable aegisonequilld.service >/dev/null 2>&1 || true
  if systemctl is-enabled --quiet aegisonequilld.service 2>/dev/null; then
    systemctl restart aegisonequilld.service >/dev/null 2>&1 || systemctl start aegisonequilld.service >/dev/null 2>&1 || true
  else
    systemctl start aegisonequilld.service >/dev/null 2>&1 || true
  fi
  echo "AegisOneQuilld upgraded. Existing configuration preserved and service restarted."
  exit 0
fi

systemctl disable aegisonequilld.service >/dev/null 2>&1 || true

if [ -t 0 ] && [ -t 1 ] && [ "${DEBIAN_FRONTEND:-noninteractive}" != "noninteractive" ]; then
  echo ""
  echo "AegisOneQuilld installed."
  echo "Launching the configuration wizard..."
  echo ""
  if "${BINARY}" configure --no-service; then
    systemctl enable aegisonequilld.service >/dev/null 2>&1 || true
    systemctl start aegisonequilld.service >/dev/null 2>&1 || true
    echo ""
    echo "AegisOneQuilld configured and started."
  else
    echo ""
    echo "Configuration was not completed."
    echo "Run 'sudo aegisonequilld configure' when ready, then:"
    echo "  sudo systemctl enable --now aegisonequilld"
    echo ""
  fi
else
  echo ""
  echo "AegisOneQuilld installed successfully."
  echo ""
  echo "Next steps:"
  echo "  1. sudo aegisonequilld configure"
  echo "  2. sudo systemctl enable --now aegisonequilld"
  echo ""
fi

exit 0
