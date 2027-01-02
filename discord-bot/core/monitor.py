"""Collects panel, node and Wings data for the live status messages."""
import asyncio
import time

import aiohttp

from core.panel import api, PanelError

TOKEN_TTL = 600  # node tokens are kept in memory only, and re-read every 10 minutes
_tokens = {}
_last_nodes = []  # lets Wings still be checked while the panel is down


async def _node_list():
    nodes, page = [], 1
    while True:
        data = await api("GET", f"application/nodes?include=location,allocations&per_page=100&page={page}")
        nodes += [n["attributes"] for n in data["data"]]
        if page >= data.get("meta", {}).get("pagination", {}).get("total_pages", 1):
            return nodes
        page += 1


async def _total(kind):
    try:
        data = await api("GET", f"application/{kind}?per_page=1")
        return data["meta"]["pagination"]["total"]
    except (PanelError, KeyError):
        return None


async def _token(node_id):
    cached = _tokens.get(node_id)
    if cached and time.time() - cached[1] < TOKEN_TTL:
        return cached[0]
    try:
        token = (await api("GET", f"application/nodes/{node_id}/configuration"))["token"]
    except (PanelError, KeyError):
        return cached[0] if cached else None
    _tokens[node_id] = (token, time.time())
    return token


async def _wings(web, node, path, token):
    url = f"{node.get('scheme', 'https')}://{node['fqdn']}:{node.get('daemon_listen', 8080)}/api/{path}"
    async with web.get(url, headers={"Authorization": f"Bearer {token}", "Accept": "application/json"}) as r:
        if r.status != 200:
            if r.status in (401, 403):
                _tokens.pop(node["id"], None)
            raise ValueError(f"HTTP {r.status}")
        return await r.json(content_type=None)


async def _node(web, node):
    rel = node.get("relationships", {})
    allocations = rel.get("allocations", {}).get("data", [])
    location = rel.get("location", {}).get("attributes", {})
    info = {
        "id": node["id"], "name": node["name"], "fqdn": node["fqdn"],
        "location": location.get("short") or "N/A",
        "memory_limit": node.get("memory", 0) * 1048576, "disk_limit": node.get("disk", 0) * 1048576,
        "allocations": len(allocations),
        "allocations_used": sum(1 for a in allocations if a["attributes"].get("assigned")),
        "online": False, "problem": "", "version": "N/A", "cores": None, "cpu": 0.0,
        "memory": 0, "disk": 0, "tx": 0, "rx": 0, "running": 0, "servers": [],
    }
    token = await _token(node["id"])
    if not token:
        info["problem"] = "no node token"
        return info
    try:
        system, servers = await asyncio.gather(_wings(web, node, "system", token),
                                               _wings(web, node, "servers", token))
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
