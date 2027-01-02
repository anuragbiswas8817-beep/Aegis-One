# ╔══════════════════════════════════════════════════════════════════╗
# ║                 F E A T H E R   M A N A G E R                    ║
# ║            © 2026 TigerX Devs — All Rights Reserved              ║
# ║   discord  ──  https://discord.gg/C8qEjd9aCJ                     ║
# ║   youtube  ──  https://youtube.com/@TigerXDevs                   ║
# ║   github   ──  https://github.com/TigerXDev                      ║
# ║   Adapted for the AegisOne panel API (/api/admin/*,            ║
# ║   /api/user/servers/{uuidShort}/*)                              ║
# ╚══════════════════════════════════════════════════════════════════╝

import secrets, time
from typing import Literal
import discord
from discord import app_commands
from config import *
from core.panel import api, PanelError
from core.services import find_egg, user_servers, owned, server_choices, new_account, pick_placement, normalize_server
from utils.store import links, save_link, dump, expiry, LINKS, EXPIRY, panel_id
from utils.ui import *
from utils import mail
from utils.mail import day

@app_commands.command(description="[Staff] Create a Minecraft server for a linked member")
@is_admin()
async def createserver(i: discord.Interaction, member: discord.User, name: str,
                       plan: Literal["dirt", "iron", "diamond"],
                       email: str = None, days: app_commands.Range[int, 1, 365] = 30,
                       software: Literal["paper", "forge", "vanilla", "bungeecord", "sponge",
                                         "lavalink", "nodejs", "python"] = "paper"):
    await i.response.defer(ephemeral=True)
    if str(member.id) not in links and not email:
        raise PanelError("This member has no account yet. Run it again with their email.")
    egg = await find_egg(EGGS[software])
    env = {v["env_variable"]: v["default_value"] for v in egg["variables"]}
    account = password = None
    if str(member.id) not in links:
        account, password = await new_account(member, email)
    node_id, allocation_id = await pick_placement()
    try:
        created = await api("PUT", "admin/servers", json={
            "name": name, "owner_id": panel_id(member.id), "node_id": node_id,
            "allocation_id": allocation_id, "realms_id": REALM, "spell_id": EGGS[software],
            "memory": PLANS[plan]["memory"], "cpu": PLANS[plan]["cpu"], "disk": PLANS[plan]["disk"],
            "swap": 0, "io": 500, "startup": egg["startup"], "image": egg["docker_image"],
            "variables": env, "database_limit": 1, "allocation_limit": 1, "backup_limit": 2,
        })
        s = normalize_server(await api("GET", f"admin/servers/{created['server_id']}"))
    except Exception:
        if account:  # the account exists, so the customer still needs the login
            await dm(member, f"Your {BRAND} account", login_text(account, password))
        raise
    expiry[str(s["id"])] = {"until": time.time() + days * 86400, "owner": member.id, "suspended": False}
    dump(EXPIRY, expiry)
    text = f"**Server:** {s['name']}\n**ID:** `{s['identifier']}`\n**Plan:** {plan}\n**Software:** {software}\n"
    if s.get("allocations"):  # the address is optional; /ip shows it too
        al = s["allocations"]
        text += f"**Address:** `{al.get('ip_alias') or al.get('ip')}:{al.get('port')}`\n"
    text += "\n" + (login_text(account, password) if account else f"**Panel:** {PANEL}\nUse your existing login.")
    sent = await dm(member, "Your server is ready", text)
    note = "Details sent by DM." if sent else "Their DMs are closed. Ask them to open DMs and run /resetpassword."
    await mail.notify(member.id, "Your server is ready", [
        ("Server", s["name"]), ("Plan", plan.title()), ("Software", software), ("Server ID", s["identifier"]),
        ("Expires", day(expiry[str(s["id"])]["until"]))])
    await reply(i, f"Created **{s['name']}** (ID {s['id']}). {note}", "Server delivered", GREEN)

@app_commands.command(description="[Staff] Suspend or unsuspend a server")
@is_admin()
async def suspension(i: discord.Interaction, server_id: int,
                     action: Literal["suspend", "unsuspend"], reason: str = None):
    await i.response.defer(ephemeral=True)
    if action == "suspend":
        # The panel requires a moderation reason (min. 3 characters) for suspensions.
        await api("POST", f"admin/servers/{server_id}/suspend",
                  json={"reason": (reason or "Suspended by staff via Discord").strip()})
    else:
        await api("POST", f"admin/servers/{server_id}/unsuspend")
    text = f"Done: {action} on server {server_id}."
    entry = expiry.get(str(server_id))
    if action == "unsuspend" and entry and entry["until"] <= time.time():
        text += "\nThis server is expired and won't be auto-suspended again. Use /renew."
    await reply(i, text)

@app_commands.command(description="[Staff] Permanently delete a server")
@is_admin()
async def deleteserver(i: discord.Interaction, server_id: int):
    await i.response.defer(ephemeral=True)
    s = await api("GET", f"admin/servers/{server_id}")
    if not await confirm(i, f"Permanently delete **{s['name']}** (ID {server_id}) and its files?"):
        return
    await api("DELETE", f"admin/servers/{server_id}/hard")
    if expiry.pop(str(server_id), None):
        dump(EXPIRY, expiry)
    await reply(i, f"Deleted **{s['name']}**.")

@app_commands.command(description="[Staff] List all servers on the panel")
@is_admin()
async def allservers(i: discord.Interaction, page: app_commands.Range[int, 1] = 1):
    await i.response.defer(ephemeral=True)
    data = await api("GET", f"admin/servers?limit=20&page={page}")
    lines = [f"ID {s['id']}: {s['name'][:60]}" for s in data["servers"]]
    total = data["pagination"]["total_pages"]
    await reply(i, "\n".join(lines + [f"Page {page}/{total}"])[:2000])

@app_commands.command(description="[Staff] Show node capacity")
@is_admin()
async def nodes(i: discord.Interaction):
    await i.response.defer(ephemeral=True)
    node_rows = (await api("GET", "admin/nodes?limit=100")).get("nodes") or []
    lines = []
    for n in node_rows:
        total = (await api("GET", f"admin/servers?node_id={n['id']}&limit=1")).get("pagination", {}).get("total_records", "?")
        lines.append(f"**{n['name']}**: RAM capacity {n.get('memory', 0)} MB, "
                     f"disk capacity {n.get('disk', 0)} MB, servers {total}")
    await reply(i, "\n".join(lines)[:2000] or "No nodes.")

@app_commands.command(description="[Staff] Change a server's plan")
@is_admin()
async def setplan(i: discord.Interaction, server_id: int, plan: Literal["dirt", "iron", "diamond"]):
    await i.response.defer(ephemeral=True)
    s = await api("GET", f"admin/servers/{server_id}")
    await api("PATCH", f"admin/servers/{server_id}", json={
        **PLANS[plan], "swap": s.get("swap", 0), "io": s.get("io", 500),
        "threads": s.get("threads")})
    await reply(i, f"**{s['name']}** is now on {plan}. Restart it to apply.")



async def setup(bot):
    for command in (createserver, suspension, deleteserver, allservers, nodes, setplan,):
        bot.tree.add_command(command)
