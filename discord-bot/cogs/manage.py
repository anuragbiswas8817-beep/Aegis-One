# ╔══════════════════════════════════════════════════════════════════╗
# ║                 F E A T H E R   M A N A G E R                    ║
# ║            © 2026 TigerX Devs — All Rights Reserved              ║
# ║   discord  ──  https://discord.gg/C8qEjd9aCJ                     ║
# ║   youtube  ──  https://youtube.com/@TigerXDevs                   ║
# ║   github   ──  https://github.com/TigerXDev                      ║
# ╚══════════════════════════════════════════════════════════════════╝

import importlib

import asyncio, time
import discord
from discord import app_commands
from config import BRAND, PANEL, CLIENT_KEY, PREFIX
from core.panel import api, PanelError
from core.services import user_servers, owned, server_choices
from cogs.server import console, rename, reinstall, backup, backups, ip
from cogs.account import resetpassword
from cogs.extras import logs, tail
from utils import emoji
from utils.store import expiry
from utils.ui import GREEN, RED, AMBER

Style = discord.ButtonStyle

def meter(used, limit):
    if not limit:
        return "`no limit`"
    percent = used / limit * 100
    filled = min(10, round(percent / 10))
    return f"`{'▰' * filled}{'▱' * (10 - filled)}` `{percent:5.1f}%`"

def uptime(ms):
    hours, rest = divmod(int(ms / 1000), 3600)
    return f"{hours // 24}d {hours % 24}h {rest // 60}m"

class Ask(discord.ui.Modal):
    def __init__(self, title, label, command, server, limit):
        super().__init__(title=title)
        self.command, self.server = command, server
        self.box = discord.ui.TextInput(label=label, max_length=limit)
        self.add_item(self.box)

    async def on_submit(self, i):
        await self.command.callback(i, self.server, self.box.value)
        i.client.dispatch("app_command_completion", i, self.command)

    async def on_error(self, i, error):
        await i.client.tree.on_error(i, error)

