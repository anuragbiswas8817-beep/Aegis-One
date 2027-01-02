"""Collects panel, node and Wings data for the live status messages."""
import asyncio
import time

import aiohttp

from core.panel import api, PanelError

TOKEN_TTL = 600  # node tokens are kept in memory only, and re-read every 10 minutes
_tokens = {}
_last_nodes = []  # lets Wings still be checked while the panel is down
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


async def _token(node_id):
    cached = _tokens.get(node_id)
    if cached and time.time() - cached[1] < TOKEN_TTL:
        return cached[0]
    try:
        config = (await api("GET", f"admin/nodes/{node_id}/wings/config")).get("config") or {}
        token = config.get("token") if isinstance(config, dict) else None
    except PanelError:
        return cached[0] if cached else None
    if not token:
        return cached[0] if cached else None
    _tokens[node_id] = (token, time.time())
    return token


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


async def _wings(web, node, listen, path, token):
    url = f"{node.get('scheme') or 'https'}://{node['fqdn']}:{listen}/api/{path}"
    async with web.get(url, headers={"Authorization": f"Bearer {token}", "Accept": "application/json"}) as r:
        if r.status != 200:
            if r.status in (401, 403):
                _tokens.pop(node["id"], None)
            raise ValueError(f"HTTP {r.status}")
        return await r.json(content_type=None)


async def _node(web, node):
    listen = node.get("daemonListen") or node.get("daemon_listen") or 8080
    info = {
        "id": node["id"], "name": node["name"], "fqdn": node["fqdn"],
        "location": _locations.get(node.get("location_id")) or "N/A",
        "memory_limit": (node.get("memory") or 0) * 1048576, "disk_limit": (node.get("disk") or 0) * 1048576,
        "allocations": "N/A",
        "allocations_used": "N/A",
        "online": False, "problem": "", "version": "N/A", "cores": None, "cpu": 0.0,
        "memory": 0, "disk": 0, "tx": 0, "rx": 0, "running": 0, "servers": [],
    }
    info["allocations_used"], info["allocations"] = await _alloc_counts(node["id"])
    token = await _token(node["id"])
    if not token:
        info["problem"] = "no node token"
        return info
    try:
        system, servers = await asyncio.gather(_wings(web, node, listen, "system", token),
                                               _wings(web, node, listen, "servers", token))
    except (aiohttp.ClientError, asyncio.TimeoutError, ValueError) as error:
        info["problem"] = str(error) or type(error).__name__
        return info
    info.update(online=True, version=system.get("version", "N/A"), cores=system.get("cpu_count"))
    for s in servers:
        use = s.get("utilization") or {}
        network = use.get("network") or {}
        state = s.get("state") or use.get("state") or "offline"
        info["cpu"] += use.get("cpu_absolute") or 0
        info["memory"] += use.get("memory_bytes") or 0
        info["disk"] += use.get("disk_bytes") or 0
        info["tx"] += network.get("tx_bytes") or 0
        info["rx"] += network.get("rx_bytes") or 0
        info["running"] += state == "running"
        name = s.get("configuration", {}).get("meta", {}).get("name") or "unnamed"
        info["servers"].append((name, state))
    if info["cores"]:  # Wings reports 100% per core
        info["cpu"] /= info["cores"]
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
    async with aiohttp.ClientSession(timeout=aiohttp.ClientTimeout(total=6)) as web:
        nodes = await asyncio.gather(*(_node(web, n) for n in _last_nodes))
    return {"panel": state, "problem": problem, "users": users, "servers": servers,
            "nodes": nodes, "time": int(time.time())}
