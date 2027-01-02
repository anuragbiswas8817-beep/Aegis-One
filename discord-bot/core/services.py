# ╔══════════════════════════════════════════════════════════════════╗
# ║                 F E A T H E R   M A N A G E R                    ║
# ║            © 2026 TigerX Devs — All Rights Reserved              ║
# ║   discord  ──  https://discord.gg/C8qEjd9aCJ                     ║
# ║   youtube  ──  https://youtube.com/@TigerXDevs                   ║
# ║   github   ──  https://github.com/TigerXDev                      ║
# ║   Adapted for the AegisOne panel API (/api/admin/*,            ║
# ║   /api/user/servers/{uuidShort}/*)                              ║
# ╚══════════════════════════════════════════════════════════════════╝

import json
import secrets
from discord import app_commands
from config import NODE_ID
from core.panel import api, PanelError
from utils.store import links, save_link, panel_id, panel_uuid

def _is_suspended(row):
    return row.get("suspended") in (1, "1", True) or row.get("status") == "suspended"

def normalize_server(row):
    """Flat panel server row -> the shape the cogs expect."""
    return {
        "id": row["id"], "name": row["name"],
        "identifier": row.get("uuidShort") or row.get("uuid_short") or str(row["id"]),
        "uuid": row.get("uuid"),
        "uuid_short": row.get("uuidShort") or row.get("uuid_short"),
        "user": row.get("owner_id"),
        "suspended": _is_suspended(row), "status": row.get("status"),
        "limits": {"memory": row.get("memory", 0), "disk": row.get("disk", 0),
                   "cpu": row.get("cpu", 0), "swap": row.get("swap", 0),
                   "io": row.get("io", 0), "threads": row.get("threads")},
        "allocation": row.get("allocation_id"),
        "allocations": row.get("allocation") if isinstance(row.get("allocation"), dict) else None,
        "node": row.get("node") if isinstance(row.get("node"), dict) else None,
    }

async def find_egg(spell_id):
    # AegisOne spells replace Pterodactyl eggs; variables are a separate call.
    spell = (await api("GET", f"admin/spells/{spell_id}"))["spell"]
    variables = (await api("GET", f"admin/spells/{spell_id}/variables")).get("variables") or []
    images = spell.get("docker_images")
    if isinstance(images, str):
        try:
            images = json.loads(images)
        except ValueError:
            images = None
    default_image = spell.get("default_docker_image")
    if isinstance(images, dict):
        image = default_image if default_image in images.values() else next(iter(images.values()), None)
    elif isinstance(images, list) and images:
        image = default_image if default_image in images else images[0]
    else:
        image = default_image
    return {"startup": spell.get("startup", ""), "docker_image": image or "",
            "variables": [{"env_variable": v.get("env_variable"), "default_value": v.get("default_value", "")}
                          for v in variables if v.get("env_variable")]}

async def user_servers(discord_id):
    pid = panel_id(discord_id)
    if pid is None:
        raise PanelError("No panel account linked. Ask staff to link you.")
    servers, page = [], 1
    while True:
        data = await api("GET", f"admin/servers?owner_id={pid}&limit=100&page={page}")
        servers += data.get("servers") or []
        if page >= (data.get("pagination") or {}).get("total_pages", 1):
            break
        page += 1
    return [normalize_server(s) for s in servers]

async def panel_user(discord_id):
    """The linked panel user row ({id, uuid, username, email, ...})."""
    uuid = panel_uuid(discord_id)
    pid = panel_id(discord_id)
    if pid is None:
        raise PanelError("No panel account linked. Ask staff to link you.")
    if not uuid:  # legacy link without a UUID: resolve it once and store it
        user = await user_by_id(pid)
        uuid = user.get("uuid")
        if uuid:
            save_link(discord_id, pid, uuid)
        return user
    return (await api("GET", f"admin/users/{uuid}"))["user"]

async def user_by_id(pid):
    rows = (await api("GET", f"admin/users?user_id={int(pid)}&limit=1")).get("users") or []
    if not rows:
        raise PanelError(f"No panel user has ID {pid}.")
    return rows[0]

async def owned(i, identifier):
    for s in await user_servers(i.user.id):
        if identifier in (s["uuid_short"], s["uuid"], str(s["id"])):
            if s.get("suspended"):
                raise PanelError("That server is suspended. Contact staff.")
            return s
    raise PanelError("That server isn't yours.")

async def server_choices(i, current):
    try:
        servers = await user_servers(i.user.id)
    except Exception:
        return []
    return [app_commands.Choice(name=f"{s['name']} ({s['identifier']})"[:100], value=s["identifier"])
            for s in servers if current.lower() in s["name"].lower()][:25]

async def _free_allocation(node_id):
    rows = (await api("GET", f"admin/allocations?node_id={node_id}&not_used=true&limit=1")).get("allocations") or []
    return rows[0] if rows else None

async def pick_placement():
    """(node_id, allocation_id) for a new server: NODE_ID if set, else the
    first node (in list order) that still has a free allocation."""
    if NODE_ID:
        free = await _free_allocation(NODE_ID)
        if not free:
            raise PanelError(f"Node {NODE_ID} has no free address left. Set NODE_ID=0 or add allocations in the panel.")
        return NODE_ID, free["id"]
    nodes = (await api("GET", "admin/nodes?limit=100")).get("nodes") or []
    for node in nodes:
        if node.get("maintenance_mode") in (1, "1", True):
            continue
        free = await _free_allocation(node["id"])
        if free:
            return node["id"], free["id"]
    raise PanelError("No node has a free address. Add allocations to a node in the panel first.")

async def new_account(member, email):
    base = "".join(c for c in member.name.lower() if c.isascii() and c.isalnum())[:20] or "user"
    username = f"{base}{secrets.token_hex(2)}"
    password = secrets.token_urlsafe(12)
    created = await api("PUT", "admin/users", json={
        "email": email, "username": username, "first_name": username,
        "last_name": "Customer", "password": password})
    user = {"id": created["user_id"], "uuid": created.get("uuid"),
            "username": username, "email": email}
    save_link(member.id, user["id"], user["uuid"])
    return user, password
