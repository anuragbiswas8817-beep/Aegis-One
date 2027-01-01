#!/bin/sh
# Shared by backend/init.sh and the all-in-one image (deploy/oci): derive the
# Caddyfile variables for the PHP mode and size the worker pools so they always
# fit into FRANKENPHP_MAX_THREADS, and enable the Mercure hub. Source it
# (". frankenphp-env.sh"); it exports variables, prints a short summary and
# may append generated Mercure keys to storage/config/.env.

# Worker mode is the default: /api/* is served by booted FrankenPHP workers.
# FRANKENPHP_WORKER=false (or 0/no/off) switches back to classic mode, where
# every request boots the app.
case "$(printf '%s' "${FRANKENPHP_WORKER:-true}" | tr '[:upper:]' '[:lower:]')" in
false | 0 | no | off) AEGISONE_PHP_MODE=classic ;;
*) AEGISONE_PHP_MODE=worker ;;
esac

_aegisone_cpus=$(nproc 2>/dev/null || echo 2)
AEGISONE_WORKERS="${AEGISONE_WORKERS:-$((_aegisone_cpus * 2))}"
AEGISONE_SLOW_WORKERS="${AEGISONE_SLOW_WORKERS:-2}"
AEGISONE_SLOW_MAX_THREADS="${AEGISONE_SLOW_MAX_THREADS:-4}"
AEGISONE_WORKER_MAX_THREADS="${AEGISONE_WORKER_MAX_THREADS:-$((_aegisone_cpus * 3))}"
[ "$AEGISONE_WORKER_MAX_THREADS" -le 32 ] || AEGISONE_WORKER_MAX_THREADS=32
[ "$AEGISONE_WORKERS" -le 16 ] || AEGISONE_WORKERS=16

# "auto" thread sizing ignores the container memory limit, so on a big host
# the pools can grow until the box runs out of RAM. Size it from the memory
# that is actually available (cgroup limit or MemTotal): about 60% of it
# divided by the per-worker heap target (not PHP_MEMORY_LIMIT — that is a
# hard ceiling, not typical RSS). Floor at 8 so a ≤2 GB VPS still has enough
# threads for ≥2 API workers + scale-up while a request waits on Wings.
_aegisone_mem_mb() {
	_v=$(printf '%s' "$1" | tr '[:lower:]' '[:upper:]')
	case "$_v" in
	*G) echo $((${_v%G} * 1024)) ;;
	*M) echo "${_v%M}" ;;
	*K) echo $((${_v%K} / 1024)) ;;
	'' | -1 | *[!0-9]*) echo 256 ;;
	*) echo $((_v / 1048576)) ;;
	esac
}
if [ "${FRANKENPHP_MAX_THREADS:-auto}" = auto ]; then
	_aegisone_limit=$(cat /sys/fs/cgroup/memory.max 2>/dev/null || cat /sys/fs/cgroup/memory/memory.limit_in_bytes 2>/dev/null || echo max)
	_aegisone_total=$(awk '/MemTotal/ {print int($2 / 1024)}' /proc/meminfo 2>/dev/null || echo 4096)
	case "$_aegisone_limit" in
	'' | max | *[!0-9]*) _aegisone_avail=$_aegisone_total ;;
	*) _aegisone_avail=$((_aegisone_limit / 1048576)); [ "$_aegisone_avail" -le "$_aegisone_total" ] || _aegisone_avail=$_aegisone_total ;;
	esac
	_aegisone_per=$(_aegisone_mem_mb "${AEGISONE_WORKER_MAX_MEMORY:-256M}")
	[ "$_aegisone_per" -ge 64 ] || _aegisone_per=64
	FRANKENPHP_MAX_THREADS=$((_aegisone_avail * 6 / 10 / _aegisone_per))
	# 8 = 2 api + headroom to scale while blocked on Wings/HTTP + 1 slow + 1 classic.
	[ "$FRANKENPHP_MAX_THREADS" -ge 8 ] || FRANKENPHP_MAX_THREADS=8
	[ "$FRANKENPHP_MAX_THREADS" -le 64 ] || FRANKENPHP_MAX_THREADS=64
	export FRANKENPHP_MAX_THREADS
	echo "FrankenPHP: max_threads=${FRANKENPHP_MAX_THREADS} (${_aegisone_avail} MB available, ${_aegisone_per} MB per thread)"
fi

