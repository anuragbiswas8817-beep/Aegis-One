#!/bin/bash
set -e

CONFIG="/etc/aegisone/config.yml"
BINARY="/usr/local/bin/aegisonewings"
SERVICE_UNIT="/lib/systemd/system/aegisonewings.service"
LEGACY_SERVICE_LINK="/etc/systemd/system/wings.service"
LEGACY_BINARY="/usr/local/bin/wings"

case "${1:-}" in
  configure)
    ;;
  *)
    exit 0
    ;;
esac

mkdir -p /etc/aegisone
chmod 755 /etc/aegisone

if [ -x "${BINARY}" ] && [ ! -e "${LEGACY_BINARY}" ]; then
  ln -sf "${BINARY}" "${LEGACY_BINARY}"
fi

if [ -f "${SERVICE_UNIT}" ] && [ ! -e "${LEGACY_SERVICE_LINK}" ]; then
  ln -sf "${SERVICE_UNIT}" "${LEGACY_SERVICE_LINK}"
fi

systemctl daemon-reload || true

if systemctl list-unit-files docker.service >/dev/null 2>&1; then
  systemctl enable docker.service >/dev/null 2>&1 || true
  systemctl start docker.service >/dev/null 2>&1 || true
elif ! command -v docker >/dev/null 2>&1; then
  echo ""
  echo "Warning: Docker is not installed or not available as docker.service." >&2
  echo "Install Docker Engine first: https://docs.docker.com/engine/install/" >&2
  echo ""
fi

if [ -f "${CONFIG}" ]; then
  systemctl enable aegisonewings.service >/dev/null 2>&1 || true
  if systemctl is-enabled --quiet aegisonewings.service 2>/dev/null; then
    systemctl restart aegisonewings.service >/dev/null 2>&1 || systemctl start aegisonewings.service >/dev/null 2>&1 || true
  else
    systemctl start aegisonewings.service >/dev/null 2>&1 || true
  fi
  echo "AegisOneWings upgraded. Existing configuration preserved and service restarted."
  exit 0
fi

systemctl disable aegisonewings.service >/dev/null 2>&1 || true

if [ -t 0 ] && [ -t 1 ] && [ "${DEBIAN_FRONTEND:-noninteractive}" != "noninteractive" ]; then
  echo ""
  echo "AegisOneWings installed. Docker should already be installed and running."
  echo "Launching the configuration wizard..."
  echo ""
  if "${BINARY}" configure --no-service; then
    systemctl enable aegisonewings.service >/dev/null 2>&1 || true
    systemctl start aegisonewings.service >/dev/null 2>&1 || true
    echo ""
    echo "AegisOneWings configured and started."
  else
    echo ""
    echo "Configuration was not completed."
    echo "Run 'sudo aegisonewings configure' when ready, then:"
    echo "  sudo systemctl enable --now aegisonewings"
    echo ""
  fi
else
  echo ""
  echo "AegisOneWings installed successfully."
  echo "Docker Engine (docker-ce) must be installed before starting AegisOneWings."
  echo "See: https://docs.docker.com/engine/install/"
  echo ""
  echo "Next steps:"
  echo "  1. sudo aegisonewings configure"
  echo "  2. sudo systemctl enable --now aegisonewings"
  echo ""
fi

exit 0
