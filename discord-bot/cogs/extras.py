# ╔══════════════════════════════════════════════════════════════════╗
# ║                 F E A T H E R   M A N A G E R                    ║
# ║            © 2026 TigerX Devs — All Rights Reserved              ║
# ║   discord  ──  https://discord.gg/C8qEjd9aCJ                     ║
# ║   youtube  ──  https://youtube.com/@TigerXDevs                   ║
# ║   github   ──  https://github.com/TigerXDev                      ║
# ║   Adapted for the AegisOne panel API (/api/admin/*,            ║
# ║   /api/user/servers/{uuidShort}/*)                              ║
# ╚══════════════════════════════════════════════════════════════════╝

import importlib

import re, time
import discord
from discord import app_commands
from config import PLANS, CLIENT_KEY
from core.panel import api, PanelError
from core.services import owned, server_choices
from utils.store import expiry
from utils.ui import *

async def tail(uuid_short, lines=25, limit=3000):
    """Last lines of the Minecraft log, safe to put in a code block."""
    try:
        text = await api("GET", f"user/servers/{uuid_short}/file?file=%2Flogs%2Flatest.log",
                         CLIENT_KEY, raw=True)
    except PanelError as error:
        raise PanelError(f"Couldn't read logs/latest.log. Has the server started yet? ({error})")
    text = re.sub(r"\x1b\[[0-9;]*m", "", text).replace("```", "ˋˋˋ")
    return "\n".join(text.rstrip().splitlines()[-lines:])[-limit:] or "The log is empty."

@app_commands.command(description="Show the latest console output")
@app_commands.checks.cooldown(1, 5)
@app_commands.autocomplete(server=server_choices)
async def logs(i: discord.Interaction, server: str):
    await i.response.defer(ephemeral=True)
    s = await owned(i, server)
    await reply(i, f"```\n{await tail(s['uuid_short'])}\n```", f"Console: {s['name']}", name="logs")

@app_commands.command(description="See the hosting plans")
async def plans(i: discord.Interaction):
    await i.response.defer(ephemeral=True)
    text = "\n\n".join(f"**{n.title()}**\n{p['memory'] / 1024:g} GB RAM • {p['cpu']}% CPU • "
                       f"{p['disk'] / 1024:g} GB disk" for n, p in PLANS.items())
    await reply(i, text + "\n\n-# Open a ticket to order. CPU 100% = one core.", "Hosting plans", name="plans")

@app_commands.command(description="[Staff] Business overview")
@is_admin()
async def stats(i: discord.Interaction):
    await i.response.defer(ephemeral=True)
    meta = (await api("GET", "admin/servers?limit=1"))["pagination"]
    now = time.time()
    active = [(sid, e) for sid, e in expiry.items() if not e["suspended"]]
    soon = sorted((e["until"], sid) for sid, e in active if e["until"] - now < 7 * 86400)
    lines = "\n".join(f"Server `{sid}`: <t:{int(t)}:R>" for t, sid in soon[:10]) or "None"
    await reply(i, f"**Servers on panel:** {meta['total_records']}\n**Tracked and active:** {len(active)}\n"
                   f"**Suspended for expiry:** {len(expiry) - len(active)}\n\n"
                   f"**Expiring within 7 days**\n{lines}", "Overview", name="stats")

async def setup(bot):
    for command in (logs, plans, stats):
        bot.tree.add_command(command)
