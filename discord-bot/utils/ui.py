# ╔══════════════════════════════════════════════════════════════════╗
# ║                 F E A T H E R   M A N A G E R                    ║
# ║            © 2026 TigerX Devs — All Rights Reserved              ║
# ║   discord  ──  https://discord.gg/C8qEjd9aCJ                     ║
# ║   youtube  ──  https://youtube.com/@TigerXDevs                   ║
# ║   github   ──  https://github.com/TigerXDev                      ║
# ╚══════════════════════════════════════════════════════════════════╝

import discord
from discord import app_commands
from config import ADMINS, BRAND, PANEL
from utils import emoji

BLUE, GREEN, RED, AMBER = 0x3B82F6, 0x22C55E, 0xEF4444, 0xF59E0B

ICONS = {GREEN: "success", RED: "error", AMBER: "warning", BLUE: "info"}

TITLES = (("backup", "backup"), ("command", "info"), ("expir", "time"), ("renew", "time"), ("account", "user"),
          ("login", "user"), ("welcome", "user"), ("password", "user"), ("buy", "cart"),
          ("order", "ticket"), ("ticket", "ticket"), ("deliver", "server"), ("server is ready", "server"))

def icon(title, color):
    name = next((n for key, n in TITLES if key in title.lower()), ICONS.get(color, "info"))
    return emoji.get(name)

def box(title, text="", color=BLUE, *rows, name=""):
    c = discord.ui.Container(accent_color=color)
    c.add_item(discord.ui.TextDisplay(f"### {emoji.get(name) or icon(title, color)} {title[:200]}"))
    c.add_item(discord.ui.Separator())
    if text:
        c.add_item(discord.ui.TextDisplay(text[:3600]))
    for row in rows:
        c.add_item(row)
    c.add_item(discord.ui.Separator())
    c.add_item(discord.ui.TextDisplay(f"-# Feather Manager | {BRAND}"))
    return c

def card(title, text="", color=BLUE, name=""):
    view = discord.ui.LayoutView(timeout=None)
    view.add_item(box(title, text, color, name=name))
    return view

def reply(i, text, title="Feather Manager", color=BLUE, name=""):
    name = name or getattr(getattr(i, "command", None), "name", "")
    return i.followup.send(view=card(title, text, color, name), ephemeral=True)

class Confirm(discord.ui.LayoutView):
    def __init__(self, user_id, warning):
        super().__init__(timeout=30)
        self.user_id, self.ok = user_id, False
        yes = discord.ui.Button(label="Confirm", style=discord.ButtonStyle.danger, emoji=emoji.get("confirm") or None)
        no = discord.ui.Button(label="Cancel", style=discord.ButtonStyle.secondary, emoji=emoji.get("cancel") or None)
        yes.callback, no.callback = self.yes, self.no
        self.add_item(box("Please confirm", warning, AMBER, discord.ui.ActionRow(yes, no)))

    async def interaction_check(self, i):
        return i.user.id == self.user_id

    async def yes(self, i):
        self.ok = True
        await i.response.edit_message(view=card("Confirmed", "Working on it.", GREEN))
        self.stop()

    async def no(self, i):
        await i.response.edit_message(view=card("Cancelled", "Nothing will change."))
        self.stop()

async def confirm(i, warning):
    view = Confirm(i.user.id, warning)
    await i.followup.send(view=view, ephemeral=True)
    await view.wait()
    if not view.ok:
        await reply(i, "No changes were made.", "Cancelled")
    return view.ok

def bar(used, limit):
    if not limit:
        return "Unlimited"
    filled = min(10, round(used / limit * 10))
    return f"`{'█' * filled}{'░' * (10 - filled)}` {used / limit * 100:.0f}%"

def is_admin():
    return app_commands.check(lambda i: i.user.id in ADMINS)

async def dm(member, title, text):
    try:
        await member.send(view=card(title, text, GREEN))
        return True
    except discord.HTTPException:
        return False

def login_text(u, password):
    return (f"**Panel:** {PANEL}\n**Username:** `{u['username']}`\n**Email:** {u['email']}\n"
            f"**Password:** ||{password}||\nPlease change your password after logging in.")
