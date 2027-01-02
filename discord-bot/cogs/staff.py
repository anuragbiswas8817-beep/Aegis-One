# ╔══════════════════════════════════════════════════════════════════╗
# ║                 F E A T H E R   M A N A G E R                    ║
# ║            © 2026 TigerX Devs — All Rights Reserved              ║
# ║   discord  ──  https://discord.gg/C8qEjd9aCJ                     ║
# ║   youtube  ──  https://youtube.com/@TigerXDevs                   ║
# ║   github   ──  https://github.com/TigerXDev                      ║
# ╚══════════════════════════════════════════════════════════════════╝

import secrets, time
from typing import Literal
import discord
from discord import app_commands
from config import *
from core.panel import api, PanelError
from core.services import find_egg, user_servers, owned, server_choices, new_account
from utils.store import links, save_link, dump, expiry, LINKS, EXPIRY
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
    env = {v["attributes"]["env_variable"]: v["attributes"]["default_value"]
           for v in egg["relationships"]["variables"]["data"]}
    account = password = None
    if str(member.id) not in links:
        account, password = await new_account(member, email)
    try:
        s = (await api("POST", "application/servers", json={
            "name": name, "user": links[str(member.id)], "egg": EGGS[software],
            "docker_image": egg["docker_image"], "startup": egg["startup"], "environment": env,
            "limits": {**PLANS[plan], "swap": 0, "io": 500},
            "feature_limits": {"databases": 1, "allocations": 1, "backups": 2},
            "deploy": {"locations": [LOCATION], "dedicated_ip": False, "port_range": []},
        }))["attributes"]
    except Exception:
        if account:  # the account exists, so the customer still needs the login
            await dm(member, f"Your {BRAND} account", login_text(account, password))
        raise
    expiry[str(s["id"])] = {"until": time.time() + days * 86400, "owner": member.id, "suspended": False}
    dump(EXPIRY, expiry)
    text = f"**Server:** {s['name']}\n**ID:** `{s['identifier']}`\n**Plan:** {plan}\n**Software:** {software}\n"
    try:
        full = await api("GET", f"application/servers/{s['id']}?include=allocations")
        for al in full["attributes"]["relationships"]["allocations"]["data"]:
            al = al["attributes"]
            if al["id"] == s["allocation"]:
                text += f"**Address:** `{al['alias'] or al['ip']}:{al['port']}`\n"
    except (PanelError, KeyError):
        pass  # the address is optional; /ip shows it too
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
                     action: Literal["suspend", "unsuspend"]):
    await i.response.defer(ephemeral=True)
    await api("POST", f"application/servers/{server_id}/{action}")
    text = f"Done: {action} on server {server_id}."
    entry = expiry.get(str(server_id))
    if action == "unsuspend" and entry and entry["until"] <= time.time():
        text += "\nThis server is expired and won't be auto-suspended again. Use /renew."
    await reply(i, text)

@app_commands.command(description="[Staff] Permanently delete a server")
@is_admin()
async def deleteserver(i: discord.Interaction, server_id: int):
    await i.response.defer(ephemeral=True)
    s = (await api("GET", f"application/servers/{server_id}"))["attributes"]
    if not await confirm(i, f"Permanently delete **{s['name']}** (ID {server_id}) and its files?"):
        return
    await api("DELETE", f"application/servers/{server_id}")
    if expiry.pop(str(server_id), None):
        dump(EXPIRY, expiry)
    await reply(i, f"Deleted **{s['name']}**.")

@app_commands.command(description="[Staff] List all servers on the panel")
@is_admin()
async def allservers(i: discord.Interaction, page: app_commands.Range[int, 1] = 1):
    await i.response.defer(ephemeral=True)
    data = await api("GET", f"application/servers?per_page=20&page={page}")
    lines = [f"ID {s['attributes']['id']}: {s['attributes']['name'][:60]}" for s in data["data"]]
    total = data["meta"]["pagination"]["total_pages"]
    await reply(i, "\n".join(lines + [f"Page {page}/{total}"])[:2000])

@app_commands.command(description="[Staff] Show node capacity")
@is_admin()
async def nodes(i: discord.Interaction):
    await i.response.defer(ephemeral=True)
    data = (await api("GET", "application/nodes"))["data"]
    lines = []
    for n in (x["attributes"] for x in data):
        used = n["allocated_resources"]
        lines.append(f"**{n['name']}**: RAM {used['memory']}/{n['memory']} MB, "
                     f"disk {used['disk']}/{n['disk']} MB")
    await reply(i, "\n".join(lines)[:2000] or "No nodes.")

@app_commands.command(description="[Staff] Change a server's plan")
@is_admin()
async def setplan(i: discord.Interaction, server_id: int, plan: Literal["dirt", "iron", "diamond"]):
    await i.response.defer(ephemeral=True)
    s = (await api("GET", f"application/servers/{server_id}"))["attributes"]
    await api("PATCH", f"application/servers/{server_id}/build", json={
        "allocation": s["allocation"],
        "limits": {**PLANS[plan], "swap": s["limits"]["swap"], "io": s["limits"]["io"],
                   "threads": s["limits"].get("threads")},
        "feature_limits": s["feature_limits"],
    })
    await reply(i, f"**{s['name']}** is now on {plan}. Restart it to apply.")



async def setup(bot):
    for command in (createserver, suspension, deleteserver, allservers, nodes, setplan,):
        bot.tree.add_command(command)