# FrankenPHP refuses to start when the workers (plus one regular thread for
# phpMyAdmin & co.) need more threads than max_threads allows.
# Keep at least 2 API workers and leave scale-up room: a single API worker
# deadlocks when a request blocks on Wings/HTTP (server create, installs and
# transfers then time out with cURL error 28).
if [ "$AEGISONE_PHP_MODE" = worker ]; then
	case "${FRANKENPHP_MAX_THREADS:-auto}" in
	'' | *[!0-9]*) ;; # "auto": FrankenPHP sizes it, nothing to clamp
	*)
		_aegisone_max=$FRANKENPHP_MAX_THREADS
		_aegisone_classic=1
		_aegisone_budget=$((_aegisone_max - _aegisone_classic))
		if [ "$_aegisone_budget" -lt 2 ]; then
			echo "FrankenPHP: FRANKENPHP_MAX_THREADS=${_aegisone_max} is too small for worker mode (needs 3+), using classic mode"
			AEGISONE_PHP_MODE=classic
		else
			_aegisone_before_workers=$AEGISONE_WORKERS
			_aegisone_before_slow=$AEGISONE_SLOW_WORKERS
			# Never run with a single API worker: shrink slow first, then API start count.
			# Also leave ≥2 free threads for scale-up while a request waits on Wings/HTTP.
			_aegisone_need_fit=0
			[ "$AEGISONE_WORKERS" -ge 2 ] || _aegisone_need_fit=1
			[ $((AEGISONE_WORKERS + AEGISONE_SLOW_WORKERS)) -le "$_aegisone_budget" ] || _aegisone_need_fit=1
			[ $((_aegisone_max - AEGISONE_WORKERS - AEGISONE_SLOW_WORKERS - _aegisone_classic)) -ge 2 ] || _aegisone_need_fit=1
			if [ "$_aegisone_need_fit" -eq 1 ]; then
				if [ "$_aegisone_budget" -ge 3 ]; then
					[ "$AEGISONE_SLOW_WORKERS" -le $((_aegisone_budget - 2)) ] || AEGISONE_SLOW_WORKERS=$((_aegisone_budget - 2))
					[ "$AEGISONE_SLOW_WORKERS" -ge 1 ] || AEGISONE_SLOW_WORKERS=1
				else
					AEGISONE_SLOW_WORKERS=0
				fi
				_aegisone_api_cap=$((_aegisone_budget - AEGISONE_SLOW_WORKERS))
				# Start at most half the API budget so Wings/HTTP waits can scale up.
				_aegisone_api_start=$(((_aegisone_api_cap + 1) / 2))
				[ "$_aegisone_api_start" -ge 2 ] || _aegisone_api_start=2
				[ "$_aegisone_api_start" -le "$_aegisone_api_cap" ] || _aegisone_api_start=$_aegisone_api_cap
				AEGISONE_WORKERS=$_aegisone_api_start
			fi
			_aegisone_api_cap=$((_aegisone_budget - AEGISONE_SLOW_WORKERS))
			[ "$_aegisone_api_cap" -ge 2 ] || _aegisone_api_cap=2
			[ "$AEGISONE_WORKERS" -ge 2 ] || AEGISONE_WORKERS=2
			[ "$AEGISONE_WORKERS" -le "$_aegisone_api_cap" ] || AEGISONE_WORKERS=$_aegisone_api_cap
			# Cap the API pool at the threads actually left after slow + classic
			# (not the global max — slow + classic already reserve slots).
			[ "$AEGISONE_WORKER_MAX_THREADS" -le "$_aegisone_api_cap" ] || AEGISONE_WORKER_MAX_THREADS=$_aegisone_api_cap
			if [ "$AEGISONE_WORKER_MAX_THREADS" -le "$AEGISONE_WORKERS" ] && [ "$_aegisone_api_cap" -gt "$AEGISONE_WORKERS" ]; then
				AEGISONE_WORKER_MAX_THREADS=$_aegisone_api_cap
			fi
			[ "$AEGISONE_SLOW_MAX_THREADS" -le "$_aegisone_max" ] || AEGISONE_SLOW_MAX_THREADS=$_aegisone_max
			[ "$AEGISONE_SLOW_MAX_THREADS" -ge "$AEGISONE_SLOW_WORKERS" ] || AEGISONE_SLOW_MAX_THREADS=$AEGISONE_SLOW_WORKERS
			if [ "$AEGISONE_WORKERS" -ne "$_aegisone_before_workers" ] || [ "$AEGISONE_SLOW_WORKERS" -ne "$_aegisone_before_slow" ]; then
				echo "FrankenPHP: workers lowered to ${AEGISONE_WORKERS} api (up to ${AEGISONE_WORKER_MAX_THREADS}) + ${AEGISONE_SLOW_WORKERS} slow to fit FRANKENPHP_MAX_THREADS=${_aegisone_max}"
			fi
		fi
		;;
	esac
