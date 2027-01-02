# ╔══════════════════════════════════════════════════════════════════╗
# ║                 F E A T H E R   M A N A G E R                    ║
# ║            © 2026 TigerX Devs — All Rights Reserved              ║
# ║   discord  ──  https://discord.gg/C8qEjd9aCJ                     ║
# ║   youtube  ──  https://youtube.com/@TigerXDevs                   ║
# ║   github   ──  https://github.com/TigerXDev                      ║
# ╚══════════════════════════════════════════════════════════════════╝

import secrets
from discord import app_commands
from core.panel import api, PanelError
from utils.store import links, save_link

async def find_egg(egg_id):
    # AegisOne has no nests: eggs are read directly
    return (await api("GET", f"application/eggs/{egg_id}?include=variables"))["attributes"]

async def user_servers(discord_id):
    pid = links.get(str(discord_id))
    if pid is None:
        raise PanelError("No panel account linked. Ask staff to link you.")
    data = await api("GET", f"application/users/{pid}?include=servers")
    return [s["attributes"] for s in data["attributes"]["relationships"]["servers"]["data"]]

async def owned(i, identifier):
    for s in await user_servers(i.user.id):
        if s["identifier"] == identifier:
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

async def new_account(member, email):
    base = "".join(c for c in member.name.lower() if c.isascii() and c.isalnum())[:20] or "user"
    username = f"{base}{secrets.token_hex(2)}"
    password = secrets.token_urlsafe(12)
    u = (await api("POST", "application/users", json={
        "email": email, "username": username, "first_name": username,
        "last_name": "Customer", "password": password}))["attributes"]
    save_link(member.id, u["id"])
    return u, password