class Panel(discord.ui.LayoutView):
    def __init__(self, user, avatar, servers, server):
        super().__init__(timeout=600)
        self.user_id, self.avatar, self.servers, self.server = user.id, avatar, servers, server
        self.state, self.live, self.ticks, self.last = "offline", False, 0, 0
        self.chat, self.chat_id = False, 0

    async def interaction_check(self, i):
        if i.user.id != self.user_id:
            await i.response.send_message("This panel isn't yours. Run /manage.", ephemeral=True)
            return False
        return True

    async def on_error(self, i, error, item):
        await i.client.tree.on_error(i, error)

    def button(self, label, icon, handler, style=Style.secondary, disabled=False):
        b = discord.ui.Button(label=label, style=style, disabled=disabled,
                              emoji=emoji.get(icon) or ("💬" if icon == "chatcmd" else None))
        b.callback = handler
        return b

    async def render(self, i):
        """Reads fresh data (and re-checks ownership), then rebuilds the panel."""
        s = await owned(i, self.server)
        info = (await api("GET", f"client/servers/{self.server}", CLIENT_KEY))["attributes"]
        res = (await api("GET", f"client/servers/{self.server}/resources", CLIENT_KEY))["attributes"]
        use, lim = res["resources"], s["limits"]
        self.state = res["current_state"]
        ram, disk = use["memory_bytes"] / 1048576, use["disk_bytes"] / 1048576
        main = next((a["attributes"] for a in info.get("relationships", {}).get("allocations", {}).get("data", [])
                     if a["attributes"]["is_default"]), None)
        address = f"{main['ip_alias'] or main['ip']}:{main['port']}" if main else "not assigned"
        colour = {"running": GREEN, "offline": RED}.get(self.state, AMBER)
        mark = emoji.get({"running": "online", "offline": "offline"}.get(self.state, "starting"))
        until = expiry.get(str(s["id"]), {}).get("until")
        life = f"<t:{int(until)}:D> (<t:{int(until)}:R>)" if until else "No expiration"
        up = f" • up {uptime(use.get('uptime', 0))}" if self.state == "running" else ""

        head = discord.ui.TextDisplay(f"## Managing {s['name']}\n{mark} `{self.state.upper()}`"
                                      f" • {info.get('node', 'node')}{up}\n`{address}`")
        c = discord.ui.Container(accent_color=colour)
        c.add_item(discord.ui.Section(head, accessory=discord.ui.Thumbnail(self.avatar)))
        c.add_item(discord.ui.Separator())
        c.add_item(discord.ui.TextDisplay(
            f"**ALLOCATION**\n{emoji.get('ram')} `{lim['memory'] or '∞'} MB` RAM\n"
            f"{emoji.get('cpu')} `{lim.get('cpu') or '∞'}%` CPU\n"
            f"{emoji.get('disk')} `{lim['disk'] or '∞'} MB` disk"))
        c.add_item(discord.ui.TextDisplay(
            f"**RIGHT NOW**\nCPU {meter(use['cpu_absolute'], lim.get('cpu'))}\n"
            f"RAM {meter(ram, lim['memory'])} {ram:.0f} MB\n"
            f"Disk {meter(disk, lim['disk'])} {disk:.0f} MB"))
        c.add_item(discord.ui.TextDisplay(f"**LIFETIME**\n{emoji.get('time')} {life}\n`#{s['id']}` `{self.server}`"))
        c.add_item(discord.ui.Separator())

        running, off = self.state == "running", self.state == "offline"
        rows = [
            [self.button("Start", "start", self.power("start"), Style.success, not off),
             self.button("Stop", "stop", self.power("stop"), disabled=off),
             self.button("Restart", "restart", self.power("restart"), Style.primary, off),
             self.button("Kill", "kill", self.power("kill"), Style.danger, off)],
            [self.button("Console", "console", self.ask_console, disabled=off),
             self.button("Chat CMD: on" if self.chat else "Chat CMD", "chatcmd", self.chat_mode,
                         Style.success if self.chat else Style.primary, off and not self.chat),
             self.button("Logs", "logs", self.run(logs)),
             self.button("Address", "ip", self.run(ip))],
            [self.button("Backup", "backup", self.run(backup)),
             self.button("Backups", "backups", self.run(backups)),
             self.button("Rename", "rename", self.ask_rename),
             self.button("Password", "resetpassword", self.password),
             self.button("Reinstall", "reinstall", self.run(reinstall), Style.danger)],
            [self.button("Refresh", "restart", self.refresh, Style.primary),
             self.button("Live: on" if self.live else "Live: off", "status", self.toggle,
                         Style.success if self.live else Style.secondary),
             self.button("Close", "cancel", self.close, Style.danger),
             discord.ui.Button(label="Open panel", url=f"{PANEL}/server/{self.server}")],
        ]
        for row in rows:
            c.add_item(discord.ui.ActionRow(*row))
        if len(self.servers) > 1:
            pick = discord.ui.Select(placeholder="Switch server", options=[
                discord.SelectOption(label=x["name"][:100], value=x["identifier"],
                                     default=x["identifier"] == self.server) for x in self.servers[:25]])

            async def switch(i):
                await i.response.defer()
                self.server = pick.values[0]
                self.chat = False  # never send commands to a different server by surprise
                await self.update(i)

            pick.callback = switch
            c.add_item(discord.ui.ActionRow(pick))
        live = " • LIVE" if self.live else ""
        c.add_item(discord.ui.TextDisplay(f"-# {BRAND} • Feather Manager • updated <t:{int(time.time())}:R>{live}"))
        self.clear_items()
        self.add_item(c)

    async def update(self, i):
        await self.render(i)
        await i.edit_original_response(view=self)

    def too_fast(self):
        if time.time() - self.last < 3:
            raise PanelError("Slow down a little and try again.")
        self.last = time.time()

    def run(self, command):
        async def handler(i):
            self.too_fast()
            await command.callback(i, self.server)  # the command answers the click itself
            i.client.dispatch("app_command_completion", i, command)
        return handler

    def power(self, action):
        async def handler(i):
            from cogs.server import power
            self.too_fast()
            await power.callback(i, self.server, action)
            i.client.dispatch("app_command_completion", i, power)
            await asyncio.sleep(3)
            await self.update(i)
        return handler

    async def password(self, i):
        self.too_fast()
        await resetpassword.callback(i)

    async def chat_mode(self, i):
        if self.chat:  # second click turns it off
            self.chat = False
            await i.response.defer()
            return await self.update(i)
        if not i.guild:
            raise PanelError("Chat CMD works in a server channel, not in DMs.")
        if not i.app_permissions.manage_messages:
            raise PanelError("I need the Manage Messages permission in this channel.")
        await i.response.defer()
        server = self.server
        await owned(i, server)
        self.chat, self.chat_id = True, self.chat_id + 1
        mine = self.chat_id
        await self.update(i)
        note = await i.followup.send("Type your commands here. Each one is run and deleted. "
                                     "Type `stop` to finish.", ephemeral=True, wait=True)

        def check(m):
            return (m.author.id == self.user_id and m.channel.id == i.channel.id
                    and m.content and not m.content.startswith(PREFIX))

        end = time.time() + 600
        result = "Chat CMD ended."
        while time.time() < end:
            try:
                message = await i.client.wait_for("message", check=check, timeout=60)
            except asyncio.TimeoutError:
                result = "Chat CMD ended after 60 seconds without a command."
                break
            if not self.chat or mine != self.chat_id or self.is_finished():
                return  # switched off: leave this message alone
            text = message.content.strip().lstrip("/")
            try:
                await message.delete()
            except discord.HTTPException:
                pass
            if text.lower() == "stop":
                break
            try:
                await owned(i, server)  # access can change while chat mode is on
                await api("POST", f"client/servers/{server}/command", CLIENT_KEY, json={"command": text})
            except PanelError as error:
                result = f"Chat CMD ended: {error}"
                break
            i.client.dispatch("app_command_completion", i, console)
            await asyncio.sleep(2)  # give the server a moment to answer
            try:
                output = await tail(server, 12, 1500)
            except PanelError:
                output = "Output isn't available."
            await note.edit(content=f"Sent `{text[:100].replace('`', '')}`. Type `stop` to finish.\n```\n{output}\n```")
        if mine != self.chat_id or not self.chat:
            return
        self.chat = False
        await note.edit(content=result)
        await self.update(i)

    async def ask_console(self, i):
        await i.response.send_modal(Ask("Console", "Command (without /)", console, self.server, 200))

    async def ask_rename(self, i):
        await i.response.send_modal(Ask("Rename server", "New name", rename, self.server, 100))

    async def refresh(self, i):
        self.too_fast()
        await i.response.defer()
        await self.update(i)

    async def toggle(self, i):
        await i.response.defer()
        self.live = not self.live
        self.ticks += 1  # ends any older loop
        mine = self.ticks
        await self.update(i)
        for _ in range(12):  # about two minutes
            await asyncio.sleep(10)
            if not self.live or mine != self.ticks or self.is_finished():
                return
            await self.update(i)
        self.live = False
        await self.update(i)

    async def close(self, i):
        self.live = self.chat = False
        self.stop()
        done = discord.ui.LayoutView()
        done.add_item(discord.ui.TextDisplay("Panel closed. Run /manage to open it again."))
        await i.response.edit_message(view=done)

@app_commands.command(description="Open your server control panel")
@app_commands.checks.cooldown(1, 10)
@app_commands.autocomplete(server=server_choices)
async def manage(i: discord.Interaction, server: str = None):
    await i.response.defer(ephemeral=True)
    servers = await user_servers(i.user.id)
    if not servers:
        raise PanelError("You have no servers yet.")
    active = [s for s in servers if not s.get("suspended")]
    if not active:
        raise PanelError("Your servers are suspended. Contact staff to renew.")
    view = Panel(i.user, i.client.user.display_avatar.url, active, server or active[0]["identifier"])
    await view.render(i)
    await i.followup.send(view=view, ephemeral=True)

async def setup(bot):
    bot.tree.add_command(manage)