fi
[ "$AEGISONE_WORKER_MAX_THREADS" -ge "$AEGISONE_WORKERS" ] || AEGISONE_WORKER_MAX_THREADS=$AEGISONE_WORKERS

# Mercure hub (live updates instead of polling). AEGISONE_MERCURE:
# auto (default) mounts the hub when both JWT keys exist - taken from the
# environment, else from storage/config/.env, else generated once and saved
# there so the panel (which reads .env) signs with the same keys - and off
# disables it; the frontend then falls back to polling.
_aegisone_env_file="${AEGISONE_ENV_FILE:-${AEGISONE_ROOT:-/var/www/html}/storage/config/.env}"
_aegisone_env_get() {
	[ -r "$_aegisone_env_file" ] || return 0
	sed -n "s/^$1=//p" "$_aegisone_env_file" | tail -n 1 | sed 's/^["'"'"']//; s/["'"'"']$//'
}
_aegisone_mercure_key() {
	eval "_aegisone_val=\${$1:-}"
	[ -n "$_aegisone_val" ] || _aegisone_val=$(_aegisone_env_get "$1")
	if [ -z "$_aegisone_val" ] && [ -w "$_aegisone_env_file" ]; then
		_aegisone_val=$(openssl rand -base64 32 2>/dev/null || head -c 32 /dev/urandom | base64)
		printf '%s="%s"\n' "$1" "$_aegisone_val" >>"$_aegisone_env_file"
	fi
	[ -n "$_aegisone_val" ] && eval "$1=\$_aegisone_val" && export "${1?}"
	unset _aegisone_val
}
case "$(printf '%s' "${AEGISONE_MERCURE:-auto}" | tr '[:upper:]' '[:lower:]')" in
off | false | 0 | no) AEGISONE_MERCURE=off ;;
*)
	_aegisone_mercure_key MERCURE_SUBSCRIBER_JWT_KEY
	_aegisone_mercure_key MERCURE_PUBLISHER_JWT_KEY
	if [ "${#MERCURE_SUBSCRIBER_JWT_KEY}" -ge 32 ] && [ "${#MERCURE_PUBLISHER_JWT_KEY}" -ge 32 ]; then
		AEGISONE_MERCURE=on
	else
		echo "FrankenPHP: Mercure disabled (MERCURE_SUBSCRIBER_JWT_KEY / MERCURE_PUBLISHER_JWT_KEY missing or shorter than 32 characters)"
		AEGISONE_MERCURE=off
	fi
	;;
esac

export AEGISONE_MERCURE AEGISONE_PHP_MODE AEGISONE_WORKERS AEGISONE_WORKER_MAX_THREADS AEGISONE_SLOW_WORKERS AEGISONE_SLOW_MAX_THREADS
if [ "$AEGISONE_PHP_MODE" = worker ]; then
	echo "FrankenPHP: worker mode (FRANKENPHP_WORKER=${FRANKENPHP_WORKER:-true}, workers ${AEGISONE_WORKERS} api (up to ${AEGISONE_WORKER_MAX_THREADS}) + ${AEGISONE_SLOW_WORKERS} slow, max_threads ${FRANKENPHP_MAX_THREADS:-auto})"
else
	echo "FrankenPHP: classic mode (FRANKENPHP_WORKER=${FRANKENPHP_WORKER:-true}, max_threads ${FRANKENPHP_MAX_THREADS:-auto})"
fi
echo "FrankenPHP: live updates (Mercure) ${AEGISONE_MERCURE}"
unset _aegisone_cpus _aegisone_max _aegisone_classic _aegisone_budget _aegisone_api_cap _aegisone_api_start _aegisone_before_workers _aegisone_before_slow _aegisone_need_fit _aegisone_env_file
unset -f _aegisone_env_get _aegisone_mercure_key _aegisone_mem_mb
