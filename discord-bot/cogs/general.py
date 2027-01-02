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
from config import PREFIX
from core.panel import api, PanelError
from core.services import user_servers, owned, server_choices, new_account
from utils.store import links, save_link, dump, expiry, LINKS, EXPIRY
from utils.ui import *

@app_commands.command(name="help", description="Show all bot commands")
async def help_cmd(i: discord.Interaction):
    cmds = sorted(i.client.tree.get_commands(), key=lambda c: c.name)
    if i.user.id not in ADMINS:
        cmds = [c for c in cmds if not c.description.startswith("[Staff]")]
    groups = {
        "Your server": "manage status power console logs ip backup backups rename reinstall servers",
        "Account": "register verify account resetpassword myexpiry plans",
        "General": "help ping",
    }
    by_name = {c.name: c for c in cmds}
    parts = []
    for title, names in groups.items():
        rows = [f"`/{n}` {by_name.pop(n).description}" for n in names.split() if n in by_name]
        parts.append(f"**{title}**\n" + "\n".join(rows))
    if by_name:  # whatever is left is for staff
        parts.append("**Staff**\n" + " ".join(f"`/{n}`" for n in by_name))
    text = "\n\n".join(parts) + f"\n\n-# Every command also works with {PREFIX}"
    await i.response.send_message(view=card(f"{BRAND}: Commands", text, name="help"), ephemeral=True)

@app_commands.command(description="Check bot and panel response")
async def ping(i: discord.Interaction):
    await i.response.defer(ephemeral=True)
    try:
        await api("GET", "admin/nodes?limit=1")
        panel = "online"
    except Exception:
        panel = "not responding"
    await reply(i, f"Bot: {i.client.latency * 1000:.0f} ms. Panel: {panel}.")



async def setup(bot):
    for command in (help_cmd, ping,):
        bot.tree.add_command(command)
