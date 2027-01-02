# ╔══════════════════════════════════════════════════════════════════╗
# ║                 F E A T H E R   M A N A G E R                    ║
# ║            © 2026 TigerX Devs — All Rights Reserved              ║
# ║   discord  ──  https://discord.gg/C8qEjd9aCJ                     ║
# ║   youtube  ──  https://youtube.com/@TigerXDevs                   ║
# ║   github   ──  https://github.com/TigerXDev                      ║
# ╚══════════════════════════════════════════════════════════════════╝

import importlib
import os
import discord
from discord import app_commands
from config import BRAND, LOG_CHANNEL
from core import panel
from core.panel import PanelError
from utils import emoji
from utils.ui import card, RED

COGS = ("general", "account", "server", "staff", "billing", "tickets", "extras", "manage", "monitor", "prefix")

class Bot(discord.Client):
    def __init__(self):
        intents = discord.Intents.default()
        intents.message_content = True  # needed for prefix commands
        super().__init__(intents=intents, activity=discord.Activity(
            type=discord.ActivityType.watching, name=f"{BRAND} servers | /help"))
        self.tree = app_commands.CommandTree(self)

    async def setup_hook(self):
        await emoji.sync(self)
        for name in COGS:
            await importlib.import_module(f"cogs.{name}").setup(self)
        synced = await self.tree.sync()
        print(f"Synced {len(synced)} slash commands: " + ", ".join(sorted(c.name for c in synced)))

    async def close(self):
        if panel.session:
            await panel.session.close()
        await super().close()

bot = Bot()

LOGGED = {"testmail", "verification", "verify", "renew", "register", "resetpassword", "power", "console", "backup", "rename", "reinstall", "link", "unlink", "createuser",
          "createserver", "suspension", "deleteserver", "setplan",
          "livestatus", "nodestatus", "stopstatus"}

@bot.event
async def on_app_command_completion(i, command):
    channel = bot.get_channel(LOG_CHANNEL)
    if channel and command.name in LOGGED:
        # arguments are left out on purpose: they can hold emails or console passwords
        try:
            await channel.send(view=card("Command log", f"{i.user.mention} used `/{command.name}`"),
                               allowed_mentions=discord.AllowedMentions.none())
        except discord.HTTPException:
            print("Could not write to the log channel")

@bot.tree.error
async def on_error(i: discord.Interaction, error: app_commands.AppCommandError):
    original = getattr(error, "original", error)
    if isinstance(error, app_commands.CommandOnCooldown):
        text = f"Please wait {error.retry_after:.0f} seconds and try again."
    elif isinstance(error, app_commands.CheckFailure):
        text = "Staff only."
    elif isinstance(original, PanelError):
        text = str(original)
    else:
        print(repr(original))
        text = "Something went wrong. Staff can check the bot console."
    send = i.followup.send if i.response.is_done() else i.response.send_message
    await send(view=card("Request failed", text, RED), ephemeral=True)

if __name__ == "__main__":
    print("=" * 40 + "\n   FEATHER MANAGER | TIGERX DEVS\n" + "=" * 40)
    bot.run(os.environ["DISCORD_TOKEN"])
