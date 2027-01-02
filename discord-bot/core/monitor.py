"""Collects panel and node data for the live status messages.

Node utilization comes from the panel itself (GET /api/admin/nodes/status/global),
which probes each Wings daemon server-side. The bot never dials a node directly:
behind a tunnel/reverse proxy, Wings' :8443 port is usually plain HTTP locally
with TLS terminated at the edge, so direct calls fail even though the node is up.
"""
import asyncio
import time

from core.panel import api, PanelError

_last_nodes = []  # lets the board keep node rows while the panel is unreachable
_locations = {}  # location id -> short name, refreshed with the node list


async def _node_list():
    global _locations
    nodes, page = [], 1
    while True:
        data = await api("GET", f"admin/nodes?limit=100&page={page}")
        nodes += data.get("nodes") or []
        if page >= (data.get("pagination") or {}).get("total_pages", 1):
            break
        page += 1
    try:
        locs = (await api("GET", "admin/locations?limit=100")).get("locations") or []
        _locations = {loc["id"]: loc.get("short") or loc.get("name") for loc in locs}
    except PanelError:
        pass
    return nodes


async def _total(kind):
    try:
        data = await api("GET", f"admin/{kind}?limit=1")
        return (data.get("pagination") or {}).get("total_records")
    except PanelError:
        return None


async def _status_map():
    """node id -> status entry from the panel's global probe ({} when unavailable)."""
    try:
        rows = (await api("GET", "admin/nodes/status/global")).get("nodes") or []
    except PanelError:
        return {}
    return {row["id"]: row for row in rows if isinstance(row, dict) and "id" in row}


async def _alloc_counts(node_id):
    try:
        total = (await api("GET", f"admin/allocations?node_id={node_id}&limit=1")) \
            .get("pagination", {}).get("total_records")
        free = (await api("GET", f"admin/allocations?node_id={node_id}&not_used=true&limit=1")) \
            .get("pagination", {}).get("total_records")
        if total is None or free is None:
            return "N/A", "N/A"
        return total - free, total
    except PanelError:
        return "N/A", "N/A"


def _server_state(entry):
    resources = entry.get("resources") if isinstance(entry, dict) else None
    if isinstance(resources, dict) and resources.get("state"):
        return resources["state"]
    return entry.get("status") or "offline"


async def _node(node, status):
    info = {
        "id": node["id"], "name": node["name"], "fqdn": node["fqdn"],
        "location": (status or {}).get("location_name") or _locations.get(node.get("location_id")) or "N/A",
        "memory_limit": (node.get("memory") or 0) * 1048576, "disk_limit": (node.get("disk") or 0) * 1048576,
        "allocations": "N/A",
        "allocations_used": "N/A",
        "online": False, "problem": "", "version": "N/A", "cores": None, "cpu": 0.0,
        "memory": 0, "disk": 0, "tx": None, "rx": None, "running": 0, "servers": [],
    }
    info["allocations_used"], info["allocations"] = await _alloc_counts(node["id"])
    if not status:
        info["problem"] = "no panel status"
        return info
    if status.get("status") != "healthy":
        info["problem"] = status.get("error") or "unhealthy"
        return info

    use = status.get("utilization") or {}
    info["online"] = True
    info["cpu"] = float(use.get("cpu_percent") or 0)
    if use.get("memory_total"):
        info["memory_limit"] = use["memory_total"]
    info["memory"] = use.get("memory_used") or 0
    if use.get("disk_total"):
        info["disk_limit"] = use["disk_total"]
    info["disk"] = use.get("disk_used") or 0
    for entry in status.get("servers") or []:
        state = _server_state(entry)
        info["running"] += state == "running"
        info["servers"].append((entry.get("name") or "unnamed", state))
    return info


async def snapshot():
    """One reading of everything. panel is 'online', 'error' (reachable, API refused) or 'offline'."""
    global _last_nodes
    state, problem, users, servers = "online", "", None, None
    try:
        _last_nodes = await _node_list()
        users, servers = await asyncio.gather(_total("users"), _total("servers"))
    except PanelError as error:
        state = "offline" if not error.status or error.status >= 500 else "error"
        problem = str(error)
    statuses = await _status_map() if state == "online" else {}
    nodes = await asyncio.gather(*(_node(n, statuses.get(n["id"])) for n in _last_nodes))
    return {"panel": state, "problem": problem, "users": users, "servers": servers,
            "nodes": nodes, "time": int(time.time())}
