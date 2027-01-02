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
from core.services import user_servers, owned, server_choices, new_account
from utils.store import links, save_link, dump, expiry, LINKS, EXPIRY
from utils.ui import *
from utils import emoji

@app_commands.command(description="List your servers")
async def servers(i: discord.Interaction):
    await i.response.defer(ephemeral=True)
    items = await user_servers(i.user.id)
    text = "\n".join(f"`{s['identifier']}` **{s['name']}** (ID {s['id']})"
                     + (" [suspended]" if s.get("suspended") else "") for s in items)
    await reply(i, text[:2000] or "You have no servers yet.")

@app_commands.command(description="Server status and usage")
@app_commands.autocomplete(server=server_choices)
async def status(i: discord.Interaction, server: str):
    await i.response.defer(ephemeral=True)
    s = await owned(i, server)
    a = (await api("GET", f"client/servers/{server}/resources", CLIENT_KEY))["attributes"]
    r = a["resources"]
    state = a["current_state"]
    colour = {"running": GREEN, "offline": RED}.get(state, AMBER)
    ram, disk = r["memory_bytes"] / 1048576, r["disk_bytes"] / 1048576
    lim = s["limits"]
    mark = emoji.get({"running": "online", "offline": "offline"}.get(state, "starting"))
    text = (f"{mark} Status: **{state.title()}**\n\n"
            f"{emoji.get('cpu')} **CPU:** {r['cpu_absolute']:.1f}% of {lim.get('cpu') or 'unlimited'}\n"
            f"{emoji.get('ram')} **Memory:** {ram:.0f} / {lim['memory'] or 'Unlimited'} MB\n{bar(ram, lim['memory'])}\n"
            f"{emoji.get('disk')} **Disk:** {disk:.0f} / {lim['disk'] or 'Unlimited'} MB\n{bar(disk, lim['disk'])}")
    await i.followup.send(view=card(s["name"], text, colour, "status"), ephemeral=True)

@app_commands.checks.cooldown(1, 10)
@app_commands.command(description="Start, stop, restart or kill your server")
@app_commands.autocomplete(server=server_choices)
async def power(i: discord.Interaction, server: str,
                action: Literal["start", "stop", "restart", "kill"]):
    await i.response.defer(ephemeral=True)
    s = await owned(i, server)
    if action == "kill" and not await confirm(i, f"Force kill **{s['name']}**? Unsaved data can be lost."):
        return
    await api("POST", f"client/servers/{server}/power", CLIENT_KEY, json={"signal": action})
    await reply(i, f"Sent `{action}`.", name=action)

@app_commands.checks.cooldown(1, 10)
@app_commands.command(description="Run a console command on your server")
@app_commands.autocomplete(server=server_choices)
async def console(i: discord.Interaction, server: str, command: str):
    await i.response.defer(ephemeral=True)
    await owned(i, server)
    data = await api("GET", f"client/servers/{server}/resources", CLIENT_KEY)
    if data["attributes"]["current_state"] == "offline":
        raise PanelError("Your server is offline. Start it with /power first.")
    await api("POST", f"client/servers/{server}/command", CLIENT_KEY, json={"command": command})
    await reply(i, "Command sent.")

@app_commands.command(description="Show your server's IP and port")
@app_commands.autocomplete(server=server_choices)
async def ip(i: discord.Interaction, server: str):
    await i.response.defer(ephemeral=True)
    await owned(i, server)
    a = (await api("GET", f"client/servers/{server}", CLIENT_KEY))["attributes"]
    lines = [f"`{x['attributes']['ip_alias'] or x['attributes']['ip']}:{x['attributes']['port']}`"
             + (" (main)" if x["attributes"]["is_default"] else "")
             for x in a["relationships"]["allocations"]["data"]]
    await reply(i, "\n".join(lines) or "No address assigned.")

@app_commands.command(description="List your server's backups")
@app_commands.autocomplete(server=server_choices)
async def backups(i: discord.Interaction, server: str):
    await i.response.defer(ephemeral=True)
    await owned(i, server)
    data = (await api("GET", f"client/servers/{server}/backups", CLIENT_KEY))["data"]
    lines = []
    for b in (x["attributes"] for x in data):
        state = "in progress" if not b["completed_at"] else "ok" if b["is_successful"] else "failed"
        lines.append(f"**{b['name']}**: {b['bytes'] / 1048576:.0f} MB, {state}")
    await reply(i, "\n".join(lines)[:2000] or "No backups yet.", "Backups")

@app_commands.checks.cooldown(1, 10)
@app_commands.command(description="Create a backup of your server")
@app_commands.autocomplete(server=server_choices)
async def backup(i: discord.Interaction, server: str):
    await i.response.defer(ephemeral=True)
    await owned(i, server)
    await api("POST", f"client/servers/{server}/backups", CLIENT_KEY)
    await reply(i, "Backup started. Check it with /backups.", "Backup")

@app_commands.checks.cooldown(1, 10)
@app_commands.command(description="Rename your server")
@app_commands.autocomplete(server=server_choices)
async def rename(i: discord.Interaction, server: str, new_name: app_commands.Range[str, 1, 100]):
    await i.response.defer(ephemeral=True)
    await owned(i, server)
    await api("POST", f"client/servers/{server}/settings/rename", CLIENT_KEY, json={"name": new_name})
    await reply(i, "Server renamed.")

@app_commands.checks.cooldown(1, 10)
@app_commands.command(description="Reinstall your server (files may be changed or lost)")
@app_commands.autocomplete(server=server_choices)
async def reinstall(i: discord.Interaction, server: str):
    await i.response.defer(ephemeral=True)
    s = await owned(i, server)
    if not await confirm(i, f"Reinstall **{s['name']}**? Files may be changed or lost."):
        return
    await api("POST", f"client/servers/{server}/settings/reinstall", CLIENT_KEY)
    await reply(i, "Reinstall started.")



async def setup(bot):
    for command in (servers, status, power, console, ip, backups, backup, rename, reinstall,):
        bot.tree.add_command(command)
