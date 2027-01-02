# ╔══════════════════════════════════════════════════════════════════╗
# ║                 F E A T H E R   M A N A G E R                    ║
# ║            © 2026 TigerX Devs — All Rights Reserved              ║
# ║   discord  ──  https://discord.gg/C8qEjd9aCJ                     ║
# ║   youtube  ──  https://youtube.com/@TigerXDevs                   ║
# ║   github   ──  https://github.com/TigerXDev                      ║
# ╚══════════════════════════════════════════════════════════════════╝

import asyncio
import discord
from discord import app_commands
from config import STAFF_ROLE, TICKET_CATEGORY, ADMINS, BRAND
from utils.ui import *
from utils import emoji

def is_staff(member):
    return member.id in ADMINS or any(r.id == STAFF_ROLE for r in member.roles)

LOCKS = {}

class SafeView(discord.ui.LayoutView):
    async def on_error(self, i, error, item):
        print(repr(error))
        send = i.followup.send if i.response.is_done() else i.response.send_message
        await send("That didn't work. Staff need to check my permissions.", ephemeral=True)

class CloseView(SafeView):
    def __init__(self, title="Ticket", text=""):
        super().__init__(timeout=None)
        button = discord.ui.Button(label="Close ticket", style=discord.ButtonStyle.danger, custom_id="fm:close", emoji=emoji.get("error") or None)
        button.callback = self.close
        self.add_item(box(title, text, BLUE, discord.ui.ActionRow(button)))

    async def close(self, i):
        if not is_staff(i.user):
            return await i.response.send_message("Only staff can close tickets.", ephemeral=True)
        await i.response.send_message("Closing this ticket.")
        await i.channel.delete()

async def open_ticket(i, kind):
    async with LOCKS.setdefault(i.user.id, asyncio.Lock()):  # no double-click duplicates
        await make_ticket(i, kind)

async def make_ticket(i, kind):
    await i.response.defer(ephemeral=True)
    marker = f"ticket:{i.user.id}"
    old = discord.utils.get(i.guild.text_channels, topic=marker)
    if old:
        return await reply(i, f"You already have a ticket: {old.mention}")
    see = discord.PermissionOverwrite(view_channel=True, send_messages=True, read_message_history=True)
    perms = {i.guild.default_role: discord.PermissionOverwrite(view_channel=False),
             i.user: see, i.guild.me: see}
    role = i.guild.get_role(STAFF_ROLE)
    if role:
        perms[role] = see
    try:
        channel = await i.guild.create_text_channel(
            f"{kind}-{i.user.name}"[:90], topic=marker, overwrites=perms,
            category=i.guild.get_channel(TICKET_CATEGORY))
    except discord.HTTPException:
        return await reply(i, "I couldn't create the ticket. Staff need to check my permissions.", color=RED)
    label, text = CATEGORIES[kind][0], CATEGORIES[kind][4]
    await channel.send(view=CloseView(f"{label} ticket", f"{i.user.mention} {text}"))
    await reply(i, f"Ticket opened: {channel.mention}")

# value: (label, custom emoji name, fallback emoji, panel text, first message in the ticket)
CATEGORIES = {
    "node": (f"{BRAND}", "headset", "🎧",
             "Fast, secure and reliable cloud support. Open a ticket for help with hosting, services or technical issues.",
             "Tell us which server has the problem and what happens."),
    "reward": ("Claim Reward", "gift", "🎁", f"Open a ticket to claim your reward from {BRAND}.",
               "Tell us which reward you are claiming and send your proof."),
    "paid": ("Paid", "cart", "🛒", "Open a ticket to purchase.",
             "Tell us the plan you want and your email."),
    "general": ("General Support", "ticket", "🎫",
                "Open a ticket for help, questions or any general assistance.", "How can we help you?"),
}

def mark(name, fallback):
    return emoji.get(name) or fallback

class PanelView(SafeView):
    def __init__(self):
        super().__init__(timeout=None)
        intro = "\n\n".join(f"{mark(icon, alt)} **{label}** – {text}"
                             for label, icon, alt, text, _ in CATEGORIES.values())
        arrow = mark("arrow", "↳")
        rules = (f"**Ticket Rules:**\n{arrow} Be polite and provide all necessary info.\n"
                 f"{arrow} Only open a ticket for its intended purpose.")
        box_ = discord.ui.Container(accent_color=0xFF4500)
        box_.add_item(discord.ui.TextDisplay(f"### Feather Support\n{intro}\n\n{rules}"))
        self.add_item(box_)
        self.pick = discord.ui.Select(custom_id="fm:category", placeholder="Select a category to open a ticket...",
                                      options=[discord.SelectOption(label=c[0], value=key, emoji=mark(c[1], c[2]))
                                               for key, c in CATEGORIES.items() if key != "node"])  # "node" is intro text only
        self.pick.callback = self.choose
        self.add_item(discord.ui.ActionRow(self.pick))

    async def choose(self, i):
        await open_ticket(i, self.pick.values[0])
        try:  # clear the menu so the same category can be picked again
            await i.message.edit(view=PanelView())
        except discord.HTTPException:
            pass

@app_commands.command(description="[Staff] Post the ticket panel in this channel")
@app_commands.guild_only()
@is_admin()
async def ticketpanel(i: discord.Interaction):
    await i.channel.send(view=PanelView())
    await i.response.send_message("Panel posted.", ephemeral=True)

async def setup(bot):
    bot.add_view(PanelView())
    bot.add_view(CloseView())
    bot.tree.add_command(ticketpanel)
