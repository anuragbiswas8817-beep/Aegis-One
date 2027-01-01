#!/bin/bash
set -e

case "${1:-}" in
  configure)
    ;;
  *)
    exit 0
    ;;
esac

name="${DPKG_MAINTSCRIPT_PACKAGE:-aegisonecli}"

# The nightly package installs aegisonecli-dev. Give it the plain `aegisonecli` name too, unless the stable
# package owns that file (a later install of the stable package replaces this link).
if [ "$name" = "aegisonecli-dev" ] && [ -x /usr/local/bin/aegisonecli-dev ]; then
  if [ -L /usr/local/bin/aegisonecli ] || [ ! -e /usr/local/bin/aegisonecli ]; then
    ln -sfn /usr/local/bin/aegisonecli-dev /usr/local/bin/aegisonecli
    echo "Linked /usr/local/bin/aegisonecli -> aegisonecli-dev"
  fi
  completions=/usr/share/bash-completion/completions
  if [ -f "$completions/aegisonecli-dev" ] && { [ -L "$completions/aegisonecli" ] || [ ! -e "$completions/aegisonecli" ]; }; then
    ln -sfn "$completions/aegisonecli-dev" "$completions/aegisonecli"
  fi
fi

if [ -x "/usr/local/bin/$name" ]; then
  echo "AegisOneCLI installed at /usr/local/bin/$name"
  echo "Run: $name config setup"
fi

exit 0
