# bash completion for aegisonecli and aegisonecli-dev.
# The binary answers itself (System.CommandLine's [suggest] directive), so new commands complete without
# changing this file. Installed by the .deb; otherwise: source <(aegisonecli completion bash)

_aegisonecli_complete() {
	local prog="${COMP_WORDS[0]}"
	local cur="${COMP_WORDS[COMP_CWORD]}"
	local line="${COMP_LINE:0:COMP_POINT}"
	# Suggestions are computed for the arguments only, without the program name.
	local args="${line#"$prog"}"
	args="${args#"${args%%[![:space:]]*}"}"

	local IFS=$'\n'
	local suggestions
	suggestions="$("$prog" "[suggest:${#args}]" "$args" 2>/dev/null | grep -v '^/')"
	# shellcheck disable=SC2207 # one suggestion per line, IFS is a newline here
	COMPREPLY=($(compgen -W "$suggestions" -- "$cur"))
}

complete -o default -F _aegisonecli_complete aegisonecli aegisonecli-dev
