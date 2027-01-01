#!/bin/bash
set -e

# Only on removal: on upgrade the new postinstall keeps the link.
case "${1:-}" in
  remove | purge) ;;
  *) exit 0 ;;
esac

name="${DPKG_MAINTSCRIPT_PACKAGE:-aegisonecli}"
if [ "$name" = "aegisonecli-dev" ] && [ -L /usr/local/bin/aegisonecli ] \
  && [ "$(readlink /usr/local/bin/aegisonecli)" = "/usr/local/bin/aegisonecli-dev" ]; then
  rm -f /usr/local/bin/aegisonecli
fi
completions=/usr/share/bash-completion/completions
if [ "$name" = "aegisonecli-dev" ] && [ -L "$completions/aegisonecli" ] \
  && [ "$(readlink "$completions/aegisonecli")" = "$completions/aegisonecli-dev" ]; then
  rm -f "$completions/aegisonecli"
fi

exit 0
